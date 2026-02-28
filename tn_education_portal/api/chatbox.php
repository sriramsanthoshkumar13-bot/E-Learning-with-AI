<?php
/**
 * Unified Chatbox API
 * Handles: contacts, messages, send, ai
 */
require_once '../includes/config.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if (!isLoggedIn() && $action !== 'ai') {
    sendJSON(['error' => 'Unauthorized'], 401);
}

try {
    $db = (new Database())->getConnection();
    $userId = $_SESSION['user_id'] ?? 0;

    header('Content-Type: application/json');

    switch ($action) {

        // ── GET CONTACTS ──────────────────────────────────────────────────────────
        // Returns all users except self, with last message + unread count
        case 'contacts':
            $stmt = $db->prepare("
                SELECT
                    u.id,
                    u.full_name AS name,
                    LEFT(u.full_name, 1) AS initial,
                    (
                        SELECT m.message
                        FROM chat_messages m
                        WHERE (m.sender_id = u.id AND m.receiver_id = :me1)
                           OR (m.sender_id = :me2 AND m.receiver_id = u.id)
                        ORDER BY m.created_at DESC
                        LIMIT 1
                    ) AS last_message,
                    (
                        SELECT m.created_at
                        FROM chat_messages m
                        WHERE (m.sender_id = u.id AND m.receiver_id = :me3)
                           OR (m.sender_id = :me4 AND m.receiver_id = u.id)
                        ORDER BY m.created_at DESC
                        LIMIT 1
                    ) AS last_time,
                    (
                        SELECT COUNT(*)
                        FROM chat_messages m
                        WHERE m.sender_id = u.id
                          AND m.receiver_id = :me5
                          AND m.is_read = 0
                    ) AS unread
                FROM users u
                WHERE u.id != :me6
                  AND u.status = 'active'
                ORDER BY last_time DESC, u.full_name ASC
            ");
            $stmt->execute([
                ':me1' => $userId, ':me2' => $userId,
                ':me3' => $userId, ':me4' => $userId,
                ':me5' => $userId, ':me6' => $userId,
            ]);
            $contacts = $stmt->fetchAll();

            // Format time nicely
            foreach ($contacts as &$c) {
                if ($c['last_time']) {
                    $ts = strtotime($c['last_time']);
                    $now = time();
                    $diff = $now - $ts;
                    if ($diff < 60)         $c['time_label'] = 'now';
                    elseif ($diff < 3600)   $c['time_label'] = floor($diff/60) . 'm';
                    elseif ($diff < 86400)  $c['time_label'] = date('g:i A', $ts);
                    else                    $c['time_label'] = date('d M', $ts);
                } else {
                    $c['time_label'] = '';
                }
                $c['unread'] = (int)$c['unread'];
            }

            echo json_encode(['contacts' => $contacts]);
            break;

        // ── GET MESSAGES ─────────────────────────────────────────────────────────
        case 'messages':
            $withId = (int)($_GET['with'] ?? 0);
            if (!$withId) { sendJSON(['error' => 'Missing with'], 400); }

            // Mark incoming as read
            $db->prepare("
                UPDATE chat_messages SET is_read = 1
                WHERE sender_id = ? AND receiver_id = ? AND is_read = 0
            ")->execute([$withId, $userId]);

            $stmt = $db->prepare("
                SELECT m.id, m.sender_id, m.message, m.created_at, u.full_name AS sender_name
                FROM chat_messages m
                JOIN users u ON m.sender_id = u.id
                WHERE (m.sender_id = :me1 AND m.receiver_id = :them1)
                   OR (m.sender_id = :them2 AND m.receiver_id = :me2)
                ORDER BY m.created_at ASC
                LIMIT 100
            ");
            $stmt->execute([':me1'=>$userId,':them1'=>$withId,':them2'=>$withId,':me2'=>$userId]);
            $messages = $stmt->fetchAll();

            foreach ($messages as &$m) {
                $m['mine'] = ($m['sender_id'] == $userId);
                $ts = strtotime($m['created_at']);
                $m['time'] = date('g:i A', $ts);
            }

            echo json_encode(['messages' => $messages, 'me' => $userId]);
            break;

        // ── SEND MESSAGE ─────────────────────────────────────────────────────────
        case 'send':
            $body = json_decode(file_get_contents('php://input'), true);
            $to  = (int)($body['to'] ?? 0);
            $msg = trim($body['message'] ?? '');

            if (!$to || !$msg) { sendJSON(['error' => 'Missing fields'], 400); }

            $stmt = $db->prepare("
                INSERT INTO chat_messages (sender_id, receiver_id, message)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$userId, $to, $msg]);

            echo json_encode(['ok' => true, 'id' => $db->lastInsertId()]);
            break;

        // ── AI CHAT (General) ───────────────────────────────────────────────────
        case 'ai':
            $body = json_decode(file_get_contents('php://input'), true);
            $message = trim($body['message'] ?? '');
            echo json_encode(['response' => cbCallAI($message, 'chat')]);
            break;

        // ── QUIZ GENERATION ──────────────────────────────────────────────────────
        case 'quiz':
            $body = json_decode(file_get_contents('php://input'), true);
            $topic = trim($body['message'] ?? '');
            $count = (int)($body['count'] ?? 10);
            $quiz = cbGenerateQuiz($topic, $count);
            echo json_encode(['quiz' => $quiz]);
            break;

        // ── PDF ANALYSIS ─────────────────────────────────────────────────────────
        case 'pdf':
            $body = json_decode(file_get_contents('php://input'), true);
            $text = trim($body['message'] ?? ''); // Usually containing the extracted text
            $reply = cbCallAI($text, 'pdf');
            echo json_encode(['response' => $reply]);
            break;

        default:
            sendJSON(['error' => 'Unknown action'], 400);
    }
} catch (PDOException $e) {
    error_log("Chatbox API DB Error: " . $e->getMessage());
    sendJSON(['error' => 'Database connection failed. Please ensure MySQL is running.'], 500);
}

/**
 * Call OpenRouter AI
 */
function cbCallAI($message, $mode = 'chat') {
    $apiKey = OPENROUTER_API_KEY;
    if (!$apiKey) return "AI is not configured. Please set OPENROUTER_API_KEY in .env";

    $system = "You are a 'real' AI Tutor and educational assistant for Tamil Nadu students. 
    CRITICAL: Always detect the user's language. If they message you in Tamil (தமிழ்), reply ONLY in Tamil. If they message you in English, reply in English. If they use a mix, respond in a helpful bilingual manner.
    Persona: Encouraging, knowledgeable, and concise. 
    Use Markdown for formatting (bold, lists, etc.) and code blocks for code. Keep explanations simple but professional.";
    
    if ($mode === 'pdf') {
        $system = "You are an educational AI expert. Analyze the provided text and provide a summary and key concepts. 
        MANDATORY: Provide the response in BOTH English and Tamil (தமிழ்) sections. 
        Use Markdown formatting for clear readability.";
    }

    $payload = json_encode([
        'model' => OPENROUTER_MODEL ?: 'google/gemini-2.0-flash-001',
        'messages' => [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user',   'content' => $message],
        ],
        'max_tokens' => ($mode === 'pdf' ? 1500 : 500),
    ]);

    $ch = curl_init('https://openrouter.ai/api/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
            'HTTP-Referer: ' . (OPENROUTER_SITE_URL ?: APP_URL),
            'X-Title: ' . (OPENROUTER_SITE_NAME ?: APP_NAME),
        ],
        CURLOPT_TIMEOUT => 45,
    ]);
    $result = curl_exec($ch);
    curl_close($ch);

    $data = json_decode($result, true);
    return $data['choices'][0]['message']['content'] ?? 'Sorry, I could not process that.';
}

