<?php
/**
 * Tamil Nadu Education Portal - Quiz & PDF Analysis Page
 * Standalone page for taking quizzes and uploading PDFs for analysis
 */

require_once '../includes/config.php';
requireLogin();

try {
    $db = (new Database())->getConnection();
    $user = getUserById($db, $_SESSION['user_id']);

    if (!$user) {
        session_destroy();
        header('Location: ../index.php?error=session_invalid');
        exit;
    }
} catch (PDOException $e) {
    error_log("Quiz-PDF Page DB Error: " . $e->getMessage());
    header('Location: ../index.php?error=database_connection_refused');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz & PDF Analysis - <?php echo APP_NAME; ?></title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Tamil:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        /* ============ HERO BANNER ============ */
        .qp-hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            border-radius: var(--tn-border-radius);
            padding: 40px 35px;
            color: white;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }

        .qp-hero::before {
            content: '';
            position: absolute;
            top: -60%;
            right: -8%;
            width: 320px;
            height: 320px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 50%;
        }

        .qp-hero::after {
            content: '';
            position: absolute;
            bottom: -40%;
            left: 15%;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.06);
            border-radius: 50%;
        }

        .qp-hero h2 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 8px;
            position: relative;
            z-index: 1;
        }

        .qp-hero p {
            opacity: 0.9;
            font-size: 14px;
            position: relative;
            z-index: 1;
            max-width: 600px;
            line-height: 1.6;
        }

        .qp-hero-badges {
            display: flex;
            gap: 12px;
            margin-top: 18px;
            position: relative;
            z-index: 1;
            flex-wrap: wrap;
        }

        .qp-hero-badge {
            background: rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.25);
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* ============ FEATURE CARDS GRID ============ */
        .qp-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 30px;
        }

        .qp-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            transition: transform 0.25s ease, box-shadow 0.25s ease;
            border: 1px solid #f0f0f0;
        }

        .qp-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 35px rgba(0,0,0,0.1);
        }

        .qp-card-header {
            padding: 28px 28px 18px;
            text-align: center;
        }

        .qp-card-header .qp-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 14px;
            font-size: 28px;
        }

        .qp-card.quiz .qp-icon {
            background: linear-gradient(135deg, #f39c12, #f1c40f);
            color: white;
            box-shadow: 0 8px 20px rgba(243, 156, 18, 0.3);
        }

        .qp-card.pdf .qp-icon {
            background: linear-gradient(135deg, #e91e63, #f06292);
            color: white;
            box-shadow: 0 8px 20px rgba(233, 30, 99, 0.3);
        }

        .qp-card-header h3 {
            font-size: 20px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 6px;
        }

        .qp-card-header p {
            font-size: 13px;
            color: #95a5a6;
            line-height: 1.5;
        }

        .qp-card-body {
            padding: 0 28px 28px;
        }

        /* ============ QUIZ FORM ============ */
        .qp-input-group {
            margin-bottom: 16px;
        }

        .qp-input-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #555;
            margin-bottom: 8px;
        }

        .qp-input-group label i {
            margin-right: 5px;
            opacity: 0.7;
        }

        .qp-input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #eef0f2;
            border-radius: 12px;
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.25s, box-shadow 0.25s;
            background: #fafbfc;
        }

        .qp-input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.12);
            background: white;
        }

        .qp-btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 700;
            color: white;
            transition: all 0.25s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            letter-spacing: 0.3px;
        }

        .qp-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }

        .qp-btn:active {
            transform: translateY(0);
        }

        .qp-btn:disabled {
            background: #bdc3c7 !important;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .qp-btn.quiz-btn {
            background: linear-gradient(135deg, #f39c12, #e67e22);
        }

        .qp-btn.pdf-btn {
            background: linear-gradient(135deg, #e91e63, #c2185b);
        }

        .qp-hint {
            font-size: 12px;
            color: #b0b0b0;
            margin-top: 12px;
            line-height: 1.6;
            text-align: center;
        }

        /* ============ PDF UPLOAD ============ */
        .qp-upload-area {
            border: 2.5px dashed #e0e0e0;
            border-radius: 16px;
            padding: 35px 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 16px;
            background: #fafbfc;
            position: relative;
        }

        .qp-upload-area:hover {
            border-color: #e91e63;
            background: #fce4ec;
        }

        .qp-upload-area.dragover {
            border-color: #e91e63;
            background: #fce4ec;
            transform: scale(1.01);
        }

        .qp-upload-area i {
            font-size: 40px;
            color: #e91e63;
            margin-bottom: 10px;
        }

        .qp-upload-area p {
            font-size: 14px;
            color: #777;
            margin: 4px 0;
        }

        .qp-upload-area .qp-upload-sub {
            font-size: 12px;
            color: #bbb;
        }

        .qp-file-name {
            font-size: 13px;
            color: #e91e63;
            font-weight: 600;
            margin-top: 10px;
            display: none;
            animation: fadeIn 0.3s ease;
        }

        /* ============ QUIZ RESULT AREA ============ */
        .qp-result-section {
            margin-top: 30px;
        }

        .qp-result-title {
            font-size: 16px;
            font-weight: 700;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 18px;
            padding-bottom: 12px;
            border-bottom: 2px solid #f0f0f0;
        }

        /* Interactive Quiz Styles */
        .qp-quiz-container {
            background: white;
            border-radius: 16px;
            padding: 24px;
            border: 2px solid #f39c12;
            animation: slideUp 0.4s ease;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .qp-quiz-header {
            text-align: center;
            margin-bottom: 24px;
            padding-bottom: 18px;
            border-bottom: 2px solid #f5f5f5;
        }

        .qp-quiz-header h3 {
            color: #f39c12;
            font-size: 20px;
            margin: 0;
        }

        .qp-quiz-header p {
            color: #999;
            font-size: 13px;
            margin: 6px 0 0;
        }

        .qp-quiz-progress {
            background: #f0f0f0;
            border-radius: 50px;
            height: 6px;
            margin-top: 14px;
            overflow: hidden;
        }

        .qp-quiz-progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #f39c12, #f1c40f);
            border-radius: 50px;
            transition: width 0.4s ease;
        }

        .qp-question {
            margin-bottom: 22px;
            padding: 18px;
            background: #fafafa;
            border-radius: 12px;
            border-left: 4px solid #f39c12;
            animation: fadeIn 0.3s ease;
        }

        .qp-question h4 {
            font-size: 15px;
            color: #333;
            margin-bottom: 14px;
            line-height: 1.6;
        }

        .qp-option {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 14px;
            margin-bottom: 8px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.2s ease;
            border: 2px solid #e8e8e8;
            background: white;
        }

        .qp-option:hover {
            background: #fff8e1;
            border-color: #f39c12;
        }

        .qp-option.selected {
            background: #fff8e1;
            border-color: #f39c12;
            font-weight: 600;
        }

        .qp-option.correct {
            background: #e8f5e9;
            border-color: #4caf50;
            color: #2e7d32;
        }

        .qp-option.wrong {
            background: #ffebee;
            border-color: #ef5350;
            color: #c62828;
        }

        .qp-option input[type='radio'] {
            accent-color: #f39c12;
            width: 18px;
            height: 18px;
            flex-shrink: 0;
        }

        .qp-option label {
            cursor: pointer;
            font-size: 14px;
            flex: 1;
        }

        .qp-quiz-submit {
            display: block;
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 18px;
            transition: all 0.25s;
        }

        .qp-quiz-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(243, 156, 18, 0.3);
        }

        .qp-quiz-submit:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .qp-score {
            text-align: center;
            padding: 28px;
            margin-top: 18px;
            border-radius: 16px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            animation: slideUp 0.5s ease;
        }

        .qp-score .score-emoji {
            font-size: 48px;
            margin-bottom: 12px;
        }

        .qp-score .score-number {
            font-size: 48px;
            font-weight: 800;
        }

        .qp-score .score-label {
            font-size: 15px;
            opacity: 0.9;
            margin-top: 6px;
        }

        .qp-score .score-bar {
            margin: 16px auto 0;
            width: 80%;
            height: 8px;
            background: rgba(255,255,255,0.2);
            border-radius: 50px;
            overflow: hidden;
        }

        .qp-score .score-bar-fill {
            height: 100%;
            background: white;
            border-radius: 50px;
            transition: width 1s ease;
        }

        .qp-try-again {
            margin-top: 16px;
            padding: 10px 24px;
            background: rgba(255,255,255,0.2);
            border: 1px solid rgba(255,255,255,0.4);
            color: white;
            border-radius: 50px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.2s;
        }

        .qp-try-again:hover {
            background: rgba(255,255,255,0.35);
        }

        /* ============ PDF RESULT ============ */
        .qp-pdf-result {
            background: #fafbfc;
            border-radius: 14px;
            padding: 24px;
            border: 1px solid #e8e8e8;
            line-height: 1.8;
            font-size: 14px;
            color: #444;
            animation: slideUp 0.4s ease;
        }

        .qp-pdf-result strong {
            color: #2c3e50;
        }

        /* ============ LOADING SPINNER ============ */
        .qp-loading {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px;
            gap: 16px;
            animation: fadeIn 0.3s ease;
        }

        .qp-spinner {
            width: 44px;
            height: 44px;
            border: 4px solid #eee;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        .qp-spinner.quiz-spin { border-top-color: #f39c12; }
        .qp-spinner.pdf-spin { border-top-color: #e91e63; }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .qp-loading p {
            font-size: 14px;
            color: #888;
            font-weight: 500;
        }

        /* ============ RESPONSIVE ============ */
        @media (max-width: 900px) {
            .qp-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .qp-hero {
                padding: 28px 22px;
            }
            .qp-hero h2 {
                font-size: 22px;
            }
        }
    </style>
</head>
<body data-user-id="<?php echo $_SESSION['user_id']; ?>">
    <!-- Mobile Menu Toggle -->
    <button class="mobile-menu-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <div class="dashboard-page">
        <!-- Sidebar Navigation -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <img src="../assets/images/tn_logo.png" alt="Tamil Nadu Government Logo" style="width: 80%; height: 80%; object-fit: contain;">
                </div>
                <h3><?php echo APP_NAME; ?></h3>
                <p>Government of Tamil Nadu</p>
            </div>
            
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-item">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
                <a href="textbooks.php" class="nav-item">
                    <i class="fas fa-book"></i>
                    <span>Textbooks</span>
                </a>
                <a href="exams.php" class="nav-item">
                    <i class="fas fa-file-alt"></i>
                    <span>Exams</span>
                </a>
                <a href="videos.php" class="nav-item">
                    <i class="fab fa-youtube"></i>
                    <span>Videos</span>
                </a>
                <a href="ai-tutor.php" class="nav-item">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Calendar</span>
                </a>
                <a href="quiz-pdf.php" class="nav-item active">
                    <i class="fas fa-pen-fancy"></i>
                    <span>Quiz & PDF</span>
                </a>

                <?php if (isAdmin()): ?>
                <a href="../admin/index.php" class="nav-item">
                    <i class="fas fa-cog"></i>
                    <span>Admin Panel</span>
                </a>
                <?php endif; ?>
            </nav>
            
            <div class="sidebar-footer">
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <h4><?php echo htmlspecialchars($user['full_name']); ?></h4>
                        <p><?php echo ucfirst($user['role']); ?></p>
                    </div>
                </div>
                <a href="../api/logout.php" class="nav-item" style="margin-top: 15px; color: #e74c3c;">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <div class="top-header">
                <div class="header-title">
                    <h2><i class="fas fa-pen-fancy"></i> Quiz & PDF Analysis</h2>
                    <p>Test your knowledge and analyze documents</p>
                </div>
            </div>
            
            <!-- Hero Banner -->
            <div class="qp-hero reveal">
                <h2><i class="fas fa-brain"></i> Smart Study Tools</h2>
                <p>Take AI-generated quizzes on any topic to test your knowledge, or upload PDFs to get instant bilingual analysis and explanations in English & Tamil.</p>
                <div class="qp-hero-badges">
                    <span class="qp-hero-badge"><i class="fas fa-check-circle"></i> Instant Results</span>
                    <span class="qp-hero-badge"><i class="fas fa-language"></i> Tamil & English</span>
                    <span class="qp-hero-badge"><i class="fas fa-infinity"></i> Unlimited Quizzes</span>
                </div>
            </div>
            
            <!-- Feature Cards -->
            <div class="qp-grid">
                <!-- Quiz Card -->
                <div class="qp-card quiz reveal">
                    <div class="qp-card-header">
                        <div class="qp-icon">
                            <i class="fas fa-trophy"></i>
                        </div>
                        <h3>📝 Take a Quiz</h3>
                        <p>Generate MCQ quizzes on any topic — Science, Maths, History, Tamil, and more!</p>
                    </div>
                    <div class="qp-card-body">
                        <div class="qp-input-group">
                            <label><i class="fas fa-book"></i> Quiz Topic</label>
                            <input type="text" class="qp-input" id="quizTopic" placeholder="E.g. Indian History, Science, Tamil Grammar...">
                        </div>
                        <div class="qp-input-group">
                            <label><i class="fas fa-list-ol"></i> Number of Questions</label>
                            <select class="qp-input" id="quizCount">
                                <option value="5">5 Questions</option>
                                <option value="10" selected>10 Questions</option>
                                <option value="15">15 Questions</option>
                                <option value="20">20 Questions</option>
                            </select>
                        </div>
                        <button class="qp-btn quiz-btn" id="quizGenBtn" onclick="startQuiz()">
                            <i class="fas fa-play-circle"></i> Generate Quiz
                        </button>
                        <p class="qp-hint">🎯 AI generates fresh questions each time. Answer all, then submit to see your score!</p>
                    </div>
                    
                    <!-- Quiz result renders here -->
                    <div id="quizResultArea" class="qp-card-body qp-result-section" style="display:none; padding-top:0;">
                        <div class="qp-result-title"><i class="fas fa-trophy" style="color:#f39c12;"></i> Your Quiz</div>
                        <div id="quizContent"></div>
                    </div>
                </div>
                
                <!-- PDF Card -->
                <div class="qp-card pdf reveal">
                    <div class="qp-card-header">
                        <div class="qp-icon">
                            <i class="fas fa-file-pdf"></i>
                        </div>
                        <h3>📄 PDF Analyzer</h3>
                        <p>Upload any PDF or text file and get AI-powered summaries & explanations.</p>
                    </div>
                    <div class="qp-card-body">
                        <div class="qp-upload-area" id="uploadArea" onclick="document.getElementById('pdfInput').click()">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <p>Click or drag & drop a file here</p>
                            <p class="qp-upload-sub">PDF or TXT — Max 10 MB</p>
                            <p class="qp-file-name" id="selectedFileName"></p>
                        </div>
                        <input type="file" id="pdfInput" accept=".pdf,.txt" style="display:none" onchange="handleFileSelect(this)">
                        <button class="qp-btn pdf-btn" id="pdfAnalyzeBtn" onclick="analyzePdf()">
                            <i class="fas fa-search-plus"></i> Analyze & Explain
                        </button>
                        <p class="qp-hint">📄 The AI will extract text, summarize key points, and explain in Tamil & English.</p>
                    </div>
                    
                    <!-- PDF result renders here -->
                    <div id="pdfResultArea" class="qp-card-body qp-result-section" style="display:none; padding-top:0;">
                        <div class="qp-result-title"><i class="fas fa-file-alt" style="color:#e91e63;"></i> Analysis Result</div>
                        <div id="pdfContent"></div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }

        let quizIdCounter = 0;
        function startQuiz() {
            const topic = document.getElementById('quizTopic').value.trim();
            const count = document.getElementById('quizCount').value;
            if (!topic) { alert('Please enter a quiz topic'); return; }
            const resultArea = document.getElementById('quizResultArea');
            const content = document.getElementById('quizContent');
            resultArea.style.display = 'block';
            content.innerHTML = `<div class="qp-loading"><div class="qp-spinner quiz-spin"></div><p>Generating ${count} questions on "${topic}"...</p></div>`;
            document.getElementById('quizGenBtn').disabled = true;
            resultArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
            fetch('../api/chatbox.php?action=quiz', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ message: topic, count: parseInt(count) })
            })
            .then(r => r.json())
            .then(data => {
                document.getElementById('quizGenBtn').disabled = false;
                if (data.quiz && data.quiz.length > 0) renderQuiz(data.quiz, topic);
                else content.innerHTML = `<div class="qp-pdf-result" style="border-color:#f39c12; text-align:center;"><i class="fas fa-exclamation-triangle" style="font-size:28px; color:#f39c12; display:block; margin-bottom:10px;"></i>Could not generate quiz. Please try a different topic.</div>`;
            })
            .catch(() => {
                document.getElementById('quizGenBtn').disabled = false;
                content.innerHTML = `<div class="qp-pdf-result" style="border-color:#e74c3c; text-align:center;"><i class="fas fa-times-circle" style="font-size:28px; color:#e74c3c; display:block; margin-bottom:10px;"></i>Error generating quiz.</div>`;
            });
        }

        function renderQuiz(questions, topic) {
            const quizId = 'qp_quiz_' + (++quizIdCounter);
            const content = document.getElementById('quizContent');
            let questionsHtml = questions.map((q, i) => {
                const opts = q.options.map((opt, j) => {
                    const letter = String.fromCharCode(97 + j);
                    return `<div class="qp-option" onclick="pickOption(this, '${quizId}', ${i}, '${letter}')"><input type="radio" name="${quizId}_q${i}" value="${letter}" id="${quizId}_q${i}_${letter}"><label for="${quizId}_q${i}_${letter}">${opt}</label></div>`;
                }).join('');
                return `<div class="qp-question" id="${quizId}_q_${i}" data-answer="${q.answer}"><h4>Q${i + 1}. ${q.question}</h4>${opts}</div>`;
            }).join('');
            content.innerHTML = `<div class="qp-quiz-container" id="${quizId}"><div class="qp-quiz-header"><h3>📝 ${topic}</h3><p>${questions.length} Questions — Select your answers and submit</p><div class="qp-quiz-progress"><div class="qp-quiz-progress-bar" id="${quizId}_progress" style="width:0%"></div></div></div>${questionsHtml}<button class="qp-quiz-submit" id="${quizId}_submit" onclick="submitQuiz('${quizId}', ${questions.length})"><i class="fas fa-check-circle"></i> Submit Quiz</button></div>`;
            content.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        function pickOption(el, quizId, qIdx, val) {
            const parent = el.closest('.qp-question');
            parent.querySelectorAll('.qp-option').forEach(o => o.classList.remove('selected'));
            el.classList.add('selected');
            el.querySelector('input').checked = true;
            updateProgress(quizId);
        }

        function updateProgress(quizId) {
            const container = document.getElementById(quizId);
            const total = container.querySelectorAll('.qp-question').length;
            const answered = container.querySelectorAll('input[type="radio"]:checked').length;
            const bar = document.getElementById(`${quizId}_progress`);
            bar.style.width = Math.round((answered / total) * 100) + '%';
        }

        function submitQuiz(quizId, total) {
            const container = document.getElementById(quizId);
            let correct = 0;
            let answered = 0;
            for (let i = 0; i < total; i++) {
                const qDiv = document.getElementById(`${quizId}_q_${i}`);
                const correctAns = qDiv.dataset.answer.toLowerCase();
                const selected = container.querySelector(`input[name="${quizId}_q${i}"]:checked`);
                const allOpts = qDiv.querySelectorAll('.qp-option');
                if (selected) {
                    answered++;
                    const userAns = selected.value;
                    qDiv.querySelectorAll('.qp-option').forEach(opt => {
                        const radio = opt.querySelector('input');
                        const v = radio.value;
                        const lbl = opt.querySelector('label')?.textContent || '';
                        if (v === correctAns) opt.innerHTML = `<i class="fas fa-check-circle" style="color:#4caf50;"></i> <label style="color:#2e7d32;font-weight:700;">${lbl} ✓ Correct</label>`;
                        else if (v === userAns) opt.innerHTML = `<i class="fas fa-times-circle" style="color:#ef5350;"></i> <label style="color:#c62828;text-decoration:line-through;">${lbl} ✗ Yours</label>`;
                        radio.disabled = true;
                        opt.onclick = null;
                        opt.style.cursor = 'default';
                    });
                    if (userAns === correctAns) correct++;
                } else {
                    qDiv.style.borderLeft = '4px solid #e74c3c';
                    qDiv.querySelectorAll('.qp-option').forEach(opt => {
                        const radio = opt.querySelector('input');
                        const lbl = opt.querySelector('label')?.textContent || '';
                        if (radio.value === correctAns) opt.innerHTML = `<i class="fas fa-check-circle" style="color:#4caf50;"></i> <label style="color:#2e7d32;font-weight:700;">${lbl} ✓ Correct</label>`;
                        radio.disabled = true;
                        opt.onclick = null;
                        opt.style.cursor = 'default';
                    });
                }
            }
            const pct = Math.round((correct / total) * 100);
            document.getElementById(`${quizId}_submit`).outerHTML = `<div class="qp-score"><div class="score-number">${correct} / ${total} Correct</div><div class="score-label">${pct}% Score</div><button class="qp-try-again" onclick="retryNewQuiz('${quizId}')"><i class="fas fa-redo"></i> Retry Topic</button><button class="qp-try-again" onclick="resetQuiz()" style="margin-left:10px;">New Topic</button></div>`;
            const bar = document.getElementById(`${quizId}_progress`);
            if (bar) bar.style.width = '100%';
        }

        function retryNewQuiz(quizId) { startQuiz(); }
        function resetQuiz() { document.getElementById('quizResultArea').style.display = 'none'; document.getElementById('quizTopic').value = ''; }

        let selectedFile = null;
        function handleFileSelect(input) {
            if (input.files && input.files[0]) {
                selectedFile = input.files[0];
                const nameEl = document.getElementById('selectedFileName');
                nameEl.textContent = '📎 ' + selectedFile.name;
                nameEl.style.display = 'block';
            }
        }

        function analyzePdf() {
            if (!selectedFile) { alert('Please upload a file'); return; }
            const resultArea = document.getElementById('pdfResultArea');
            const content = document.getElementById('pdfContent');
            resultArea.style.display = 'block';
            content.innerHTML = `<div class="qp-loading"><div class="qp-spinner pdf-spin"></div><p>Analyzing...</p></div>`;
            document.getElementById('pdfAnalyzeBtn').disabled = true;
            const formData = new FormData();
            formData.append('pdf', selectedFile);
            fetch('../api/pdf-extract.php', { method: 'POST', body: formData })
            .then(r => r.json())
            .then(data => {
                if (data.success && data.text) {
                    fetch('../api/chatbox.php?action=pdf', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ message: data.text.substring(0, 2000) })
                    })
                    .then(r => r.json())
                    .then(aiData => {
                        document.getElementById('pdfAnalyzeBtn').disabled = false;
                        content.innerHTML = `<div class="qp-pdf-result">${(aiData.response || '').replace(/\n/g, '<br>')}</div>`;
                    });
                } else {
                    document.getElementById('pdfAnalyzeBtn').disabled = false;
                    content.innerHTML = `<div class="qp-pdf-result">Extraction failed.</div>`;
                }
            });
        }

        document.getElementById('quizTopic').addEventListener('keypress', (e) => { if (e.key === 'Enter') startQuiz(); });

        function toggleSidebar() {
            document.getElementById('sidebar')?.classList.toggle('active');
        }
    </script>
    <script src="../assets/js/main.js"></script>
    <?php include '../includes/chatbox.php'; ?>
</body>
</html>
