<?php
/**
 * AI Writing Analysis Process
 */
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(json_encode(['success' => false, 'message' => 'Invalid method']));
}

$content = $_POST['content'] ?? '';
if (strlen($content) < 10) {
    die(json_encode(['success' => false, 'message' => 'Content too short']));
}

// 1. Basic Stats
$wordCount = str_word_count($content);
$sentences = preg_split('/[.!?]+/', $content, -1, PREG_SPLIT_NO_EMPTY);
$sentenceCount = count($sentences);
$avgSentenceLength = $sentenceCount > 0 ? $wordCount / $sentenceCount : 0;

// 2. Vocabulary Variety (Heuristic)
$uniqueWords = count(array_unique(explode(' ', strtolower(preg_replace('/[^\w\s]/', '', $content)))));
$varietyScore = $wordCount > 0 ? ($uniqueWords / $wordCount) * 100 : 0;

// 3. Simulated Analysis Data
$suggestions = [];
$score_grammar = 85;
$score_vocab = min(95, 50 + ($varietyScore * 0.5));
$score_coherence = 80;

// Check for common weak words
$weakWords = [
    'very' => 'extremely, significantly, remarkably',
    'good' => 'excellent, exceptional, superb',
    'bad' => 'detrimental, unpleasant, awful',
    'big' => 'substantial, massive, enormous',
    'happy' => 'jubilant, delighted, content',
    'sad' => 'melancholy, depressed, sorrowful',
    'get' => 'acquire, obtain, receive'
];

foreach ($weakWords as $word => $better) {
    if (stripos($content, $word) !== false) {
        $suggestions[] = [
            'type' => 'warning',
            'title' => "Vocabulary: '$word'",
            'message' => "Pertimbangkan menggunakan kata yang lebih kuat seperti: $better."
        ];
        $score_vocab -= 5;
    }
}

// Check for repetitive starters
$starters = [];
foreach ($sentences as $s) {
    $firstWord = strtolower(explode(' ', trim($s))[0]);
    if ($firstWord) {
        $starters[$firstWord] = ($starters[$firstWord] ?? 0) + 1;
    }
}

foreach ($starters as $word => $count) {
    if ($count > 3 && strlen($word) > 2) {
        $suggestions[] = [
            'type' => 'error',
            'title' => "Repetisi Kalimat",
            'message' => "Anda memulai $count kalimat dengan kata '$word'. Cobalah variasikan struktur kalimat Anda."
        ];
        $score_grammar -= 10;
    }
}

// Check sentence length variety
if ($avgSentenceLength > 25) {
    $suggestions[] = [
        'type' => 'warning',
        'title' => "Panjang Kalimat",
        'message' => "Kalimat Anda cenderung terlalu panjang. Ini bisa membuat pembaca lelah."
    ];
    $score_coherence -= 10;
} else if ($avgSentenceLength < 8) {
    $suggestions[] = [
        'type' => 'warning',
        'title' => "Kalimat Terlalu Pendek",
        'message' => "Variasikan panjang kalimat Anda agar tulisan terasa lebih mengalir."
    ];
}

// Add positive feedback
if ($varietyScore > 60) {
    $suggestions[] = [
        'type' => 'success',
        'title' => "Kosakata Variatif!",
        'message' => "Anda menggunakan beragam kata yang berbeda. Pertahankan!"
    ];
}

// Final Score Calculation
$finalScore = round(($score_grammar + $score_vocab + $score_coherence) / 3);

echo json_encode([
    'success' => true,
    'data' => [
        'score' => $finalScore,
        'stats' => [
            'grammar' => max(0, $score_grammar),
            'vocabulary' => max(0, min(100, $score_vocab)),
            'coherence' => max(0, $score_coherence)
        ],
        'suggestions' => $suggestions,
        'word_count' => $wordCount,
        'improved_text' => "This is where the AI-generated improved version would go. (Demo Mode active)"
    ]
]);
