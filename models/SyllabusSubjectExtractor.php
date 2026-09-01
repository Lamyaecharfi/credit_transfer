<?php
require_once __DIR__ . '/OcrReader.php';

/**
 * Parses a syllabus document into individual subjects. Real-world syllabi
 * vary a lot in layout, so this tries several strategies from strictest
 * to most tolerant, and uses the first one that yields plausible results:
 *
 *  1. parseStrictLabeledFormat() — the original, exact pattern:
 *     "Subject : ... Code : ... Credit : ... Hours : ... Subject Outline : ..."
 *  2. parseFlexibleLabeledFormat() — tolerant of label synonyms (Course
 *     Name/Subject Title, Course Code/Unit Code, Credit Hour(s)/Credits...)
 *     in ANY order, does NOT rely on newlines to know where one field's
 *     value ends and the next begins (many real syllabi come from a
 *     2-column table flattened into one continuous line by OCR/pdftotext),
 *     and — when the document has separate Summary / Course Learning
 *     Outcome / Topics fields — keeps them as clearly titled sections in
 *     the stored syllabus content instead of merging them into one blob.
 *  3. parseTabularFormat() — one subject per line, columns separated by
 *     multiple spaces (typical of "pdftotext -layout" output for a real
 *     table): CODE   NAME   CREDIT   [HOURS]
 *  4. parseLooseCodeNameFormat() — last resort: just find a course-code-
 *     looking token (e.g. "CIT 0513", "BIT2123") followed by a name on
 *     the same line, defaulting credit hours/hours to reasonable values
 *     when no explicit numbers are present nearby.
 */
class SyllabusSubjectExtractor
{
    // Sanity bounds used to discard clearly malformed matches
    // (e.g. when the document structure is irregular and a pattern
    // captures far more text than intended for a single subject)
    private const MAX_CODE_LENGTH = 20;
    private const MAX_NAME_LENGTH = 150;
    private const MAX_CREDIT_HOURS = 10;
    private const MAX_HOURS = 600;

    // Marks the actual START of a new course/subject block. Kept to
    // COMPOUND phrases only (never a bare single word) so it can never
    // false-match mid-way through a different field like "Course Code"
    // or "Course Learning Outcome" (both of which also start with the
    // word "Course").
    private const COURSE_START_LABELS = [
        'Subject Title', 'Subject Name', 'Course Title', 'Course Name',
        'Unit Title', 'Unit Name', 'Module Title', 'Module Name',
    ];

    // Label synonyms for each narrow (single-value) field.
    private const CODE_LABELS = ['Subject Code', 'Course Code', 'Unit Code', 'Module Code', 'Code'];
    private const CREDIT_LABELS = ['Credit Hours', 'Credit Hour', 'Credits', 'Credit', 'Unit(s)', 'Units'];
    private const HOURS_LABELS = ['Total Hours', 'Contact Hours', 'Learning Hours', 'Hours'];
    private const OTHER_FIELD_LABELS = ['Pre-requisite', 'Prerequisite', 'Pre requisite'];

    // The long-form content sections we recognize, in the order they
    // typically appear in a syllabus. Each is kept as its own clearly
    // titled section in the stored content, rather than merged together.
    private const CONTENT_SECTIONS = [
        'Summary' => ['Summary', 'Synopsis', 'Description'],
        'Course Learning Outcome' => ['Course Learning Outcome', 'Learning Outcome', 'Learning Outcomes', 'CLO'],
        'Topics' => ['Topics', 'Course Content', 'Syllabus Content', 'Course Topics'],
        'Subject Outline' => ['Subject Outline', 'Course Outline', 'Sub Module', 'Outline', 'Content'],
    ];

    public static function extractText(string $filePath): string
    {
        return OcrReader::extractText($filePath);
    }

    /**
     * Returns an array of ['subject_code','subject_name','credit_hours','hours','content'].
     * Tries each strategy in turn and returns the first one that produces
     * at least one plausible subject.
     */
    public static function parseSubjects(string $text): array
    {
        if ($text === '') {
            return [];
        }

        $text = self::removeRepeatedLines($text);

        $subjects = self::parseStrictLabeledFormat($text);
        if (!empty($subjects)) {
            return $subjects;
        }

        $subjects = self::parseFlexibleLabeledFormat($text);
        if (!empty($subjects)) {
            return $subjects;
        }

        $subjects = self::parseTabularFormat($text);
        if (!empty($subjects)) {
            return $subjects;
        }

        return self::parseLooseCodeNameFormat($text);
    }

