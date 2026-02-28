<?php
/**
 * Tamil Nadu Education Portal - Exams Page (Page 4)
 * Start Your Exam with Video Support
 */

require_once '../includes/config.php';
requireLogin();

try {
    $db = (new Database())->getConnection();

    if ($db) {
        // Seed exams table with default data if it's empty (one-time migration)
        $examCountResult = $db->query("SELECT COUNT(*) FROM exams");
        $examCount = $examCountResult ? $examCountResult->fetchColumn() : 0;
        
        if ($examCount == 0) {
            $defaultExams = [
                ['TNPSC Group 1', 'tn_government', 'Tamil Nadu Public Service Commission Group 1 Services Examination for various administrative posts including Deputy Collector, DSP, and Assistant Commissioner.', "Bachelor's degree from recognized university.\nAge: 21-32 years.\nMust be an Indian citizen.", "General Studies: Indian History, Geography, Polity, Economy\nAptitude & Mental Ability\nTamil/English Language Proficiency\nCurrent Affairs & Tamil Nadu Specific Topics", 'Notification: March 2026|Preliminary Exam: June 2026|Mains Exam: September 2026|Results: February 2027', 'https://tnpsc.gov.in', '', 'active'],
                ['TNPSC Group 2', 'tn_government', 'Combined Civil Services Examination for Group II and IIA services including Sub-Registrar, Assistant Section Officer, and Municipal Commissioner.', "Bachelor's degree from recognized university.\nAge: 18-30 years.", "General Tamil / General English\nGeneral Studies: History, Geography, Polity, Science\nAptitude & Mental Ability Test\nCurrent Events", 'Notification: April 2026|Application Deadline: May 2026|Preliminary Exam: July 2026|Results: January 2027', 'https://tnpsc.gov.in', '', 'active'],
                ['TNPSC Group 4 (VAO)', 'tn_government', 'Village Administrative Officer examination for revenue administration posts in Tamil Nadu villages.', "Class 10 (SSLC) pass from recognized board.\nAge: 18-30 years.\nMust be a resident of Tamil Nadu.", "General Tamil\nGeneral English\nGeneral Knowledge & Current Affairs\nAptitude & Mental Ability", 'Notification: February 2026|Exam Date: May 2026|Results: July 2026', 'https://tnpsc.gov.in', '', 'active'],
                ['TRB PG Assistant', 'tn_government', 'Teachers Recruitment Board examination for Post Graduate Assistants in Tamil Nadu government schools.', "PG Degree in the relevant subject with B.Ed.\nAge: Not exceeding 57 years.", "General Knowledge & Current Affairs\nEducational Psychology & Methodology\nSubject Knowledge\nComputer Literacy", 'Notification: May 2026|Exam Date: August 2026|Results: October 2026', 'https://trb.tn.gov.in', '', 'active'],
                ['TN TET', 'tn_government', 'Tamil Nadu Teacher Eligibility Test for aspiring primary and upper primary school teachers.', "Paper I: D.El.Ed or equivalent.\nPaper II: Graduation with D.El.Ed/B.Ed.\nNo upper age limit.", "Child Development & Pedagogy\nLanguage I (Tamil)\nLanguage II (English)\nMathematics\nEnvironmental Studies", 'Notification: March 2026|Exam Date: June 2026|Results: August 2026', 'https://trb.tn.gov.in', '', 'active'],
                ['TNUSRB SI', 'tn_government', 'Tamil Nadu Uniformed Services Recruitment Board Sub Inspector of Police examination.', "Bachelor's degree.\nAge: 20-28 years.\nPhysical fitness standards apply.", "General Knowledge & Current Affairs\nPsychology\nCriminology & Police Administration\nPhysical Efficiency Test", 'Notification: April 2026|Written Exam: July 2026|Results: November 2026', 'https://tnusrb.tn.gov.in', '', 'active'],
                ['TANGEDCO (TNEB)', 'tn_government', 'Tamil Nadu Generation and Distribution Corporation recruitment for technical and non-technical posts.', "Technical: Diploma/Degree in Engineering.\nNon-Technical: 10th/12th pass.\nAge: 18-30 years.", "Electrical Engineering Fundamentals\nGeneral Knowledge & Current Affairs\nAptitude & Reasoning", 'Notification: May 2026|Exam Date: August 2026|Results: October 2026', 'https://tangedco.gov.in', '', 'active'],
                ['NEET UG', 'state_government', 'National Eligibility cum Entrance Test for MBBS, BDS, AYUSH, and other medical courses across India.', "10+2 with Physics, Chemistry, Biology.\nMinimum 50% aggregate.\nAge: 17+ years.", "Physics: Mechanics, Thermodynamics, Optics, Modern Physics\nChemistry: Physical, Organic, Inorganic\nBiology: Botany & Zoology (Class 11 & 12 NCERT)", 'Registration: February 2026|Exam Date: May 2026|Results: June 2026', 'https://neet.nta.nic.in', '', 'active'],
                ['JEE Main', 'state_government', 'Joint Entrance Examination for engineering admissions in NITs, IIITs, and CFTIs across India.', "10+2 with Physics, Chemistry, Mathematics.\nNo age limit.\nMaximum 3 consecutive attempts.", "Physics: Mechanics, Electrodynamics, Optics, Modern Physics\nChemistry: Physical, Organic, Inorganic\nMathematics: Algebra, Calculus, Coordinate Geometry", 'Session 1 Exam: January 2026|Session 2 Exam: April 2026|Results: May 2026', 'https://jeemain.nta.nic.in', '', 'active'],
                ['UPSC Civil Services', 'state_government', 'Union Public Service Commission Civil Services Examination for IAS, IPS, IFS, and other All India Services.', "Bachelor's degree.\nAge: 21-32 years.\nMaximum 6 attempts (General).", "Prelims: General Studies + CSAT\nMains: Essay, GS I-IV, Optional Subject\nInterview/Personality Test", 'Notification: February 2026|Prelims: June 2026|Mains: September 2026|Results: April 2027', 'https://upsc.gov.in', '', 'active'],
                ['SSC CGL', 'state_government', 'Staff Selection Commission Combined Graduate Level examination for central government posts.', "Bachelor's degree.\nAge: 18-32 years.\nIndian citizenship required.", "Quantitative Aptitude\nEnglish Language\nGeneral Intelligence & Reasoning\nGeneral Awareness", 'Notification: March 2026|Tier I: June 2026|Tier II: September 2026|Results: December 2026', 'https://ssc.nic.in', '', 'active'],
                ['IBPS PO', 'state_government', 'Institute of Banking Personnel Selection Probationary Officer exam for public sector banks.', "Bachelor's degree.\nAge: 20-30 years.\nIndian citizenship required.", "English Language\nQuantitative Aptitude\nReasoning & Computer Aptitude\nGeneral/Economy/Banking Awareness", 'Notification: August 2026|Prelims: October 2026|Mains: November 2026|Results: March 2027', 'https://ibps.in', '', 'active'],
                ['RRB NTPC', 'state_government', 'Railway Recruitment Board Non-Technical Popular Categories exam for Indian Railways posts.', "12th pass or Graduation (varies by post).\nAge: 18-33 years.\nIndian citizenship required.", "General Awareness\nMathematics\nGeneral Intelligence & Reasoning", 'Notification: January 2026|CBT 1: March 2026|CBT 2: June 2026|Results: October 2026', 'https://rrbapply.gov.in', '', 'active'],
                ['NEET PG', 'entrance', 'National Eligibility cum Entrance Test for Post Graduate medical admissions (MD/MS/Diploma courses).', "MBBS degree from recognized institution.\nCompletion of internship before counselling.", "Pre-clinical: Anatomy, Physiology, Biochemistry\nPara-clinical: Pathology, Pharmacology, Microbiology\nClinical: Medicine, Surgery, OBG, Paediatrics", 'Registration: January 2026|Exam Date: March 2026|Results: April 2026', 'https://nbe.edu.in', '', 'active'],
                ['JEE Advanced', 'entrance', 'Joint Entrance Examination Advanced for admission to the 23 Indian Institutes of Technology (IITs).', "Must qualify JEE Main (top 2,50,000 rank).\nMaximum 2 consecutive attempts.", "Physics: Mechanics, Electrodynamics, Thermodynamics, Modern Physics\nChemistry: Physical, Organic, Inorganic\nMathematics: Algebra, Calculus, Coordinate Geometry, Vectors", 'Registration: May 2026|Exam Date: June 2026|Results: June 2026', 'https://jeeadv.ac.in', '', 'active'],
                ['GATE', 'entrance', 'Graduate Aptitude Test in Engineering for M.Tech/M.E. admissions and PSU recruitment.', "Bachelor's degree in Engineering/Technology.\nFinal year students also eligible.", "Engineering Mathematics & General Aptitude\nCore Subject Paper (CS, EC, EE, ME, CE, etc.)", 'Registration: August 2026|Exam Dates: February 2027|Results: March 2027', 'https://gate2026.iisc.ac.in', '', 'active'],
                ['CUET UG', 'entrance', 'Common University Entrance Test for undergraduate admissions in Central Universities and other institutions.', "Class 12 pass or appearing.\nNo age limit.\nSubject requirements vary.", "Language Test\nDomain-Specific Subjects (up to 6 from 27)\nGeneral Test (GK, Numerical Ability, Reasoning, Current Affairs)", 'Registration: February 2026|Exam Dates: May 2026|Results: June 2026', 'https://cuet.samarth.ac.in', '', 'active'],
            ];
            $insertStmt = $db->prepare("INSERT INTO exams (exam_name, exam_type, description, eligibility, syllabus, important_dates, application_link, video_url, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            foreach ($defaultExams as $exam) {
                $insertStmt->execute($exam);
            }
        }
    }

    // Get exam ID if specified
    $examId = isset($_GET['id']) ? intval($_GET['id']) : 0;

    if ($examId) {
        // Get specific exam from database
        $stmt = $db->prepare("SELECT * FROM exams WHERE id = ? AND status = 'active'");
        $stmt->execute([$examId]);
        $exam = $stmt->fetch();
        if (!$exam) {
            header('Location: exams.php');
            exit;
        }
    } else {
        // Get all active exams from database
        $exams = $db->query("SELECT * FROM exams WHERE status = 'active' ORDER BY exam_type, exam_name")->fetchAll();
    }

    // Get user data
    $user = getUserById($db, $_SESSION['user_id']);

    if (!$user) {
        session_destroy();
        header('Location: ../index.php?error=session_invalid');
        exit;
    }

} catch (PDOException $e) {
    error_log("Exams Page DB Error: " . $e->getMessage());
    header('Location: ../index.php?error=database_connection_refused');
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $examId ? htmlspecialchars($exam['exam_name']) : 'Exams'; ?> - <?php echo APP_NAME; ?></title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Tamil:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        /* Exams page specific styles */
        .exam-hero {
            background: var(--tn-gradient-primary);
            border-radius: var(--tn-border-radius);
            padding: 50px;
            color: white;
            text-align: center;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }
        
        .exam-hero::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -10%;
            width: 400px;
            height: 400px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }
        
        .exam-hero::after {
            content: '';
            position: absolute;
            bottom: -30%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
        }
        
        .exam-hero h2 {
            font-size: 42px;
            margin-bottom: 15px;
            position: relative;
            z-index: 1;
        }
        
        .exam-hero p {
            font-size: 18px;
            opacity: 0.9;
            margin-bottom: 30px;
            position: relative;
            z-index: 1;
        }
        
        .btn-start-exam {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            padding: 20px 60px;
            background: var(--tn-gradient-accent);
            color: white;
            border-radius: 50px;
            text-decoration: none;
            font-size: 20px;
            font-weight: 700;
            box-shadow: 0 10px 30px rgba(243, 156, 18, 0.4);
            transition: all 0.3s ease;
            position: relative;
            z-index: 1;
            border: none;
            cursor: pointer;
        }
        
        .btn-start-exam:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(243, 156, 18, 0.5);
        }
        
        .btn-start-exam i {
            font-size: 24px;
        }
        
        .exam-categories {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .exam-category-card {
            background: white;
            border-radius: var(--tn-border-radius);
            padding: 30px;
            box-shadow: var(--tn-shadow);
            transition: all 0.3s ease;
            border-left: 5px solid var(--tn-primary);
        }
        
        .exam-category-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--tn-shadow-hover);
        }
        
        .exam-category-card.tn-gov {
            border-left-color: #e74c3c;
        }
        
        .exam-category-card.state-gov {
            border-left-color: #3498db;
        }
        
        .exam-category-card.entrance {
            border-left-color: #9b59b6;
        }
        
        .exam-category-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin-bottom: 20px;
        }
        
        .exam-category-card.tn-gov .exam-category-icon {
            background: rgba(231, 76, 60, 0.1);
            color: #e74c3c;
        }
        
        .exam-category-card.state-gov .exam-category-icon {
            background: rgba(52, 152, 219, 0.1);
            color: #3498db;
        }
        
        .exam-category-card.entrance .exam-category-icon {
            background: rgba(155, 89, 182, 0.1);
            color: #9b59b6;
        }
        
        .exam-category-card h3 {
            font-size: 20px;
            margin-bottom: 10px;
            color: var(--tn-dark);
        }
        
        .exam-category-card p {
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 20px;
        }
        
        .exam-count {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #f8f9fa;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 13px;
            color: var(--tn-dark);
        }
        
        /* Exam Detail Page */
        .exam-detail-header {
            background: white;
            border-radius: var(--tn-border-radius);
            padding: 40px;
            margin-bottom: 30px;
            box-shadow: var(--tn-shadow);
        }
        
        .exam-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 20px;
            border-radius: 25px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 20px;
        }
        
        .exam-badge.tn_government {
            background: rgba(231, 76, 60, 0.1);
            color: #e74c3c;
        }
        
        .exam-badge.state_government {
            background: rgba(52, 152, 219, 0.1);
            color: #3498db;
        }
        
        .exam-detail-header h1 {
            font-size: 32px;
            color: var(--tn-dark);
            margin-bottom: 15px;
        }
        
        .exam-detail-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            color: #7f8c8d;
            font-size: 14px;
        }
        
        .exam-detail-meta span {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .exam-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .exam-info-card {
            background: white;
            border-radius: var(--tn-border-radius);
            padding: 30px;
            box-shadow: var(--tn-shadow);
        }
        
        .exam-info-card h3 {
            font-size: 18px;
            color: var(--tn-dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .exam-info-card h3 i {
            color: var(--tn-primary);
        }
        
        .exam-info-card ul {
            list-style: none;
        }
        
        .exam-info-card ul li {
            padding: 12px 0;
            border-bottom: 1px solid #ecf0f1;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }
        
        .exam-info-card ul li:last-child {
            border-bottom: none;
        }
        
        .exam-info-card ul li i {
            color: var(--tn-success);
            margin-top: 3px;
        }
        
        .video-section {
            background: white;
            border-radius: var(--tn-border-radius);
            padding: 30px;
            box-shadow: var(--tn-shadow);
            margin-bottom: 30px;
        }
        
        .video-section h3 {
            font-size: 20px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .video-section h3 i {
            color: #ff0000;
        }
        
        .video-container {
            position: relative;
            padding-bottom: 56.25%;
            height: 0;
            overflow: hidden;
            border-radius: var(--tn-border-radius);
            background: #000;
        }
        
        .video-container iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: none;
        }
        
        .exam-list {
            display: grid;
            gap: 20px;
        }
        
        .exam-list-item {
            background: white;
            border-radius: var(--tn-border-radius);
            padding: 25px;
            box-shadow: var(--tn-shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
        }
        
        .exam-list-item:hover {
            transform: translateX(10px);
            box-shadow: var(--tn-shadow-hover);
        }
        
        .exam-list-info h4 {
            font-size: 18px;
            color: var(--tn-dark);
            margin-bottom: 8px;
        }
        
        .exam-list-info p {
            color: #7f8c8d;
            font-size: 13px;
        }
        
        .exam-list-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-view {
            padding: 12px 25px;
            background: var(--tn-gradient-primary);
            color: white;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-view:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 15px rgba(26, 82, 118, 0.4);
        }
        
        /* Exam Start Modal */
        .exam-start-modal .modal-body {
            text-align: center;
            padding: 40px;
        }
        
        .exam-start-modal h3 {
            font-size: 24px;
            margin-bottom: 20px;
            color: var(--tn-dark);
        }
        
        .exam-instructions {
            text-align: left;
            background: #f8f9fa;
            padding: 25px;
            border-radius: var(--tn-border-radius);
            margin: 25px 0;
        }
        
        .exam-instructions h4 {
            margin-bottom: 15px;
            color: var(--tn-dark);
        }
        
        .exam-instructions ul {
            list-style: none;
            padding-left: 0;
        }
        
        .exam-instructions ul li {
            padding: 10px 0;
            padding-left: 30px;
            position: relative;
        }
        
        .exam-instructions ul li::before {
            content: '\f058';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            left: 0;
            color: var(--tn-success);
        }
        
        .exam-timer-preview {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin: 25px 0;
        }
        
        .timer-box {
            background: var(--tn-gradient-primary);
            color: white;
            padding: 20px 30px;
            border-radius: var(--tn-border-radius);
            text-align: center;
        }
        
        .timer-box .value {
            font-size: 36px;
            font-weight: 700;
        }
        
        .timer-box .label {
            font-size: 12px;
            opacity: 0.9;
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
                <a href="exams.php" class="nav-item <?php echo !$examId ? 'active' : ''; ?>">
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
            <!-- Top Header -->
            <div class="top-header">
                <div class="header-title">
                    <h2><i class="fas fa-file-alt"></i> <?php echo $examId ? 'Exam Details' : 'Government Exams'; ?></h2>
                    <p><?php echo $examId ? 'Prepare and start your examination' : 'Browse all available examinations'; ?></p>
                </div>
                <div class="header-actions">
                    <button class="notification-btn" onclick="toggleNotifications()">
                        <i class="fas fa-bell"></i>
                    </button>
                    <div class="user-info" style="background: transparent; padding: 0;">
                        <div class="user-avatar" style="width: 40px; height: 40px; font-size: 16px;">
                            <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if ($examId): ?>
            <!-- Exam Detail View -->
            <div class="exam-detail-header reveal">
                <span class="exam-badge <?php echo $exam['exam_type']; ?>">
                    <i class="fas fa-certificate"></i> <?php echo strtoupper(str_replace('_', ' ', $exam['exam_type'])); ?>
                </span>
                <h1><?php echo htmlspecialchars($exam['exam_name']); ?></h1>
                <div class="exam-detail-meta">
                    <span><i class="fas fa-calendar"></i> Updated: <?php echo date('M d, Y'); ?></span>
                    <span><i class="fas fa-users"></i> <?php echo rand(1000, 50000); ?>+ Aspirants</span>
                    <span><i class="fas fa-star"></i> 4.8 Rating</span>
                </div>
            </div>
            

            
            <!-- Exam Info Grid -->
            <div class="exam-info-grid reveal">
                <div class="exam-info-card">
                    <h3><i class="fas fa-info-circle"></i> About Exam</h3>
                    <p style="line-height: 1.8; color: #555;"><?php echo nl2br(htmlspecialchars($exam['description'])); ?></p>
                </div>
                
                <div class="exam-info-card">
                    <h3><i class="fas fa-user-check"></i> Eligibility</h3>
                    <p style="line-height: 1.8; color: #555;"><?php echo nl2br(htmlspecialchars($exam['eligibility'])); ?></p>
                </div>
                
                <div class="exam-info-card">
                    <h3><i class="fas fa-book"></i> Syllabus</h3>
                    <p style="line-height: 1.8; color: #555;"><?php echo nl2br(htmlspecialchars($exam['syllabus'])); ?></p>
                </div>
                
                <div class="exam-info-card">
                    <h3><i class="fas fa-calendar-alt"></i> Important Dates</h3>
                    <ul>
                        <?php 
                        $dates = explode('|', $exam['important_dates']);
                        foreach ($dates as $date): 
                        ?>
                        <li><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars(trim($date)); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            
            
            <?php else: ?>
            <!-- Exam Categories -->
            <div class="exam-categories reveal">
                <div class="exam-category-card tn-gov">
                    <div class="exam-category-icon">
                        <i class="fas fa-landmark"></i>
                    </div>
                    <h3>Tamil Nadu Government Exams</h3>
                    <p>TNPSC, TRB, TET, TNUSRB and other state-level competitive examinations.</p>
                    <span class="exam-count">
                        <i class="fas fa-file-alt"></i> 
                        <?php echo count(array_filter($exams, fn($e) => $e['exam_type'] === 'tn_government')); ?> Exams
                    </span>
                </div>
                
                <div class="exam-category-card state-gov">
                    <div class="exam-category-icon">
                        <i class="fas fa-flag"></i>
                    </div>
                    <h3>All India Exams</h3>
                    <p>UPSC, SSC, Banking, Railway, Defense and other national-level examinations.</p>
                    <span class="exam-count">
                        <i class="fas fa-file-alt"></i> 
                        <?php echo count(array_filter($exams, fn($e) => $e['exam_type'] === 'state_government')); ?> Exams
                    </span>
                </div>
                
                <div class="exam-category-card entrance">
                    <div class="exam-category-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h3>Entrance Exams</h3>
                    <p>NEET, JEE, and other professional course entrance examinations.</p>
                    <span class="exam-count">
                        <i class="fas fa-file-alt"></i> 
                        <?php echo count(array_filter($exams, fn($e) => $e['exam_type'] === 'entrance')); ?> Exams
                    </span>
                </div>
            </div>
            
            <!-- All Exams List -->
            <div class="content-card reveal">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-list"></i> Available Exams
                    </h3>
                    <div class="search-box" style="margin: 0;">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Search exams..." id="examSearch" style="width: 250px;">
                    </div>
                </div>
                <div class="card-body">
                    <div class="exam-list" id="examList">
                        <?php foreach ($exams as $exam): ?>
                        <div class="exam-list-item" data-searchable="<?php echo htmlspecialchars($exam['exam_name']); ?>">
                            <div class="exam-list-info">
                                <h4><?php echo htmlspecialchars($exam['exam_name']); ?></h4>
                                <p>
                                    <span class="status-badge <?php echo $exam['exam_type']; ?>" style="margin-right: 10px;">
                                        <?php echo strtoupper(str_replace('_', ' ', $exam['exam_type'])); ?>
                                    </span>
                                    <?php echo substr(htmlspecialchars($exam['description']), 0, 100); ?>...
                                </p>
                            </div>
                            <div class="exam-list-actions">
                                <a href="exams.php?id=<?php echo $exam['id']; ?>" class="btn-view">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
    
    <?php include '../includes/chatbox.php'; ?>
    <script src="../assets/js/main.js"></script>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }
        
        function startExam() {
            document.getElementById('startExamModal').classList.add('active');
        }
        
        function closeExamModal() {
            document.getElementById('startExamModal').classList.remove('active');
        }
        
        function confirmStartExam() {
            if (!document.getElementById('agreeTerms').checked) {
                showToast('Please agree to the exam rules', 'warning');
                return;
            }
            <?php if ($examId): ?>
            window.location.href = 'exam-start.php?id=<?php echo $examId; ?>';
            <?php else: ?>
            showToast('Please select an exam first', 'warning');
            <?php endif; ?>
        }
        
        document.getElementById('examSearch')?.addEventListener('input', function() {
            const term = this.value.toLowerCase();
            document.querySelectorAll('.exam-list-item').forEach(item => {
                const text = item.dataset.searchable.toLowerCase();
                item.style.display = text.includes(term) ? '' : 'none';
            });
        });
    </script>
</body>
</html>
