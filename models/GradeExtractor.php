<?php
require_once __DIR__ . '/../config/ocr_config.php';

/**
 * Extracts text from an uploaded transcript (image via Tesseract OCR,
 * or PDF via Poppler's pdftotext) and detects likely grade candidates.
 *
 * This is free and runs 100% locally (no external API).
 * It is a helper, not a final decision-maker: a human must still
 * confirm which detected grade is correct for the relevant course.
 */
class GradeExtractor
{
    // Longer patterns first, so "A+" is matched before "A"
    private const GRADE_PATTERN = '/\b(A\+|A-|B\+|B-|C\+|C-|D\+|D-|A|B|C|D|F)\b/';

    /**
     * Extracts raw text from the transcript file. Returns '' on failure
     * (missing tool, unreadable file) instead of throwing, so the request
     * submission never gets blocked by this best-effort feature.
     */
    public static function extractText(string $filePath): string
    {
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        if (in_array($extension, ['jpg', 'jpeg', 'png'], true)) {
            return self::runTesseract($filePath);
        }

        if ($extension === 'pdf') {
            return self::runPdfToText($filePath);
        }

        return '';
    }

    /**
     * Finds grade-like tokens (A, A-, B+, C, D, F...) in the extracted text.
     * Returns a list of unique candidates in the order they appear,
     * e.g. ['B+', 'A-', 'C'].
     */
    public static function extractGradeCandidates(string $text): array
    {
        if ($text === '') {
            return [];
        }

        preg_match_all(self::GRADE_PATTERN, $text, $matches);

        if (empty($matches[1])) {
            return [];
        }

        return array_values(array_unique($matches[1]));
    }

    private static function runTesseract(string $filePath): string
    {
        if (!file_exists(TESSERACT_PATH)) {
            return '';
        }

        $command = '"' . TESSERACT_PATH . '" ' . escapeshellarg($filePath) . ' stdout 2>&1';
        $output = shell_exec($command);

        return $output !== null ? trim($output) : '';
    }

    private static function runPdfToText(string $filePath): string
    {
        if (!file_exists(PDFTOTEXT_PATH)) {
            return '';
        }

        $command = '"' . PDFTOTEXT_PATH . '" ' . escapeshellarg($filePath) . ' - 2>&1';
        $output = shell_exec($command);

        return $output !== null ? trim($output) : '';
    }
}