    /**
     * Strategy 1 (unchanged from the original implementation): exact
     * "Subject : ... Code : ... Credit : ... Hours : ... Subject Outline :"
     * pattern, fields in that fixed order.
     */
    private static function parseStrictLabeledFormat(string $text): array
    {
        $pattern = '/Subject\s*:\s*([^\n]*?)\s*Code\s*:?\s*([^\n]*?)\s*Credit\s*:?\s*(\d+)\s*Hours\s*:?\s*(\d+)\s*Subject\s*Outline\s*:?\s*(.*?)(?=Subject\s*:|$)/is';

        preg_match_all($pattern, $text, $matches, PREG_SET_ORDER);

        $subjects = [];
        foreach ($matches as $match) {
            $subjectName = trim(preg_replace('/\s+/', ' ', $match[1]));
            $subjectCode = trim(preg_replace('/\s+/', ' ', $match[2]));
            $creditHours = (int) $match[3];
            $hours = (int) $match[4];

            if (!self::isPlausible($subjectCode, $subjectName, $creditHours, $hours)) {
                continue;
            }

            $subjects[] = [
                'subject_name' => $subjectName,
                'subject_code' => $subjectCode,
                'credit_hours' => $creditHours,
                'hours' => $hours,
                'content' => self::tidyParagraphText($match[5]),
            ];
        }

        return $subjects;
    }

    /**
     * Strategy 2: label synonyms, any order, NO reliance on newlines.
     * The document is split into blocks anchored on COURSE_START_LABELS
     * only (so a block always begins right where one course's info
     * starts), then each block is scanned for its code/credit/hours, and
     * separately for each recognized CONTENT_SECTIONS entry (Summary,
     * Course Learning Outcome, Topics...) — every value is captured up to
     * the NEXT recognized label (whichever appears first), never up to
     * the next line break, since flattened table extractions often have
     * no line breaks between fields at all.
     */
    private static function parseFlexibleLabeledFormat(string $text): array
    {
        $anchorPattern = '/(?:' . self::buildAlternation(self::COURSE_START_LABELS) . ')\s*:?/i';
        $parts = preg_split($anchorPattern, $text);

        if (count($parts) <= 1) {
            return [];
        }

        array_shift($parts); // discard preamble before the first anchor

        $flatContentLabels = array_merge(...array_values(self::CONTENT_SECTIONS));

        // Every label that can mark "the value I'm currently reading has
        // ended" — used to bound name/code/credit/hours (narrow fields).
        $allFieldLabels = array_merge(
            self::CODE_LABELS,
            self::CREDIT_LABELS,
            self::HOURS_LABELS,
            self::OTHER_FIELD_LABELS,
            $flatContentLabels,
            self::COURSE_START_LABELS
        );

        $subjects = [];
        foreach ($parts as $block) {
            $name = self::extractFieldValue($block, [], $allFieldLabels) ?? self::extractFirstLine($block);

            $code = self::extractFieldValue($block, self::CODE_LABELS, $allFieldLabels);
            $creditHours = self::extractFieldNumber($block, self::CREDIT_LABELS, $allFieldLabels);
            $hours = self::extractFieldNumber($block, self::HOURS_LABELS, $allFieldLabels);

            if ($code === null || $code === '') {
                $code = self::guessCodeFromText($name) ?? self::guessCodeFromText($block);
            }
            if ($code === null) {
                continue; // no plausible code found anywhere in this block
            }

            if ($creditHours === null) {
                $creditHours = 3; // reasonable default when not explicitly stated
            }
            if ($hours === null) {
                $hours = $creditHours * 15; // typical ratio (~15 contact hours per credit)
            }

            $name = self::cleanName($name, $code);

            if (!self::isPlausible($code, $name, $creditHours, $hours)) {
                continue;
            }

            $outline = self::extractContentSections($block, $flatContentLabels);
            if ($outline === '') {
                $outline = self::tidyParagraphText(substr($block, 0, 2000));
            }

            $subjects[] = [
                'subject_name' => $name,
                'subject_code' => $code,
                'credit_hours' => $creditHours,
                'hours' => $hours,
                'content' => $outline,
            ];
        }

        return $subjects;
    }

