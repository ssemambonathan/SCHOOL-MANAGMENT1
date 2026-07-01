<?php
require_once 'config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'login':
        handleLogin();
        break;
    case 'register_student':
        handleStudentRegistration();
        break;
    case 'register_staff':
        handleStaffRegistration();
        break;
    case 'get_dashboard_stats':
        getDashboardStats();
        break;
    case 'get_announcements':
        getAnnouncements();
        break;
    case 'post_announcement':
        postAnnouncement();
        break;
    case 'get_courses':
        getCourses();
        break;
    case 'create_course':
        createCourse();
        break;
    case 'enroll_course':
        enrollCourse();
        break;
    case 'get_assignments':
        getAssignments();
        break;
    case 'post_assignment':
        postAssignment();
        break;
    case 'submit_assignment':
        submitAssignment();
        break;
    case 'grade_submission':
        gradeSubmission();
        break;
    case 'get_payments':
        getPayments();
        break;
    case 'process_payment':
        processPayment();
        break;
    case 'update_payment_status':
        updatePaymentStatus();
        break;
    case 'get_reports':
        getReports();
        break;
    case 'issue_report':
        issueReport();
        break;
    case 'get_forum_topics':
        getForumTopics();
        break;
    case 'create_forum_topic':
        createForumTopic();
        break;
    case 'post_forum_reply':
        postForumReply();
        break;
    default:
        jsonResponse(false, 'Invalid action: ' . $action);
}

function handleLogin() {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'student';
    
    $pdo = getDBConnection();
    if (!$pdo) jsonResponse(false, 'Database connection error');
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = ? AND is_active = 1");
    $stmt->execute([$email, $role]);
    $user = $stmt->fetch();
    
    if (!$user) {
        jsonResponse(false, 'Invalid credentials');
    }
    
    if (!password_verify($password, $user['password'])) {
        jsonResponse(false, 'Incorrect password');
    }
    
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    
    $redirect = match($user['role']) {
        'student' => 'student_dashboard.php',
        'teacher' => 'teacher_dashboard.php',
        'admin' => 'admin_dashboard.php',
        'bursar' => 'bursar_dashboard.php',
        default => 'dashboard.php'
    };
    
    jsonResponse(true, 'Login successful!', ['redirect' => $redirect]);
}

function handleStudentRegistration() {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = $_POST['phone'] ?? '';
    $course = $_POST['course'] ?? '';
    $password = $_POST['password'] ?? '';
    
    $pdo = getDBConnection();
    $student_id = 'STU' . date('Y') . rand(1000, 9999);
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, student_id, phone, course) VALUES (?, ?, ?, 'student', ?, ?, ?)");
    
    if ($stmt->execute([$name, $email, $hashedPassword, $student_id, $phone, $course])) {
        jsonResponse(true, 'Registration successful! Please login.');
    } else {
        jsonResponse(false, 'Registration failed');
    }
}

function handleStaffRegistration() {
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        jsonResponse(false, 'Unauthorized');
    }
    
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'teacher';
    $department = $_POST['department'] ?? '';
    
    $pdo = getDBConnection();
    $staff_id = ($role === 'teacher') ? 'TCH' . rand(1000, 9999) : 'BSR' . rand(1000, 9999);
    $temp_password = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 8);
    $hashedPassword = password_hash($temp_password, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, staff_id, department, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
    
    if ($stmt->execute([$name, $email, $hashedPassword, $role, $staff_id, $department, $_SESSION['user_id']])) {
        jsonResponse(true, 'Staff registered!', ['password' => $temp_password]);
    } else {
        jsonResponse(false, 'Registration failed');
    }
}

function getDashboardStats() {
    if (!isLoggedIn()) jsonResponse(false, 'Not logged in');
    
    $pdo = getDBConnection();
    $user_id = $_SESSION['user_id'];
    $role = $_SESSION['user_role'];
    
    $stats = [];
    
    if ($role === 'student') {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM enrollments WHERE student_id = ?");
        $stmt->execute([$user_id]);
        $stats['courses'] = $stmt->fetch()['count'];
        
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM messages WHERE receiver_id = ? AND is_read = 0");
        $stmt->execute([$user_id]);
        $stats['unread_messages'] = $stmt->fetch()['count'];
    } elseif ($role === 'teacher') {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM courses WHERE teacher_id = ?");
        $stmt->execute([$user_id]);
        $stats['courses'] = $stmt->fetch()['count'];
        
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'");
        $stats['students'] = $stmt->fetch()['count'];
    } elseif ($role === 'bursar') {
        $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE status = 'completed'");
        $stats['total_collected'] = $stmt->fetch()['total'];
    }
    
    jsonResponse(true, 'Stats retrieved', $stats);
}

