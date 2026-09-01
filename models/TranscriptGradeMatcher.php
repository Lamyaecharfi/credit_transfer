<?php
require_once __DIR__ . '/OcrReader.php';

/**
 * Reads the transcript and tries to find, for each subject detected in the
 * syllabus, the grade that appears in that subject's row of the transcript.
 * Free, 100% local (regex-based), best-effort: if no match is found for a
 * subject, its grade stays empty and the committee can check the uploaded
 * transcript document manually.
 *
 * MATCHING STRATEGY: OCR often misreads course CODES badly (digits/letters
 * look alike, e.g. "CIT 0513" -> "ciTos13"), but reads course NAMES and
 * common row-ending words much more reliably. So each row is isolated
 * first (see splitIntoRows()), then subjects are matched to rows by NAME
 * word-overlap instead of by code — this works regardless of how the
 * transcript is laid out, as long as each course still occupies one
 * identifiable chunk of text.
 */
class TranscriptGradeMatcher
{
    private const GRADE_PATTERN = '/\b(A\+|A-|B\+|B-|C\+|C-|D\+|D-|A|B|C|D|F)\b/i';
    private const MIN_WORD_OVERLAP_RATIO = 0.4;

    public static function extractText(string $filePath): string
    {
        return OcrReader::extractText($filePath);
    }

    /**
     * $subjects: array of subject arrays (each with a 'subject_name' key).
     * Returns the same array with a 'grade' key added (string or null).
     */
    public static function matchGrades(array $subjects, string $transcriptText): array
    {
        if ($transcriptText === '') {
            foreach ($subjects as &$subject) {
                $subject['grade'] = null;
            }
            return $subjects;
        }

        $rows = self::splitIntoRows($transcriptText);

        foreach ($subjects as &$subject) {
            $subject['grade'] = self::findGradeByName($subject['subject_name'], $rows);
        }

        return $subjects;
    }

    /**
     * Splits the transcript into row-sized chunks, trying multiple
     * strategies from most to least specific so different transcript
     * layouts are all supported:
     *
     *  1. Split on the word "Completed" — the reliable end-of-row anchor
     *     used by transcripts that list a completion status per row.
     *  2. Fallback: one row per non-empty line — works for transcripts
     *     that list one course per line (code, name, credit, grade all
     *     on the same line), which is a very common tabular layout.
     *  3. Fallback: split on blank lines (paragraph-style transcripts
     *     where each course's info spans a few lines separated by a
     *     blank line from the next).
     */
    private static function splitIntoRows(string $text): array
    {
        $rows = preg_split('/completed/i', $text);
        if (count($rows) > 1) {
            array_pop($rows); // trailing text after the last "Completed" (footer/signature)
            return $rows;
        }

        $lines = preg_split('/\r\n|\r|\n/', $text);
        $lines = array_values(array_filter($lines, fn($l) => trim($l) !== ''));
        if (!empty($lines)) {
            return $lines;
        }

        $blocks = preg_split('/\n\s*\n/', $text);
        return array_values(array_filter($blocks, fn($b) => trim($b) !== ''));
    }

    /**
     * Finds the row whose text best overlaps with the subject's name
     * (word by word, case-insensitive, ignoring punctuation), then
     * extracts the grade token from that row.
     */
    private static function findGradeByName(string $subjectName, array $rows): ?string
    {
        $bestScore = 0.0;
        $bestRow = null;

        foreach ($rows as $row) {
            $score = self::wordOverlapScore($subjectName, $row);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestRow = $row;
            }
        }

        if ($bestRow === null || $bestScore < self::MIN_WORD_OVERLAP_RATIO) {
            return null;
        }

        if (preg_match(self::GRADE_PATTERN, $bestRow, $match)) {
            return strtoupper($match[1]);
        }

        return null;
    }

    /**
     * Fraction (0-1) of the subject name's significant words (length > 2)
     * that are found within the row's text.
     */
    private static function wordOverlapScore(string $name, string $rowText): float
    {
        $nameWords = array_filter(
            explode(' ', self::normalize($name)),
            fn($w) => strlen($w) > 2
        );

        if (empty($nameWords)) {
            return 0.0;
        }

        $rowNormalized = self::normalize($rowText);
        $matched = 0;
        foreach ($nameWords as $word) {
            if (strpos($rowNormalized, $word) !== false) {
                $matched++;
            }
        }

        return $matched / count($nameWords);
    }

    private static function normalize(string $text): string
    {
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/', ' ', $text);
        return trim($text);
    }
}