/**
 * Generate Quiz (AI with Static Fallback)
 */
function cbGenerateQuiz($topic, $count) {
    $apiKey = OPENROUTER_API_KEY;
    if ($apiKey) {
        $seed = rand(1000, 9999);
        $prompt = "Generate {$count} UNIQUE MCQs on topic: \"$topic\". Target: competitive exams (TNPSC, UPSC etc). Return ONLY a JSON array: [{\"question\":\"\",\"options\":[\"\",\"\",\"\",\"\"],\"answer\":\"a\"}] (a,b,c,or d). Fresh questions only.";
        
        $payload = json_encode([
            'model' => OPENROUTER_MODEL ?: 'google/gemini-2.0-flash-001',
            'messages' => [
                ['role' => 'system', 'content' => 'Follow format strictly. Return JSON array only.'],
                ['role' => 'user',   'content' => $prompt],
            ],
            'temperature' => 0.8
        ]);

        $ch = curl_init('https://openrouter.ai/api/v1/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload, CURLOPT_TIMEOUT => 45,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $apiKey]
        ]);
        $res = curl_exec($ch);
        curl_close($ch);

        $data = json_decode($res, true);
        $content = $data['choices'][0]['message']['content'] ?? '';
        $content = preg_replace('/```(?:json)?\s*/i', '', $content);
        $quiz = json_decode(trim($content), true);
        if (is_array($quiz) && count($quiz) > 0) return array_slice($quiz, 0, $count);
    }
    
    // Static Fallback Bank (Brief version for space)
    $banks = [
        'science' => [
            ['question'=>'Chemical symbol for water?','options'=>['H2O','CO2','NaCl','O2'],'answer'=>'a'],
            ['question'=>'Process by which plants make food?','options'=>['Respiration','Photosynthesis','Fermentation','Digestion'],'answer'=>'b']
        ],
        'history' => [
            ['question'=>'India independence year?','options'=>['1947','1950','1942','1945'],'answer'=>'a'],
            ['question'=>'First President of India?','options'=>['Nehru','Prasad','Ambedkar','Patel'],'answer'=>'b']
        ],
        'tamil' => [
            ['question'=>'திருக்குறள் எத்தனை அதிகாரம்?','options'=>['100','133','120','150'],'answer'=>'b'],
            ['question'=>'சிலப்பதிகாரம் எழுதியவர்?','options'=>['கம்பர்','வள்ளுவர்','இளங்கோ','பாரதி'],'answer'=>'c']
        ],
        'general' => [
            ['question'=>'Capital of Tamil Nadu?','options'=>['Chennai','Madurai','Coimbatore','Trichy'],'answer'=>'a'],
            ['question'=>'National bird of India?','options'=>['Sparrow','Peacock','Parrot','Eagle'],'answer'=>'b']
        ]
    ];
    $topic = strtolower($topic);
    $bank = $banks['general'];
    if (strpos($topic,'sci')!==false) $bank = $banks['science'];
    elseif (strpos($topic,'hist')!==false) $bank = $banks['history'];
    elseif (strpos($topic,'tam')!==false) $bank = $banks['tamil'];
    shuffle($bank);
    return array_slice($bank, 0, $count);
}
