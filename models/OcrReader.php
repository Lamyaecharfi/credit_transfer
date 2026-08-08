<?php
require_once __DIR__ . '/../config/ocr_config.php';

/**
 * Shared OCR/text-extraction helper. Free, 100% local.
 * Used by both the syllabus subject extractor and the transcript grade matcher.
 *
 * For PDFs, tries pdftotext first (fast, works if the PDF has a real text
 * layer). If that returns little/nothing (typical of a SCANNED PDF, which
 * is just an image with no embedded text), it falls back to rasterizing
 * each page to PNG (via Poppler's pdftoppm) and running Tesseract on each
 * page image, then stitching the results together.
 */
class OcrReader
{
    // Below this length, we consider pdftotext's result "empty" (scanned PDF)
    private const MIN_TEXT_LENGTH_THRESHOLD = 30;

    public static function extractText(string $filePath): string
    {
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        if (in_array($extension, ['jpg', 'jpeg', 'png'], true)) {
            return self::runTesseract($filePath);
        }

        if ($extension === 'pdf') {
            $text = self::runPdfToText($filePath);
            if (strlen(trim($text)) >= self::MIN_TEXT_LENGTH_THRESHOLD) {
                return $text;
            }
            // Likely a scanned PDF with no text layer: rasterize + OCR
            return self::rasterizeAndOcr($filePath);
        }

        return '';
    }

    private static function runTesseract(string $filePath): string
    {
        if (!file_exists(TESSERACT_PATH)) {
            return '';
        }
        $tessdataDir = dirname(TESSERACT_PATH) . '\\tessdata';
        $command = 'set "TESSDATA_PREFIX=' . $tessdataDir . '" && '
                 . '"' . TESSERACT_PATH . '" ' . escapeshellarg($filePath) . ' stdout 2>&1';
        $output = shell_exec($command);
        return $output !== null ? trim($output) : '';
    }

    private static function runPdfToText(string $filePath): string
    {
        if (!file_exists(PDFTOTEXT_PATH)) {
            return '';
        }
        $command = '"' . PDFTOTEXT_PATH . '" -layout ' . escapeshellarg($filePath) . ' - 2>&1';
        $output = shell_exec($command);
        return $output !== null ? trim($output) : '';
    }

    private static function rasterizeAndOcr(string $filePath): string
    {
        if (!file_exists(PDFTOPPM_PATH) || !file_exists(TESSERACT_PATH)) {
            return '';
        }

        $tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ocr_' . uniqid();
        mkdir($tempDir, 0775, true);
        $prefix = $tempDir . DIRECTORY_SEPARATOR . 'page';

        // Render each PDF page to a PNG image at 200 DPI
        $command = '"' . PDFTOPPM_PATH . '" -png -r 200 ' . escapeshellarg($filePath) . ' ' . escapeshellarg($prefix) . ' 2>&1';
        shell_exec($command);

        $images = glob($prefix . '*.png');
        sort($images);

        $fullText = '';
        foreach ($images as $image) {
            $fullText .= self::runTesseract($image) . "\n";
        }

        // Clean up temporary images
        foreach ($images as $image) {
            @unlink($image);
        }
        @rmdir($tempDir);

        return trim($fullText);
    }
}
