<?php
require_once __DIR__ . '/OcrReader.php';

/**
 * Parses a syllabus document into individual subjects based on the
 * recurring pattern: Subject : ... Code : ... Credit : ... Hours : ... Subject Outline : ...
 */
class SyllabusSubjectExtractor
{
    // Sanity bounds used to discard clearly malformed matches
    // (e.g. when the document structure is irregular and the regex
    // captures far more text than intended for a single subject)
    private const MAX_CODE_LENGTH = 20;
    private const MAX_NAME_LENGTH = 150;
    private const MAX_CREDIT_HOURS = 10;
    private const MAX_HOURS = 600;

    public static function extractText(string $filePath): string
    {
        return OcrReader::extractText($filePath);
    }

    /**
     * Returns an array of ['subject_code','subject_name','credit_hours','hours','content']
     */
    public static function parseSubjects(string $text): array
    {
        if ($text === '') {
            return [];
        }

        $text = self::removeRepeatedLines($text);

        // Name and code are restricted to a single line ([^\n]*?) so a
        // malformed/irregular block elsewhere in the document can't make
        // these groups "swallow" huge chunks of unrelated text.
        // Internal colons are optional (":?") since OCR sometimes drops
        // them, but the outer "Subject :" boundary keeps a required colon
        // so it isn't confused with "Subject Outline" mid-block.
        $pattern = '/Subject\s*:\s*([^\n]*?)\s*Code\s*:?\s*([^\n]*?)\s*Credit\s*:?\s*(\d+)\s*Hours\s*:?\s*(\d+)\s*Subject\s*Outline\s*:?\s*(.*?)(?=Subject\s*:|$)/is';

        preg_match_all($pattern, $text, $matches, PREG_SET_ORDER);

        $subjects = [];
        foreach ($matches as $match) {
            $subjectName = trim(preg_replace('/\s+/', ' ', $match[1]));
            $subjectCode = trim(preg_replace('/\s+/', ' ', $match[2]));
            $creditHours = (int) $match[3];
            $hours = (int) $match[4];

            if (!self::isPlausible($subjectCode, $subjectName, $creditHours, $hours)) {
                continue; // skip malformed matches instead of crashing later
            }

            $subjects[] = [
                'subject_name' => $subjectName,
                'subject_code' => $subjectCode,
                'credit_hours' => $creditHours,
                'hours' => $hours,
                'content' => trim(preg_replace('/\n{3,}/', "\n\n", $match[5])),
            ];
        }

        return $subjects;
    }

    /**
     * Basic sanity check: real subject codes/names/hours are short and
     * within reasonable bounds. If a match wildly exceeds these, it means
     * the regex misfired on an irregular section of the document.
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
     * Counts how many "Subject :" anchors exist in the cleaned text —
     * used purely for diagnostics, to compare against how many were
     * actually successfully parsed into a full subject block.
     */
    public static function countAnchors(string $text): int
    {
        $text = self::removeRepeatedLines($text);
        return preg_match_all('/Subject\s*:/i', $text);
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

        // Only lines matching an actual structural LABEL (word immediately
        // followed by a colon) are protected — a title like "Course
        // Outline" (no colon) must NOT be exempted, only "Subject Outline :".
        $anchorPattern = '/(\bSubject\s*Outline\s*:)|(\bSubject\s*:)|(\bCode\s*:)|(\bCredit\s*:)|(\bHours\s*:)/i';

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
