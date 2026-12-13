<?php
/**
 * AI Grammar Assistant Handler
 * Comprehensive search across Grammar, Vocabulary, and Reading materials
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$query = isset($input['query']) ? trim($input['query']) : '';
$context = isset($input['context']) ? $input['context'] : [];

if (empty($query)) {
    echo json_encode(['success' => false, 'message' => 'Query is empty']);
    exit;
}

$response = "";
$suggestions = [];
$q = strtolower($query);

// --- HELPER FUNCTIONS ---

function searchGrammar($term)
{
    return fetchAll(
        "SELECT id, title, slug, content, example, difficulty, 'grammar' as type 
         FROM grammar 
         WHERE is_active = 1 AND (LOWER(title) LIKE ? OR LOWER(content) LIKE ?) 
         LIMIT 3",
        ["%$term%", "%$term%"]
    );
}

function searchVocabulary($term)
{
    return fetchAll(
        "SELECT v.id, v.word_en, v.word_id, v.pronunciation, v.example_sentence, c.name as category, 'vocab' as type 
         FROM vocabularies v 
         LEFT JOIN vocab_categories c ON v.category_id = c.id
         WHERE v.is_active = 1 AND (LOWER(v.word_en) LIKE ? OR LOWER(v.word_id) LIKE ?) 
         LIMIT 3",
        ["%$term%", "%$term%"]
    );
}

function searchReading($term)
{
    return fetchAll(
        "SELECT id, title, difficulty, 'reading' as type 
         FROM reading_passages 
         WHERE is_active = 1 AND (LOWER(title) LIKE ?) 
         LIMIT 3",
        ["%$term%"]
    );
}

function searchSimulations($term)
{
    return fetchAll(
        "SELECT id, title, type as sim_type, difficulty, 'simulation' as type 
         FROM simulations 
         WHERE LOWER(title) LIKE ? 
         LIMIT 3",
        ["%$term%"]
    );
}


// --- LOGIC ---

// 1. Conversational / Greetings
if (preg_match('/^(hi|hello|halo|pagi|siang|malam|sore|hai)/i', $q)) {
    $response = "Halo! Saya Grammar Buddy. Saya tahu hampir semua materi di website ini.\n\nKamu bisa tanya tentang:\n- **Vocabulary** (misal: *apa arti ambidextrous?*)\n- **Grammar** (misal: *jelaskan present perfect*)\n- **Reading** (misal: *bacaan untuk beginner*)\n- **Simulasi Ujian** (misal: *simulasi TOEFL*)";
    $suggestions = ["Apa arti serendipity", "Jelaskan Passive Voice", "Bacaan untuk pemula", "Simulasi TOEFL"];
}
// 2. Help / Menu
else if (preg_match('/(bantuan|help|menu|fitur|bisa apa)/i', $q)) {
    $response = "Saya bisa membantumu mencari materi belajar. Coba ketik kata kunci seperti 'Tenses', 'Vocabulary', atau topik spesifik lainnya.";
    $suggestions = ["Daftar Tenses", "Cari Vocabulary", "Topik Reading"];
}
// 3. Specific Content Search
else {
    // Determine intent explicitly if possible
    $intent = 'general';
    if (preg_match('/(arti|makna|kata|vocab)/i', $q))
        $intent = 'vocab';
    if (preg_match('/(grammar|tenses|rumus|pattern)/i', $q))
        $intent = 'grammar';
    if (preg_match('/(text|bacaan|reading|passage)/i', $q))
        $intent = 'reading';
    if (preg_match('/(simulasi|ujian|exam|test|toefl)/i', $q))
        $intent = 'simulation';

    // Special Handlers for "Random" keywords
    if (preg_match('/(acak|random|bebas)/i', $q)) {
        if (preg_match('/(vocab|kata)/i', $q)) {
            $randomVocab = fetchOne("SELECT v.*, c.name as category FROM vocabularies v LEFT JOIN vocab_categories c ON v.category_id = c.id WHERE v.is_active = 1 ORDER BY RAND() LIMIT 1");
            if ($randomVocab) {
                $randomVocab['type'] = 'vocab';
                $hits[] = array_merge($randomVocab, ['score' => 1000]);
                $cleanQ = "Random Vocabulary"; // For display
            }
        }
    }

    // Clean query words for search
    // Added more stop words to remove common conversational clutter
    $cleanQ = preg_replace('/(arti|apa|itu|jelaskan|tentang|bagaimana|contoh|kata|bacaan|materi|pengertian|tolong|carikan|ada|tidak|mau|belajar|saya|mencari|tanya|vocab|soal|latihan)/i', '', $q);
    $cleanQ = trim($cleanQ);

    // If cleaning removed everything but we have hits (e.g. random), proceed.
    // If no hits and cleanQ is empty, ask for details.
    if (empty($cleanQ) && empty($hits)) {
        if (strlen($q) < 4) {
            $cleanQ = $q;
        } else {
            $response = "Kamu ingin tahu tentang apa secara spesifik? \n\nCoba topik seperti:\n- 'Jelaskan Simple Past'\n- 'Arti Discover'\n- 'Vocab Acak'";
            $suggestions = ["Jelaskan Simple Past", "Apa arti Run", "Vocab Acak"];
            echo json_encode(['success' => true, 'response' => $response, 'suggestions' => $suggestions]);
            exit;
        }
    }

    // $hits = []; // Do not reset hits if populated by special handlers above

    // Search based on intent or global
    if ($intent === 'vocab' || $intent === 'general') {
        try {
            $vocabResults = searchVocabulary($cleanQ);
            foreach ($vocabResults as $v)
                $hits[] = array_merge($v, ['score' => 0]);
        } catch (Exception $e) { /* ignore */
        }
    }

    if ($intent === 'grammar' || $intent === 'general') {
        try {
            $grammarResults = searchGrammar($cleanQ);
            foreach ($grammarResults as $g)
                $hits[] = array_merge($g, ['score' => 0]);
        } catch (Exception $e) { /* ignore */
        }
    }

    if ($intent === 'reading' || $intent === 'general') {
        try {
            $readingResults = searchReading($cleanQ);
            foreach ($readingResults as $r)
                $hits[] = array_merge($r, ['score' => 0]);
        } catch (Exception $e) { /* ignore */
        }
    }

    if ($intent === 'simulation' || $intent === 'general') {
        try {
            $simResults = searchSimulations($cleanQ);
            foreach ($simResults as $s)
                $hits[] = array_merge($s, ['score' => 0]);
        } catch (Exception $e) { /* ignore */
        }
    }

    // Scoring / Ranking
    foreach ($hits as &$hit) {
        $score = 0;
        // Exact matches
        if (isset($hit['word_en']) && strtolower($hit['word_en']) === $cleanQ)
            $score += 100;
        if (isset($hit['word_id']) && strtolower($hit['word_id']) === $cleanQ)
            $score += 100;
        if (isset($hit['title']) && strtolower($hit['title']) === $cleanQ)
            $score += 100;

        // Partial matches
        if (isset($hit['title']) && strpos(strtolower($hit['title']), $cleanQ) !== false)
            $score += 50;
        if (isset($hit['word_en']) && strpos(strtolower($hit['word_en']), $cleanQ) !== false)
            $score += 50;
        if (isset($hit['word_id']) && strpos(strtolower($hit['word_id']), $cleanQ) !== false)
            $score += 40;

        // Difficulty bonus
        if (isset($hit['difficulty']) && strpos($q, strtolower($hit['difficulty'])) !== false)
            $score += 20;

        $hit['score'] = $score;
    }
    unset($hit);

    // Sort by score desc
    usort($hits, function ($a, $b) {
        if ($a['score'] === $b['score'])
            return 0;
        return ($a['score'] > $b['score']) ? -1 : 1;
    });

    // Formatting the Response
    if (empty($hits)) {
        $response = "Maaf, saya tidak menemukan materi tentang **'$cleanQ'** di database. \n\nCoba kata kunci yang lebih umum. Saya tahu banyak tentang Grammar, Vocabulary, dan Reading.";
        $suggestions = ["Daftar Grammar", "Vocab Acak", "Reading Practice"];
    } else {
        // Take the top result as the primary answer
        $top = $hits[0];

        if ($top['type'] === 'vocab') {
            $response = "📚 **Vocabulary Found!**\n\n";
            $response .= "🇬🇧 **" . $top['word_en'] . "**";
            if ($top['pronunciation'])
                $response .= " /" . $top['pronunciation'] . "/";
            $response .= "\n🇮🇩 " . $top['word_id'];
            $response .= "\n📂 Category: *" . ($top['category'] ?? 'General') . "*";
            if ($top['example_sentence'])
                $response .= "\n\n💬 *" . $top['example_sentence'] . "*";

            $suggestions[] = "Kata lain (" . ($top['category'] ?? 'General') . ")";
        } else if ($top['type'] === 'grammar') {
            $response = "📘 **Grammar Topic: " . $top['title'] . "**\n";
            $response .= "Level: " . ucfirst($top['difficulty']) . "\n\n";

            // Snippet
            $cleanContent = strip_tags($top['content']);
            $snippet = strlen($cleanContent) > 250 ? substr($cleanContent, 0, 250) . "..." : $cleanContent;
            $response .= $snippet;

            if ($top['example']) {
                $cleanEx = strip_tags($top['example']);
                $exSnippet = strlen($cleanEx) > 100 ? substr($cleanEx, 0, 100) . "..." : $cleanEx;
                $response .= "\n\n📝 Contoh: " . $exSnippet;
            }

            // Note: In a real app, we might construct a clickable link
            // But raw JSON to frontend needs a way to render links if plain text is used.
            // Based on frontend code, it renders simplistic markdown (**bold**, \n newlines).
            // We can add a "Buka Materi" text that the user might interpret as "search for this title".
            $response .= "\n\n*Ketik judul materi untuk melihat detailnya.*";

            $suggestions[] = "Contoh " . $top['title'];
            $suggestions[] = "Rumus " . $top['title'];
        } else if ($top['type'] === 'reading') {
            $response = "📖 **Reading Passage: " . $top['title'] . "**";
            $response .= "\nDifficulty: " . ucfirst($top['difficulty']);
            $response .= "\n\nLatih kemampuan membaca (reading comprehension) Anda dengan topik ini.";

            $suggestions[] = "Cari bacaan lain";
        } else if ($top['type'] === 'simulation') {
            $response = "🎓 **Simulasi Ujian: " . $top['title'] . "**";
            $response .= "\nTipe: " . ($top['sim_type'] ?? 'Exam');
            $response .= "\nLevel: " . ucfirst($top['difficulty']);
            $response .= "\n\nUji kemampuanmu sekarang dengan simulasi ini!";

            $suggestions[] = "Simulasi lain";
        }

        // Mention other hits if any
        if (count($hits) > 1) {
            $response .= "\n\n🔎 **Hasil lain mungkin relevan:**\n";
            $count = 0;
            foreach ($hits as $h) {
                if ($h === $top)
                    continue;
                if ($count >= 3)
                    break;

                if ($h['type'] === 'vocab')
                    $label = $h['word_en'] . " (Vocab)";
                elseif ($h['type'] === 'grammar')
                    $label = $h['title'] . " (Grammar)";
                elseif ($h['type'] === 'reading')
                    $label = $h['title'] . " (Reading)";
                elseif ($h['type'] === 'simulation')
                    $label = $h['title'] . " (Simulasi)";

                $response .= "• " . $label . "\n";
                $count++;
            }
        }
    }
}

echo json_encode([
    'success' => true,
    'response' => $response,
    'suggestions' => $suggestions
]);