function getAnnouncements() {
    $pdo = getDBConnection();
    $stmt = $pdo->query("SELECT a.*, u.name as posted_by_name FROM announcements a JOIN users u ON a.posted_by = u.id ORDER BY a.created_at DESC LIMIT 10");
    jsonResponse(true, 'Announcements retrieved', $stmt->fetchAll());
}

function postAnnouncement() {
    requireRole('teacher');
    
    $title = $_POST['title'] ?? '';
    $content = $_POST['content'] ?? '';
    $target = $_POST['target'] ?? 'all';
    
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("INSERT INTO announcements (title, content, target_role, posted_by) VALUES (?, ?, ?, ?)");
    
    if ($stmt->execute([$title, $content, $target, $_SESSION['user_id']])) {
        jsonResponse(true, 'Announcement posted!');
    } else {
        jsonResponse(false, 'Failed to post');
    }
}

function getCourses() {
    $pdo = getDBConnection();
    
    if ($_SESSION['user_role'] === 'student') {
        $stmt = $pdo->prepare("SELECT c.*, u.name as teacher_name FROM courses c LEFT JOIN users u ON c.teacher_id = u.id WHERE c.id IN (SELECT course_id FROM enrollments WHERE student_id = ?)");
        $stmt->execute([$_SESSION['user_id']]);
    } else {
        $stmt = $pdo->query("SELECT c.*, u.name as teacher_name FROM courses c LEFT JOIN users u ON c.teacher_id = u.id");
    }
    
    jsonResponse(true, 'Courses retrieved', $stmt->fetchAll());
}

function createCourse() {
    requireRole('teacher');
    
    $course_code = $_POST['course_code'] ?? '';
    $course_name = $_POST['course_name'] ?? '';
    $credits = $_POST['credits'] ?? 3;
    
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("INSERT INTO courses (course_code, course_name, credits, teacher_id) VALUES (?, ?, ?, ?)");
    
    if ($stmt->execute([$course_code, $course_name, $credits, $_SESSION['user_id']])) {
        jsonResponse(true, 'Course created!');
    } else {
        jsonResponse(false, 'Failed to create course');
    }
}

function enrollCourse() {
    requireRole('student');
    
    $course_id = $_POST['course_id'] ?? 0;
    $pdo = getDBConnection();
    
    $stmt = $pdo->prepare("INSERT INTO enrollments (student_id, course_id) VALUES (?, ?)");
    if ($stmt->execute([$_SESSION['user_id'], $course_id])) {
        jsonResponse(true, 'Enrolled successfully!');
    } else {
        jsonResponse(false, 'Already enrolled or invalid course');
    }
}

