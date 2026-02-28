<?php
/**
 * Tamil Nadu Education Portal - Calendar Page
 * Features: Full-page Study Calendar with Exam Dates & Weekly Study Planner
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
    error_log("AI Tutor Page DB Error: " . $e->getMessage());
    header('Location: ../index.php?error=database_connection_refused');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendar - <?php echo APP_NAME; ?></title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Tamil:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        /* ========== Calendar Page Layout ========== */
        .calendar-page-container {
            max-width: 1200px;
            margin: 0 auto;
            padding-bottom: 40px;
        }

        .calendar-layout {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 28px;
        }

        /* ========== Main Calendar Card ========== */
        .calendar-main-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 4px 24px rgba(0,0,0,0.06);
            border: 1px solid #f0f0f0;
            transition: box-shadow 0.3s ease;
        }

        .calendar-main-card:hover {
            box-shadow: 0 8px 35px rgba(0,0,0,0.09);
        }

        .cal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 24px 30px;
            background: linear-gradient(135deg, #1a7a4c, #27ae60, #2ecc71);
            color: white;
            position: relative;
            overflow: hidden;
        }

        .cal-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 200px;
            height: 200px;
            background: rgba(255,255,255,0.06);
            border-radius: 50%;
        }

        .cal-header::after {
            content: '';
            position: absolute;
            bottom: -60%;
            left: -10%;
            width: 150px;
            height: 150px;
            background: rgba(255,255,255,0.04);
            border-radius: 50%;
        }

        .cal-header-title {
            display: flex;
            align-items: center;
            gap: 14px;
            z-index: 1;
        }

        .cal-header-title i {
            font-size: 22px;
            opacity: 0.9;
        }

        .cal-header-title h3 {
            font-size: 22px;
            font-weight: 700;
            margin: 0;
            letter-spacing: -0.3px;
        }

        .cal-header-title span {
            font-size: 12px;
            opacity: 0.8;
            display: block;
            margin-top: 2px;
        }

        .cal-nav {
            display: flex;
            align-items: center;
            gap: 12px;
            z-index: 1;
        }

        .cal-nav-btn {
            background: rgba(255,255,255,0.18);
            border: 1px solid rgba(255,255,255,0.15);
            color: white;
            width: 38px;
            height: 38px;
            border-radius: 12px;
            cursor: pointer;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            backdrop-filter: blur(4px);
        }

        .cal-nav-btn:hover {
            background: rgba(255,255,255,0.3);
            transform: scale(1.05);
        }

        .cal-month-label {
            font-size: 18px;
            font-weight: 600;
            min-width: 180px;
            text-align: center;
        }

        .cal-today-btn {
            background: rgba(255,255,255,0.2);
            border: 1px solid rgba(255,255,255,0.2);
            color: white;
            padding: 8px 16px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.2s ease;
            font-family: inherit;
        }

        .cal-today-btn:hover {
            background: rgba(255,255,255,0.35);
        }

        /* Calendar Grid */
        .cal-weekdays {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            background: #f8faf9;
            border-bottom: 1px solid #eee;
        }

        .cal-weekday {
            text-align: center;
            font-size: 12px;
            font-weight: 700;
            color: #8e9a96;
            padding: 14px 5px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        .cal-weekday.weekend {
            color: #e57373;
        }

        .cal-days {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            padding: 10px;
            gap: 4px;
        }

        .cal-day {
            aspect-ratio: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 500;
            transition: all 0.2s ease;
            position: relative;
            color: #2c3e50;
        }

        .cal-day:hover:not(.empty) {
            background: #e8f5e9;
            transform: scale(1.08);
        }

        .cal-day.empty {
            cursor: default;
            opacity: 0;
        }

        .cal-day.today {
            background: linear-gradient(135deg, #e3f2fd, #bbdefb);
            font-weight: 800;
            color: #1565c0;
            box-shadow: 0 2px 8px rgba(21, 101, 192, 0.15);
        }

        .cal-day.today::before {
            content: '';
            position: absolute;
            bottom: 4px;
            width: 6px;
            height: 6px;
            background: #1565c0;
            border-radius: 50%;
        }

        .cal-day.exam-marked {
            background: linear-gradient(135deg, #ffebee, #ffcdd2);
            color: #c62828;
            font-weight: 700;
            box-shadow: 0 2px 8px rgba(198, 40, 40, 0.12);
        }

        .cal-day.exam-marked::after {
            content: '📝';
            font-size: 10px;
            position: absolute;
            top: 3px;
            right: 5px;
        }

        .cal-day.in-study-week {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .cal-day.weekend-day {
            color: #e57373;
        }

        .cal-day .day-dot {
            width: 5px;
            height: 5px;
            border-radius: 50%;
            position: absolute;
            bottom: 6px;
        }

        .cal-day .day-dot.exam { background: #e53935; }
        .cal-day .day-dot.study { background: #27ae60; }

        /* ========== Legend ========== */
        .cal-legend {
            display: flex;
            gap: 20px;
            padding: 16px 30px;
            background: #fafbfc;
            border-top: 1px solid #f0f0f0;
            flex-wrap: wrap;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            color: #666;
        }

        .legend-dot {
            width: 12px;
            height: 12px;
            border-radius: 4px;
        }

        .legend-dot.today-dot { background: linear-gradient(135deg, #e3f2fd, #bbdefb); border: 1px solid #90caf9; }
        .legend-dot.exam-dot { background: linear-gradient(135deg, #ffebee, #ffcdd2); border: 1px solid #ef9a9a; }
        .legend-dot.study-dot { background: #e8f5e9; border: 1px solid #a5d6a7; }

        /* ========== Sidebar Panel ========== */
        .calendar-side-panel {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .side-card {
            background: white;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            border: 1px solid #f0f0f0;
            transition: box-shadow 0.3s ease;
        }

        .side-card:hover {
            box-shadow: 0 6px 28px rgba(0,0,0,0.08);
        }

        .side-card-header {
            padding: 18px 22px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 12px;
            background: #fafbfc;
        }

        .side-card-header i {
            font-size: 18px;
        }

        .side-card-header h4 {
            font-size: 15px;
            font-weight: 700;
            color: #2c3e50;
            margin: 0;
        }

        .side-card-body {
            padding: 20px 22px;
        }

        /* ========== Exam Dates Section ========== */
        .exam-header-icon { color: #e53935; }

        .exam-empty {
            text-align: center;
            padding: 20px 10px;
            color: #bbb;
            font-size: 13px;
        }

        .exam-empty i {
            font-size: 32px;
            display: block;
            margin-bottom: 10px;
            opacity: 0.4;
        }

        .exam-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 14px;
            background: #fff5f5;
            border-radius: 12px;
            margin-bottom: 8px;
            font-size: 13px;
            color: #c62828;
            border: 1px solid #ffebee;
            transition: all 0.2s ease;
        }

        .exam-item:hover {
            background: #ffebee;
            transform: translateX(3px);
        }

        .exam-item-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .exam-item-info .exam-date-badge {
            background: #e53935;
            color: white;
            font-size: 10px;
            padding: 3px 8px;
            border-radius: 6px;
            font-weight: 600;
        }

        .exam-item button {
            background: none;
            border: none;
            color: #e5393580;
            cursor: pointer;
            font-size: 14px;
            padding: 4px;
            border-radius: 6px;
            transition: all 0.15s ease;
        }

        .exam-item button:hover {
            color: #e53935;
            background: rgba(229, 57, 53, 0.08);
        }

        /* ========== Study Planner Section ========== */
        .planner-header-icon { color: #27ae60; }

        .planner-select {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid #e0e0e0;
            border-radius: 10px;
            font-size: 13px;
            font-family: inherit;
            background: #fafafa;
            color: #333;
            transition: border-color 0.2s;
            cursor: pointer;
            appearance: auto;
        }

        .planner-select:focus {
            outline: none;
            border-color: #27ae60;
            background: white;
        }

        .planner-input-row {
            display: flex;
            gap: 8px;
            margin-top: 10px;
        }

        .planner-input {
            flex: 1;
            padding: 10px 14px;
            border: 1.5px solid #e0e0e0;
            border-radius: 10px;
            font-size: 13px;
            font-family: inherit;
            background: #fafafa;
            transition: border-color 0.2s;
        }

        .planner-input:focus {
            outline: none;
            border-color: #27ae60;
            background: white;
        }

        .planner-add-btn {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
            border: none;
            width: 42px;
            height: 42px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            flex-shrink: 0;
        }

        .planner-add-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(39, 174, 96, 0.3);
        }

        .topic-list {
            margin-top: 14px;
            max-height: 220px;
            overflow-y: auto;
        }

        .topic-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 14px;
            background: #f0faf4;
            border-radius: 10px;
            margin-bottom: 6px;
            font-size: 13px;
            border: 1px solid #e8f5e9;
            transition: all 0.2s ease;
            color: #2c3e50;
        }

        .topic-item:hover {
            background: #e0f5e9;
            transform: translateX(3px);
        }

        .topic-item i {
            color: #27ae60;
            margin-right: 8px;
        }

        .topic-item button {
            background: none;
            border: none;
            color: #e5393580;
            cursor: pointer;
            font-size: 13px;
            padding: 4px;
            border-radius: 6px;
            transition: all 0.15s ease;
        }

        .topic-item button:hover {
            color: #e53935;
            background: rgba(229, 57, 53, 0.08);
        }

        .topic-empty {
            text-align: center;
            padding: 16px 10px;
            color: #bbb;
            font-size: 12px;
        }

        /* ========== Quick Date Info ========== */
        .date-info-card {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 18px;
            padding: 22px;
            color: white;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .date-info-card::before {
            content: '';
            position: absolute;
            top: -40%;
            right: -30%;
            width: 120px;
            height: 120px;
            background: rgba(255,255,255,0.08);
            border-radius: 50%;
        }

        .date-info-card .date-big {
            font-size: 48px;
            font-weight: 800;
            line-height: 1;
            margin-bottom: 4px;
        }

        .date-info-card .date-month {
            font-size: 16px;
            font-weight: 600;
            opacity: 0.9;
        }

        .date-info-card .date-year {
            font-size: 13px;
            opacity: 0.7;
            margin-top: 2px;
        }

        .date-info-card .date-day-name {
            font-size: 13px;
            opacity: 0.8;
            margin-top: 8px;
            background: rgba(255,255,255,0.15);
            display: inline-block;
            padding: 4px 14px;
            border-radius: 20px;
        }

        /* ========== Responsive ========== */
        @media (max-width: 900px) {
            .calendar-layout {
                grid-template-columns: 1fr;
            }
            
            .calendar-side-panel {
                order: -1;
            }

            .cal-day {
                font-size: 13px;
            }

            .cal-header-title h3 {
                font-size: 18px;
            }
        }

        @media (max-width: 500px) {
            .cal-header {
                flex-direction: column;
                gap: 12px;
                padding: 18px 20px;
            }

            .cal-nav {
                width: 100%;
                justify-content: space-between;
            }

            .cal-day {
                font-size: 12px;
                border-radius: 10px;
            }

            .cal-legend {
                gap: 12px;
                padding: 12px 20px;
            }
        }
        /* ========== Exam Modal ========== */
        .exam-modal-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.45);
            backdrop-filter: blur(4px);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }

        .exam-modal-overlay.active {
            display: flex;
            animation: fadeIn 0.2s ease;
        }

        .exam-modal {
            background: white;
            border-radius: 16px;
            padding: 28px 32px;
            width: 380px;
            max-width: 90vw;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
            animation: slideUp 0.25s ease;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .exam-modal h3 {
            margin: 0 0 6px;
            font-size: 18px;
            color: #1a1a2e;
        }

        .exam-modal .modal-date {
            font-size: 13px;
            color: #888;
            margin-bottom: 18px;
        }

        .exam-modal input {
            width: 100%;
            padding: 12px 14px;
            border: 1.5px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s;
            box-sizing: border-box;
        }

        .exam-modal input:focus {
            border-color: #6c63ff;
            box-shadow: 0 0 0 3px rgba(108, 99, 255, 0.1);
        }

        .exam-modal-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            justify-content: flex-end;
        }

        .exam-modal-buttons button {
            padding: 10px 22px;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .modal-cancel-btn {
            background: #f0f0f0;
            color: #555;
        }

        .modal-cancel-btn:hover {
            background: #e0e0e0;
            color: #333;
        }

        .modal-save-btn {
            background: linear-gradient(135deg, #6c63ff, #5a52d5);
            color: white;
        }

        .modal-save-btn:hover {
            background: linear-gradient(135deg, #5a52d5, #4a43c0);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(108, 99, 255, 0.3);
        }
    </style>
</head>
<body data-user-id="<?php echo $_SESSION['user_id']; ?>">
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
                <a href="ai-tutor.php" class="nav-item active">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Calendar</span>
                </a>
                <a href="quiz-pdf.php" class="nav-item">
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
                    <h2><i class="fas fa-calendar-alt"></i> Study Calendar</h2>
                    <p>Plan your study schedule & track exam dates</p>
                </div>
            </div>
            
            <div class="calendar-page-container reveal">
                <div class="calendar-layout">
                    <!-- Main Calendar -->
                    <div class="calendar-main-card">
                        <div class="cal-header">
                            <div class="cal-header-title">
                                <i class="fas fa-calendar-alt"></i>
                                <div>
                                    <h3 id="calendarMonth">February 2026</h3>
                                    <span>Click on a date to mark an exam</span>
                                </div>
                            </div>
                            <div class="cal-nav">
                                <button class="cal-today-btn" onclick="goToToday()">
                                    <i class="fas fa-crosshairs"></i> Today
                                </button>
                                <button class="cal-nav-btn" onclick="changeMonth(-1)">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <button class="cal-nav-btn" onclick="changeMonth(1)">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            </div>
                        </div>

                        <div class="cal-weekdays">
                            <div class="cal-weekday weekend">Sun</div>
                            <div class="cal-weekday">Mon</div>
                            <div class="cal-weekday">Tue</div>
                            <div class="cal-weekday">Wed</div>
                            <div class="cal-weekday">Thu</div>
                            <div class="cal-weekday">Fri</div>
                            <div class="cal-weekday weekend">Sat</div>
                        </div>

                        <div class="cal-days" id="calendarGrid">
                            <!-- Generated by JS -->
                        </div>

                        <div class="cal-legend">
                            <div class="legend-item">
                                <div class="legend-dot today-dot"></div>
                                <span>Today</span>
                            </div>
                            <div class="legend-item">
                                <div class="legend-dot exam-dot"></div>
                                <span>Exam Day</span>
                            </div>
                            <div class="legend-item">
                                <div class="legend-dot study-dot"></div>
                                <span>Study Week</span>
                            </div>
                        </div>
                    </div>

                    <!-- Side Panel -->
                    <div class="calendar-side-panel">
                        <!-- Quick Date Info -->
                        <div class="date-info-card">
                            <div class="date-big" id="todayDate"></div>
                            <div class="date-month" id="todayMonth"></div>
                            <div class="date-year" id="todayYear"></div>
                            <div class="date-day-name" id="todayDayName"></div>
                        </div>

                        <!-- Upcoming Exams -->
                        <div class="side-card">
                            <div class="side-card-header">
                                <i class="fas fa-exclamation-triangle exam-header-icon"></i>
                                <h4>Upcoming Exams</h4>
                            </div>
                            <div class="side-card-body" id="examDatesList">
                                <!-- Generated by JS -->
                            </div>
                        </div>

                        <!-- Weekly Study Planner -->
                        <div class="side-card">
                            <div class="side-card-header">
                                <i class="fas fa-book-reader planner-header-icon"></i>
                                <h4>Weekly Study Planner</h4>
                            </div>
                            <div class="side-card-body">
                                <select class="planner-select" id="weekSelect">
                                    <option value="">Select a week...</option>
                                </select>
                                <div class="planner-input-row">
                                    <input type="text" class="planner-input" id="topicInput" placeholder="Add a study topic...">
                                    <button class="planner-add-btn" onclick="addStudyTopic()" title="Add Topic">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                                <div class="topic-list" id="studyTopicsList">
                                    <!-- Generated by JS -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Exam Name Modal -->
    <div class="exam-modal-overlay" id="examModal">
        <div class="exam-modal">
            <h3>📝 Add Exam</h3>
            <div class="modal-date" id="examModalDate"></div>
            <input type="text" id="examNameInput" placeholder="Enter exam name..." autocomplete="off">
            <div class="exam-modal-buttons">
                <button class="modal-cancel-btn" onclick="closeExamModal()">Cancel</button>
                <button class="modal-save-btn" onclick="saveExamFromModal()">Save</button>
            </div>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }

        // ============ DATE INFO ============
        (function setTodayInfo() {
            const now = new Date();
            const months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
            const days = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
            document.getElementById('todayDate').textContent = now.getDate();
            document.getElementById('todayMonth').textContent = months[now.getMonth()];
            document.getElementById('todayYear').textContent = now.getFullYear();
            document.getElementById('todayDayName').textContent = days[now.getDay()];
        })();

        // ============ STUDY CALENDAR ============
        let currentDate = new Date();
        let examDates = JSON.parse(localStorage.getItem('examDates') || '{}');
        let studyTopics = JSON.parse(localStorage.getItem('studyTopics') || '{}');

        // Auto-cleanup: remove exam dates that have already passed
        (function cleanupPastExams() {
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            let changed = false;
            Object.keys(examDates).forEach(dateKey => {
                const examDate = new Date(dateKey + 'T23:59:59');
                if (examDate < today) {
                    delete examDates[dateKey];
                    changed = true;
                }
            });
            if (changed) {
                localStorage.setItem('examDates', JSON.stringify(examDates));
            }
        })();
        
        function renderCalendar() {
            const year = currentDate.getFullYear();
            const month = currentDate.getMonth();
            const monthNames = ['January','February','March','April','May','June','July','August','September','October','November','December'];
            
            document.getElementById('calendarMonth').textContent = `${monthNames[month]} ${year}`;
            
            const grid = document.getElementById('calendarGrid');
            const firstDay = new Date(year, month, 1).getDay();
            const daysInMonth = new Date(year, month + 1, 0).getDate();
            const today = new Date();
            
            let html = '';
            
            // Empty cells for days before the 1st
            for (let i = 0; i < firstDay; i++) {
                html += `<div class="cal-day empty"></div>`;
            }
            
            // Day cells
            for (let d = 1; d <= daysInMonth; d++) {
                const dateKey = `${year}-${String(month+1).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
                const isToday = (d === today.getDate() && month === today.getMonth() && year === today.getFullYear());
                const isExam = examDates[dateKey];
                const weekKey = getWeekKey(year, month, d);
                const inStudyWeek = studyTopics[weekKey] && studyTopics[weekKey].length > 0;
                const dayOfWeek = new Date(year, month, d).getDay();
                const isWeekend = (dayOfWeek === 0 || dayOfWeek === 6);
                
                let classes = 'cal-day';
                if (isToday) classes += ' today';
                if (isExam) classes += ' exam-marked';
                else if (inStudyWeek) classes += ' in-study-week';
                if (isWeekend && !isToday && !isExam) classes += ' weekend-day';
                
                const tooltip = isExam ? `📝 ${isExam}` : (inStudyWeek ? '📚 Study week' : 'Click to mark exam');
                
                html += `<div class="${classes}" onclick="toggleExamDate('${dateKey}')" title="${tooltip}">${d}</div>`;
            }
            
            grid.innerHTML = html;
            renderExamDates();
            populateWeekSelect();
        }
        
        function changeMonth(dir) {
            currentDate.setMonth(currentDate.getMonth() + dir);
            renderCalendar();
        }

        function goToToday() {
            currentDate = new Date();
            renderCalendar();
        }
        
        let pendingExamDateKey = null;

        function toggleExamDate(dateKey) {
            if (examDates[dateKey]) {
                delete examDates[dateKey];
                localStorage.setItem('examDates', JSON.stringify(examDates));
                renderCalendar();
            } else {
                openExamModal(dateKey);
            }
        }

        function openExamModal(dateKey) {
            pendingExamDateKey = dateKey;
            const d = new Date(dateKey);
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            document.getElementById('examModalDate').textContent = d.toLocaleDateString('en-IN', options);
            document.getElementById('examNameInput').value = '';
            document.getElementById('examModal').classList.add('active');
            setTimeout(() => document.getElementById('examNameInput').focus(), 100);
        }

        function closeExamModal() {
            document.getElementById('examModal').classList.remove('active');
            pendingExamDateKey = null;
        }

        function saveExamFromModal() {
            const name = document.getElementById('examNameInput').value.trim();
            if (!name || !pendingExamDateKey) return;
            examDates[pendingExamDateKey] = name;
            localStorage.setItem('examDates', JSON.stringify(examDates));
            closeExamModal();
            renderCalendar();
        }

        // Close modal on overlay click or Escape key
        document.getElementById('examModal').addEventListener('click', function(e) {
            if (e.target === this) closeExamModal();
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeExamModal();
        });
        
        function renderExamDates() {
            const list = document.getElementById('examDatesList');
            const today = new Date();
            today.setHours(0,0,0,0);
            
            // Show only upcoming exams
            const sorted = Object.entries(examDates)
                .filter(([date]) => new Date(date) >= today)
                .sort((a,b) => a[0].localeCompare(b[0]));
            
            if (sorted.length === 0) {
                list.innerHTML = `
                    <div class="exam-empty">
                        <i class="fas fa-calendar-check"></i>
                        No upcoming exams.<br>Click on calendar dates to add exams.
                    </div>`;
                return;
            }
            
            list.innerHTML = sorted.map(([date, name]) => {
                const d = new Date(date);
                const diff = Math.ceil((d - today) / (1000 * 60 * 60 * 24));
                const daysLabel = diff === 0 ? 'Today!' : (diff === 1 ? 'Tomorrow' : `${diff} days`);
                return `
                    <div class="exam-item">
                        <div class="exam-item-info">
                            <span class="exam-date-badge">${daysLabel}</span>
                            <span>${name}</span>
                        </div>
                        <button onclick="removeExamDate('${date}')" title="Remove"><i class="fas fa-times"></i></button>
                    </div>`;
            }).join('');
        }
        
        function removeExamDate(dateKey) {
            delete examDates[dateKey];
            localStorage.setItem('examDates', JSON.stringify(examDates));
            renderCalendar();
        }
        
        function getWeekKey(year, month, day) {
            const d = new Date(year, month, day);
            const startOfWeek = new Date(d);
            startOfWeek.setDate(d.getDate() - d.getDay());
            return `${startOfWeek.getFullYear()}-${String(startOfWeek.getMonth()+1).padStart(2,'0')}-${String(startOfWeek.getDate()).padStart(2,'0')}`;
        }
        
        function populateWeekSelect() {
            const sel = document.getElementById('weekSelect');
            const year = currentDate.getFullYear();
            const month = currentDate.getMonth();
            const daysInMonth = new Date(year, month + 1, 0).getDate();
            
            let weeks = new Map();
            for (let d = 1; d <= daysInMonth; d++) {
                const wk = getWeekKey(year, month, d);
                if (!weeks.has(wk)) {
                    const endDate = new Date(year, month, d);
                    endDate.setDate(endDate.getDate() + (6 - endDate.getDay()));
                    const startDate = new Date(year, month, d);
                    startDate.setDate(startDate.getDate() - startDate.getDay());
                    weeks.set(wk, `${startDate.toLocaleDateString('en-IN', {day:'numeric',month:'short'})} - ${endDate.toLocaleDateString('en-IN', {day:'numeric',month:'short'})}`);
                }
            }
            
            sel.innerHTML = '<option value="">Select a week...</option>';
            weeks.forEach((label, key) => {
                const count = (studyTopics[key] || []).length;
                sel.innerHTML += `<option value="${key}">${label}${count ? ' (' + count + ' topics)' : ''}</option>`;
            });
            
            sel.onchange = () => renderStudyTopics();
            renderStudyTopics();
        }
        
        function addStudyTopic() {
            const week = document.getElementById('weekSelect').value;
            const topic = document.getElementById('topicInput').value.trim();
            if (!week) { alert('Please select a week first'); return; }
            if (!topic) return;
            
            if (!studyTopics[week]) studyTopics[week] = [];
            studyTopics[week].push(topic);
            localStorage.setItem('studyTopics', JSON.stringify(studyTopics));
            document.getElementById('topicInput').value = '';
            renderCalendar();
        }
        
        function renderStudyTopics() {
            const week = document.getElementById('weekSelect').value;
            const list = document.getElementById('studyTopicsList');
            
            if (!week || !studyTopics[week] || studyTopics[week].length === 0) {
                list.innerHTML = '<div class="topic-empty">No topics for this week. Select a week and add topics above.</div>';
                return;
            }
            
            list.innerHTML = studyTopics[week].map((t, i) => `
                <div class="topic-item">
                    <span><i class="fas fa-check-circle"></i>${t}</span>
                    <button onclick="removeStudyTopic('${week}', ${i})" title="Remove"><i class="fas fa-times"></i></button>
                </div>
            `).join('');
        }
        
        function removeStudyTopic(week, index) {
            studyTopics[week].splice(index, 1);
            if (studyTopics[week].length === 0) delete studyTopics[week];
            localStorage.setItem('studyTopics', JSON.stringify(studyTopics));
            renderCalendar();
        }

        // Enter key for topic input
        document.getElementById('topicInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') addStudyTopic();
        });
        
        // Initialize calendar
        renderCalendar();

        function toggleSidebar() {
            document.getElementById('sidebar')?.classList.toggle('active');
        }
    </script>
    <script src="../assets/js/main.js"></script>
    <?php include '../includes/chatbox.php'; ?>
</body>
</html>