    /**
     * Extracts every recognized CONTENT_SECTIONS entry present in the
     * block (Summary, Course Learning Outcome, Topics, ...), each bounded
     * by the next content-section label OR the start of a new course —
     * so "Topics" doesn't swallow the next course's info, and "Summary"
     * doesn't swallow "Course Learning Outcome". Sections are combined
     * into one string with a clear "Title:" header per section, so the
     * distinct parts of the syllabus stay identifiable instead of
     * merging into one undifferentiated blob.
     */
    private static function extractContentSections(string $block, array $flatContentLabels): string
    {
        $parts = [];
        foreach (self::CONTENT_SECTIONS as $title => $synonyms) {
            $stopLabels = array_merge(self::COURSE_START_LABELS, array_diff($flatContentLabels, $synonyms));
            $raw = self::extractFieldText($block, $synonyms, $stopLabels);
            if ($raw !== '') {
                $parts[$title] = self::tidyParagraphText($raw);
            }
        }

        if (empty($parts)) {
            return '';
        }

        // If we only found ONE section, no need to prefix it with a
        // title — it's the whole syllabus content on its own.
        if (count($parts) === 1) {
            return reset($parts);
        }

        $sections = [];
        foreach ($parts as $title => $text) {
            $sections[] = $title . ":\n" . $text;
        }
        return implode("\n\n", $sections);
    }

