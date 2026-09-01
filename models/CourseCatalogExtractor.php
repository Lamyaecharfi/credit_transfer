<?php
require_once __DIR__ . '/OcrReader.php';

/**
 * Extracts a full course catalog (code, name, credits, hours, syllabus)
 * from an uploaded programme syllabus PDF, so an admin can bulk-create
 * every course of a new programme instead of typing them one by one.
 *
 * Real-world `pdftotext -layout` output for these documents keeps each
 * label ("Subject"/"Sub Module", "Code", "Credit", "Hours") right next to
 * its own value, on predictable lines:
 *
 *   Subject      :   Computer & Programming
 *   Code         :   CIT 0513        Credit  : 3      Hours  : 90
 *   Subject Outline :
 *
 * ...repeated once per course, with "Sub Module" used instead of
 * "Subject" for some entries, and the "Subject Outline :" line sometimes
 * absent entirely. This parser matches that structure directly instead
 * of guessing from character offsets, which is far more reliable than
 * heuristically searching for boundaries.
 *
 * This is still inherently dependent on the source PDF's layout — a
 * differently-formatted syllabus (different institution, different
 * template) may need adjustments — so the caller MUST show the admin a
 * preview/edit screen before committing anything to the database.
 */
class CourseCatalogExtractor
{
    private const MAX_NAME_LENGTH = 150;
    private const MAX_CREDIT = 12;
    private const MAX_HOURS = 600;

    public static function extractText(string $filePath): string
    {
        return OcrReader::extractText($filePath);
    }

    /**
     * Returns an array of ['course_code','name','credits','hours','syllabus'].
     */
    public static function parseCourses(string $text): array
    {
        if ($text === '') {
            return [];
        }

        $text = self::removeRepeatedLines($text);

        // One course = a "Subject :" / "Sub Module :" line immediately
        // followed by a "Code : ... Credit : X Hours : Y" line.
        $pattern = '/^[ \t]*(?:Subject|Sub[\s-]?Module)[ \t]*:[ \t]*([^\n]+?)[ \t]*\r?\n'
                 . '[ \t]*Code[ \t]*:[ \t]*([^\n]*?)[ \t]+Credit[ \t]*:[ \t]*(\d+)[ \t]+Hours[ \t]*:[ \t]*(\d+)/m';

        preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);

        if (empty($matches)) {
            return [];
        }

        $count = count($matches);
        $courses = [];

        for ($i = 0; $i < $count; $i++) {
            $match = $matches[$i];
            $name = trim(preg_replace('/\s+/', ' ', $match[1][0]));
            $code = self::cleanCode($match[2][0]);
            $credits = (int) $match[3][0];
            $hours = (int) $match[4][0];

            // Content: everything between the end of THIS match and the
            // start of the NEXT course's match (or end of document).
            $matchEnd = $match[0][1] + strlen($match[0][0]);
            $nextStart = $i < $count - 1 ? $matches[$i + 1][0][1] : strlen($text);
            $content = substr($text, $matchEnd, $nextStart - $matchEnd);

            // Strip the "Subject Outline :" / "Sub-module outline :" line
            // (present on some entries, absent on others) and the
            // "Content" box heading, then collapse extra blank lines.
            $content = preg_replace('/^\s*(Subject\s*Outline|Sub-?module\s*outline)\s*:\s*\n/i', '', $content);
            $content = preg_replace('/^\s*Content\s*\n/i', '', $content);
            $content = trim(preg_replace('/\n{3,}/', "\n\n", $content));

            if (!self::isPlausible($name, $credits, $hours)) {
                continue; // skip malformed matches, don't crash the whole batch
            }

            $courses[] = [
                'course_code' => $code,
                'name' => $name,
                'credits' => $credits,
                'hours' => $hours,
                'syllabus' => $content,
            ];
        }

        return $courses;
    }

    /**
     * Course codes can carry a trailing letter suffix with no space
     * (e.g. "IEP 0722NWS"), so keep the raw token as-is aside from
     * whitespace collapsing — no need to re-derive it with a separate
     * pattern now that it comes straight from the "Code :" field.
     */
    private static function cleanCode(string $raw): string
    {
        return trim(preg_replace('/\s+/', ' ', $raw));
    }

    private static function isPlausible(string $name, int $credits, int $hours): bool
    {
        if ($name === '' || strlen($name) > self::MAX_NAME_LENGTH) {
            return false;
        }
        if ($credits <= 0 || $credits > self::MAX_CREDIT) {
            return false;
        }
        if ($hours <= 0 || $hours > self::MAX_HOURS) {
            return false;
        }
        return true;
    }

    /**
     * Removes lines that repeat many times across the whole document —
     * a page header/footer (institution name, "Course Outline",
     * "Effective : ... Intake", copyright line, "Page X of Y") will
     * appear on nearly every page, while real syllabus content is
     * unique. This is institution-agnostic: it doesn't hardcode any
     * specific header text, just detects repetition. Lines carrying the
     * "Subject/Sub Module :" or "Code :" anchors are always protected,
     * even if (in a small document) they happen to repeat.
     */
    private static function removeRepeatedLines(string $text): string
    {
        $text = str_replace("\f", "\n", $text); // form-feed = page break
        $text = preg_replace('/Page\s*\d+\s*of\s*\d+/i', '', $text);

        $lines = preg_split('/\r\n|\r|\n/', $text);
        $counts = array_count_values(array_map('trim', $lines));

        $anchorPattern = '/^\s*(Subject|Sub[\s-]?Module)\s*:|^\s*Code\s*:/i';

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