function getAssignments() {
    $pdo = getDBConnection();
    
    if ($_SESSION['user_role'] === 'student') {
        $stmt = $pdo->prepare("SELECT a.*, c.course_name FROM assignments a JOIN courses c ON a.course_id = c.id JOIN enrollments e ON c.id = e.course_id WHERE e.student_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    } else {
        $stmt = $pdo->prepare("SELECT a.*, c.course_name FROM assignments a JOIN courses c ON a.course_id = c.id WHERE c.teacher_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    }
    
    jsonResponse(true, 'Assignments retrieved', $stmt->fetchAll());
}

function postAssignment() {
    requireRole('teacher');
    
    $course_id = $_POST['course_id'] ?? 0;
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $due_date = $_POST['due_date'] ?? '';
    $total_points = $_POST['total_points'] ?? 100;
    
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("INSERT INTO assignments (course_id, title, description, due_date, total_points, created_by) VALUES (?, ?, ?, ?, ?, ?)");
    
    if ($stmt->execute([$course_id, $title, $description, $due_date, $total_points, $_SESSION['user_id']])) {
        jsonResponse(true, 'Assignment posted!');
    } else {
        jsonResponse(false, 'Failed to post');
    }
}

function submitAssignment() {
    requireRole('student');
    
    $assignment_id = $_POST['assignment_id'] ?? 0;
    $submission_text = $_POST['submission_text'] ?? '';
    
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("INSERT INTO assignment_submissions (assignment_id, student_id, submission_text) VALUES (?, ?, ?)");
    
    if ($stmt->execute([$assignment_id, $_SESSION['user_id'], $submission_text])) {
        jsonResponse(true, 'Assignment submitted!');
    } else {
        jsonResponse(false, 'Failed to submit');
    }
}

function gradeSubmission() {
    requireRole('teacher');
    
    $submission_id = $_POST['submission_id'] ?? 0;
    $grade = $_POST['grade'] ?? 0;
    $feedback = $_POST['feedback'] ?? '';
    
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("UPDATE assignment_submissions SET grade = ?, feedback = ?, graded_by = ?, graded_at = NOW(), status = 'graded' WHERE id = ?");
    
    if ($stmt->execute([$grade, $feedback, $_SESSION['user_id'], $submission_id])) {
        jsonResponse(true, 'Grade submitted!');
    } else {
        jsonResponse(false, 'Failed to grade');
    }
}

function getPayments() {
    requireRole('bursar');
    $pdo = getDBConnection();
    $stmt = $pdo->query("SELECT p.*, u.name as student_name FROM payments p JOIN users u ON p.student_id = u.id ORDER BY p.payment_date DESC");
    jsonResponse(true, 'Payments retrieved', $stmt->fetchAll());
}

function processPayment() {
    requireRole('bursar');
    
    $student_id = $_POST['student_id'] ?? 0;
    $amount = $_POST['amount'] ?? 0;
    $payment_type = $_POST['payment_type'] ?? 'tuition';
    $transaction_id = 'TXN' . time() . rand(1000, 9999);
    
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("INSERT INTO payments (student_id, amount, payment_type, transaction_id, status, processed_by) VALUES (?, ?, ?, ?, 'completed', ?)");
    
    if ($stmt->execute([$student_id, $amount, $payment_type, $transaction_id, $_SESSION['user_id']])) {
        jsonResponse(true, 'Payment processed!', ['transaction_id' => $transaction_id]);
    } else {
        jsonResponse(false, 'Payment failed');
    }
}

function updatePaymentStatus() {
    requireRole('bursar');
    
    $payment_id = $_POST['payment_id'] ?? 0;
    $status = $_POST['status'] ?? '';
    
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("UPDATE payments SET status = ? WHERE id = ?");
    
    if ($stmt->execute([$status, $payment_id])) {
        jsonResponse(true, 'Status updated');
    } else {
        jsonResponse(false, 'Update failed');
    }
}

function getReports() {
    requireRole('student');
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM reports WHERE student_id = ? ORDER BY generated_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
    jsonResponse(true, 'Reports retrieved', $stmt->fetchAll());
}

function issueReport() {
    requireRole('teacher');
    
    $student_id = $_POST['student_id'] ?? 0;
    $title = $_POST['title'] ?? '';
    $content = $_POST['content'] ?? '';
    
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("INSERT INTO reports (student_id, title, content, generated_by) VALUES (?, ?, ?, ?)");
    
    if ($stmt->execute([$student_id, $title, $content, $_SESSION['user_id']])) {
        jsonResponse(true, 'Report issued!');
    } else {
        jsonResponse(false, 'Failed to issue report');
    }
}

function getForumTopics() {
    $pdo = getDBConnection();
    $stmt = $pdo->query("SELECT t.*, u.name, c.name as category_name FROM forum_topics t JOIN users u ON t.user_id = u.id JOIN forum_categories c ON t.category_id = c.id ORDER BY t.created_at DESC LIMIT 20");
    jsonResponse(true, 'Topics retrieved', $stmt->fetchAll());
}

function createForumTopic() {
    requireLogin();
    
    $category_id = $_POST['category_id'] ?? 1;
    $title = $_POST['title'] ?? '';
    $content = $_POST['content'] ?? '';
    
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("INSERT INTO forum_topics (category_id, title, content, user_id) VALUES (?, ?, ?, ?)");
    
    if ($stmt->execute([$category_id, $title, $content, $_SESSION['user_id']])) {
        jsonResponse(true, 'Topic created!');
    } else {
        jsonResponse(false, 'Failed to create topic');
    }
}

function postForumReply() {
    requireLogin();
    
    $topic_id = $_POST['topic_id'] ?? 0;
    $content = $_POST['content'] ?? '';
    
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("INSERT INTO forum_replies (topic_id, content, user_id) VALUES (?, ?, ?)");
    
    if ($stmt->execute([$topic_id, $content, $_SESSION['user_id']])) {
        $pdo->prepare("UPDATE forum_topics SET replies = replies + 1, last_activity = NOW() WHERE id = ?")->execute([$topic_id]);
        jsonResponse(true, 'Reply posted!');
    } else {
        jsonResponse(false, 'Failed to post reply');
    }
}

function jsonResponse($success, $message, $data = null) {
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data]);
    exit();
}

function requireRole($role) {
    if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== $role && $_SESSION['user_role'] !== 'admin')) {
        jsonResponse(false, 'Unauthorized');
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}
?>