    /**
     * Strategy 3: one subject per line, columns separated by 2+ spaces —
     * the shape "pdftotext -layout" typically produces for a real table:
     * CODE   NAME   CREDIT   [HOURS]
     */
    private static function parseTabularFormat(string $text): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $text);
        $subjects = [];

        foreach ($lines as $line) {
            $line = rtrim($line);
            if ($line === '') {
                continue;
            }

            if (preg_match('/^\s*([A-Za-z]{2,6}\s?\d{3,4}[A-Za-z]?)\s{2,}(.+?)\s{2,}(\d{1,2})(?:\s{1,}(\d{1,3}))?\s*$/', $line, $m)) {
                $code = strtoupper(trim($m[1]));
                $name = trim($m[2]);
                $creditHours = (int) $m[3];
                $hours = (isset($m[4]) && $m[4] !== '') ? (int) $m[4] : $creditHours * 15;

                if (!self::isPlausible($code, $name, $creditHours, $hours)) {
                    continue;
                }

                $subjects[] = [
                    'subject_name' => $name,
                    'subject_code' => $code,
                    'credit_hours' => $creditHours,
                    'hours' => $hours,
                    // No separate outline text available in a table row;
                    // the row itself is the only content we have.
                    'content' => $name,
                ];
            }
        }

        return $subjects;
    }

    /**
     * Strategy 4 (last resort): scan blank-line-separated blocks for a
     * course-code-looking token followed by a name on the same line.
     * No explicit credit/hours numbers required — defaults are used.
     */
    private static function parseLooseCodeNameFormat(string $text): array
    {
        $blocks = preg_split('/\n\s*\n/', $text);
        $subjects = [];

        foreach ($blocks as $block) {
            $firstLine = self::extractFirstLine($block);
            $code = self::guessCodeFromText($firstLine);
            if ($code === null) {
                continue;
            }

            $name = self::cleanName($firstLine, $code);
            if ($name === '') {
                continue;
            }

            $creditHours = 3;
            $hours = 45;

            if (!self::isPlausible($code, $name, $creditHours, $hours)) {
                continue;
            }

            $subjects[] = [
                'subject_name' => $name,
                'subject_code' => $code,
                'credit_hours' => $creditHours,
                'hours' => $hours,
                'content' => self::tidyParagraphText($block),
            ];
        }

        return $subjects;
    }

    /**
     * The text of the first line of a block — used only as a last-resort
     * fallback when no label-based extraction found anything at all.
     */
    private static function extractFirstLine(string $block): string
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($block));
        return trim($lines[0] ?? '');
    }

    /**
     * Core boundary-aware extraction: finds the FIRST occurrence of any
     * of $labels (or, if $labels is empty, starts from position 0 — used
     * to capture the "name" value right after the block already begins
     * at a course anchor), then captures everything up to the NEXT
     * occurrence of any label in $stopLabels (or end of block). Collapses
     * internal whitespace/newlines to single spaces — used for short,
     * single-value fields (name, code, credit hours, total hours), never
     * for the long-form section text (see extractFieldText()).
     */
    private static function extractFieldValue(string $block, array $labels, array $stopLabels): ?string
    {
        $stopPattern = self::buildAlternation($stopLabels);
        $stopLookahead = $stopPattern !== '' ? '(?=(?:' . $stopPattern . ')|$)' : '$';

        if (empty($labels)) {
            if (preg_match('/^(.*?)' . $stopLookahead . '/is', $block, $m)) {
                $value = trim(preg_replace('/\s+/', ' ', $m[1]));
                return $value !== '' ? $value : null;
            }
            return null;
        }

        $labelPattern = self::buildAlternation($labels);
        if (preg_match('/(?:' . $labelPattern . ')\s*[:\-]?\s*(.*?)' . $stopLookahead . '/is', $block, $m)) {
            $value = trim(preg_replace('/\s+/', ' ', $m[1]));
            return $value !== '' ? $value : null;
        }
        return null;
    }

    /**
     * Same boundary-aware extraction as extractFieldValue(), but returns
     * the first number found in the captured value (credit hours / total
     * hours are sometimes followed immediately by other trailing words).
     */
    private static function extractFieldNumber(string $block, array $labels, array $stopLabels): ?int
    {
        $value = self::extractFieldValue($block, $labels, $stopLabels);
        if ($value === null) {
            return null;
        }
        if (preg_match('/\d+/', $value, $m)) {
            return (int) $m[0];
        }
        return null;
    }

    /**
     * Same boundary-aware extraction as extractFieldValue(), but for
     * long-form text (a content section): preserves internal structure
     * instead of collapsing it to a single line, so tidyParagraphText()
     * can later distinguish real line breaks (bullet points) from
     * wrapped-line artifacts.
     */
    private static function extractFieldText(string $block, array $labels, array $stopLabels): string
    {
        $stopPattern = self::buildAlternation($stopLabels);
        $stopLookahead = $stopPattern !== '' ? '(?=(?:' . $stopPattern . ')|$)' : '$';
        $labelPattern = self::buildAlternation($labels);

        if (preg_match('/(?:' . $labelPattern . ')\s*[:\-]?\s*(.*?)' . $stopLookahead . '/is', $block, $m)) {
            return trim($m[1]);
        }
        return '';
    }

    /**
     * Cleans up a raw block of extracted long-form text. Real PDFs with
     * a 2-column "label | value" table often get flattened by
     * pdftotext -layout into lines like:
     *   "This is an introductory course. At the"
     *   "                    earlier stage, students are exposed to..."
     * — each wrapped line of the value column reappears on its own line,
     * heavily indented, because it was positioned under the same table
     * column. This joins those wrapped-line fragments back into flowing
     * paragraphs (treating a line that starts with lots of leading
     * whitespace as "continues the previous line"), while still keeping
     * genuine new items on their own line: bullet points (•, -, *) and
     * "Unit N:" / "Topic N:" style headings, plus real blank-line
     * paragraph breaks. Finally collapses any run of 2+ spaces/tabs
     * within a line down to one space.
     */
    private static function tidyParagraphText(string $text): string
    {
        $text = preg_replace('/\n{3,}/', "\n\n", $text);
        $lines = preg_split('/\r\n|\r|\n/', $text);

        $result = [];
        foreach ($lines as $rawLine) {
            $hadLeadingIndent = (bool) preg_match('/^[ \t]{2,}/', $rawLine);
            $trimmed = trim($rawLine);

            if ($trimmed === '') {
                if (!empty($result) && end($result) !== '') {
                    $result[] = '';
                }
                continue;
            }

            $isNewListItem = (bool) preg_match('/^[•▪●\-\*]\s+/', $trimmed)
                || (bool) preg_match('/^(Unit|Topic|Week|Module)\s*\d+\s*[:.]/i', $trimmed);

            $lastIndex = count($result) - 1;
            $canJoinToPrevious = $lastIndex >= 0
                && $result[$lastIndex] !== ''
                && !$isNewListItem
                && $hadLeadingIndent;

            if ($canJoinToPrevious) {
                $result[$lastIndex] = rtrim($result[$lastIndex]) . ' ' . $trimmed;
            } else {
                $result[] = $trimmed;
            }
        }

        $joined = implode("\n", $result);
        $joined = preg_replace('/[ \t]{2,}/', ' ', $joined);
        $joined = preg_replace('/\n{3,}/', "\n\n", $joined);

        return trim($joined);
    }

    /**
     * Builds a case-insensitive regex alternation from a list of labels,
     * longest first — so a compound label like "Course Code" is always
     * tried before a shorter one that could be a prefix of it, avoiding
     * partial false matches. Returns '' for an empty list.
     */
    private static function buildAlternation(array $labels): string
    {
        if (empty($labels)) {
            return '';
        }
        $sorted = $labels;
        usort($sorted, fn($a, $b) => strlen($b) <=> strlen($a));
        return implode('|', array_map(fn($l) => preg_quote($l, '/'), $sorted));
    }

    /**
     * Looks for a typical course-code shape (2-6 letters, optional space,
     * 3-4 digits, optional trailing letter) anywhere in the given text —
     * e.g. "CIT 0513", "BIT2123", "DCS1113".
     */
    private static function guessCodeFromText(string $text): ?string
    {
        if (preg_match('/\b([A-Za-z]{2,6}\s?\d{3,4}[A-Za-z]?)\b/', $text, $m)) {
            return strtoupper(trim($m[1]));
        }
        return null;
    }

    /**
     * Strips a known code out of a candidate name string (and any
     * leftover separators/whitespace around where it was), so the code
     * doesn't end up duplicated inside the subject name.
     */
    private static function cleanName(string $name, ?string $code): string
    {
        if ($code !== null && $code !== '') {
            $name = preg_replace('/' . preg_quote($code, '/') . '/i', '', $name);
        }
        $name = preg_replace('/^[\s:\-–—]+|[\s:\-–—]+$/', '', $name);
        return trim(preg_replace('/\s+/', ' ', $name));
    }

    /**
     * Basic sanity check: real subject codes/names/hours are short and
     * within reasonable bounds. If a match wildly exceeds these, it means
     * the pattern misfired on an irregular section of the document.
     */
    private static function isPlausible(string $code, string $name, int $creditHours, int $hours): bool
    {
        if ($code === '' || $name === '') {
            return false;
        }
        if (strlen($code) > self::MAX_CODE_LENGTH) {
            return false;
        }
        if (strlen($name) > self::MAX_NAME_LENGTH) {
            return false;
        }
        if ($creditHours <= 0 || $creditHours > self::MAX_CREDIT_HOURS) {
            return false;
        }
        if ($hours <= 0 || $hours > self::MAX_HOURS) {
            return false;
        }
        return true;
    }

    /**
     * Counts how many subject-start anchors exist in the cleaned text —
     * used purely for diagnostics, to compare against how many were
     * actually successfully parsed into a full subject block.
     */
    public static function countAnchors(string $text): int
    {
        $text = self::removeRepeatedLines($text);
        $anchorPattern = '/(?:' . self::buildAlternation(self::COURSE_START_LABELS) . ')\s*:?/i';
        return preg_match_all($anchorPattern, $text);
    }

    /**
     * Removes lines that repeat many times across the whole document —
     * a page header/footer (copyright, page number, document title) will
     * appear on nearly every page, while real outline content is unique.
     * This works regardless of the institution or exact wording used.
     */
    private static function removeRepeatedLines(string $text): string
    {
        // Page numbers change on every page ("Page 1 of 64", "Page 2 of
        // 64"...) so exact-duplicate detection never catches them. Strip
        // them directly, regardless of repetition.
        $text = preg_replace('/Page\s*\d+\s*of\s*\d+/i', '', $text);

        $lines = preg_split('/\r\n|\r|\n/', $text);
        $counts = array_count_values(array_map('trim', $lines));

        // Only lines matching an actual structural LABEL are protected —
        // everything else that repeats 3+ times across the document
        // (headers/footers) gets stripped.
        $allLabels = array_merge(
            self::COURSE_START_LABELS,
            self::CODE_LABELS,
            self::CREDIT_LABELS,
            self::HOURS_LABELS,
            self::OTHER_FIELD_LABELS,
            array_merge(...array_values(self::CONTENT_SECTIONS))
        );
        $anchorPattern = '/(?:' . self::buildAlternation($allLabels) . ')\s*:?/i';

        $cleaned = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                $cleaned[] = $line;
                continue;
            }
            if (preg_match($anchorPattern, $trimmed)) {
                $cleaned[] = $line;
                continue;
            }
            if (($counts[$trimmed] ?? 0) > 2) {
                continue;
            }
            $cleaned[] = $line;
        }

        return implode("\n", $cleaned);
    }
}
