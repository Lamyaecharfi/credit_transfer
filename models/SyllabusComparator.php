<?php
/**
 * Local, free syllabus comparator based on cosine similarity of
 * word-frequency vectors. No external API, no cost, no internet
 * required. This is a classic, explainable NLP technique.
 */
class SyllabusComparator
{
    // Common English words ignored because they carry no real meaning
    private const STOP_WORDS = [
        'a', 'an', 'the', 'and', 'or', 'of', 'to', 'in', 'on', 'for',
        'with', 'is', 'are', 'this', 'that', 'course', 'covers', 'includes',
        'students', 'will', 'be', 'as', 'at', 'by', 'from', 'it', 'its',
        'their', 'topics', 'introduction', 'basic', 'basics',
    ];

    // Score thresholds used to build the recommendation text
    private const THRESHOLD_APPROVE = 80;
    private const THRESHOLD_REVIEW = 60;

    /**
     * Compares two syllabi and returns:
     * [
     *   'similarity_score' => float (0-100),
     *   'common_points'    => array of shared keywords,
     *   'missing_points'   => array of keywords only in the target syllabus,
     *   'recommendation'   => short text summary,
     * ]
     *
     * Throws RuntimeException if a syllabus is empty (nothing to compare).
     */
    public static function compare(string $sourceSyllabus, string $targetSyllabus): array
    {
        $sourceWords = self::tokenize($sourceSyllabus);
        $targetWords = self::tokenize($targetSyllabus);

        if (count($sourceWords) === 0 || count($targetWords) === 0) {
            throw new RuntimeException('One of the syllabi is empty, nothing to compare.');
        }

        $sourceFreq = array_count_values($sourceWords);
        $targetFreq = array_count_values($targetWords);

        $similarity = self::cosineSimilarity($sourceFreq, $targetFreq);
        $score = round($similarity * 100, 2);

        $commonWords = array_values(array_intersect(array_keys($sourceFreq), array_keys($targetFreq)));
        $missingWords = array_values(array_diff(array_keys($targetFreq), array_keys($sourceFreq)));

        return [
            'similarity_score' => $score,
            'common_points' => array_slice($commonWords, 0, 8),
            'missing_points' => array_slice($missingWords, 0, 8),
            'recommendation' => self::buildRecommendation($score),
        ];
    }

    /**
     * Lowercase, strip punctuation, split into words, remove stop words.
     */
    private static function tokenize(string $text): array
    {
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9\s]/', ' ', $text);
        $words = preg_split('/\s+/', trim($text));
        $words = array_filter($words, fn($w) => $w !== '' && !in_array($w, self::STOP_WORDS, true));
        return array_values($words);
    }

    /**
     * Cosine similarity between two word-frequency vectors:
     * cos(A, B) = (A . B) / (||A|| * ||B||)
     */
    private static function cosineSimilarity(array $freqA, array $freqB): float
    {
        $allWords = array_unique(array_merge(array_keys($freqA), array_keys($freqB)));

        $dotProduct = 0;
        $normA = 0;
        $normB = 0;

        foreach ($allWords as $word) {
            $a = $freqA[$word] ?? 0;
            $b = $freqB[$word] ?? 0;
            $dotProduct += $a * $b;
            $normA += $a * $a;
            $normB += $b * $b;
        }

        if ($normA === 0 || $normB === 0) {
            return 0.0;
        }

        return $dotProduct / (sqrt($normA) * sqrt($normB));
    }

    private static function buildRecommendation(float $score): string
    {
        if ($score >= self::THRESHOLD_APPROVE) {
            return "Auto-approve: syllabi are highly similar ({$score}%).";
        }
        if ($score >= self::THRESHOLD_REVIEW) {
            return "Needs review: moderate overlap ({$score}%), committee should verify.";
        }
        return "Likely reject: low overlap ({$score}%) between syllabi.";
    }
}
