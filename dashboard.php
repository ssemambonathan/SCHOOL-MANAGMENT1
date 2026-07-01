<?php
require_once 'config.php';
requireLogin();
$user = getCurrentUser();
$pdo = getDBConnection();

// Get real-time statistics
$stats = [];

// Count unread messages
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM messages WHERE receiver_id = ? AND is_read = 0");
$stmt->execute([$user['id']]);
$stats['unread_messages'] = $stmt->fetch()['count'];

// Count pending assignments
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM assignments WHERE due_date > NOW()");
$stmt->execute();
$stats['pending_assignments'] = $stmt->fetch()['count'];

// Count submitted assignments
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM assignment_submissions WHERE student_id = ?");
$stmt->execute([$user['id']]);
$stats['submitted_assignments'] = $stmt->fetch()['count'];

// Count borrowed books
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM book_borrowings WHERE student_id = ? AND status = 'borrowed'");
$stmt->execute([$user['id']]);
$stats['borrowed_books'] = $stmt->fetch()['count'];

// Get upcoming events
$stmt = $pdo->prepare("SELECT * FROM calendar_events WHERE start_date >= NOW() ORDER BY start_date ASC LIMIT 5");
$stmt->execute();
$upcoming_events = $stmt->fetchAll();

// Get recent forum topics
$stmt = $pdo->prepare("SELECT t.*, u.name, c.name as category_name FROM forum_topics t JOIN users u ON t.user_id = u.id JOIN forum_categories c ON t.category_id = c.id ORDER BY t.created_at DESC LIMIT 5");
$stmt->execute();
$recent_topics = $stmt->fetchAll();

// Get recent messages
$stmt = $pdo->prepare("SELECT m.*, u.name as sender_name FROM messages m JOIN users u ON m.sender_id = u.id WHERE m.receiver_id = ? ORDER BY m.created_at DESC LIMIT 5");
$stmt->execute([$user['id']]);
$recent_messages = $stmt->fetchAll();

// Get payment summary
$stmt = $pdo->prepare("SELECT SUM(amount) as total_paid FROM payments WHERE student_id = ? AND status = 'completed'");
$stmt->execute([$user['id']]);
$total_paid = $stmt->fetch()['total_paid'] ?? 0;
$tuition_fee = 5000;
$balance = $tuition_fee - $total_paid;

// Get course progress (sample data - can be customized)
$courses_progress = [
    ['name' => 'Computer Science', 'code' => 'CS101', 'progress' => 75, 'grade' => 'A-'],
    ['name' => 'Mathematics', 'code' => 'MATH201', 'progress' => 60, 'grade' => 'B+'],
    ['name' => 'Physics', 'code' => 'PHY101', 'progress' => 45, 'grade' => 'C+'],
    ['name' => 'English', 'code' => 'ENG105', 'progress' => 90, 'grade' => 'A'],
];

// Get recent library activity
$stmt = $pdo->prepare("SELECT b.*, lb.title FROM book_borrowings b JOIN library_books lb ON b.book_id = lb.id WHERE b.student_id = ? ORDER BY b.borrow_date DESC LIMIT 3");
$stmt->execute([$user['id']]);
$recent_books = $stmt->fetchAll();

// Calculate overall GPA
$grades_points = ['A' => 4.0, 'A-' => 3.7, 'B+' => 3.3, 'B' => 3.0, 'B-' => 2.7, 'C+' => 2.3, 'C' => 2.0];
$total_points = 0;
foreach ($courses_progress as $course) {
    $total_points += $grades_points[$course['grade']] ?? 0;
}
$gpa = count($courses_progress) > 0 ? round($total_points / count($courses_progress), 2) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - <?php echo htmlspecialchars($user['name']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f0f2f5;
            overflow-x: hidden;
        }

        /* Modern Header */
        .modern-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .logo-area h2 {
            font-size: 1.5rem;
            font-weight: 700;
        }

        .logo-area i {
            margin-right: 10px;
        }

        .user-area {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .notification-icon {
            position: relative;
            cursor: pointer;
        }

        .notification-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #ff4757;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 0.7rem;
            font-weight: bold;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            cursor: pointer;
            padding: 0.5rem 1rem;
            background: rgba(255,255,255,0.1);
            border-radius: 2rem;
            transition: all 0.3s;
        }

        .user-profile:hover {
            background: rgba(255,255,255,0.2);
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid white;
        }

        /* Navigation Sidebar */
        .dashboard-container {
            display: flex;
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
            gap: 2rem;
        }

        .sidebar {
            width: 280px;
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            position: sticky;
            top: 90px;
            height: fit-content;
        }

        .sidebar-menu {
            list-style: none;
        }

        .sidebar-menu li {
            margin-bottom: 0.5rem;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.8rem 1rem;
            color: #4a5568;
            text-decoration: none;
            border-radius: 0.5rem;
            transition: all 0.3s;
        }

        .sidebar-menu a:hover {
            background: #f7fafc;
            color: #667eea;
            transform: translateX(5px);
        }

        .sidebar-menu a.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .sidebar-menu i {
            width: 24px;
        }

        /* Main Content */
        .main-content {
            flex: 1;
        }

        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 1rem;
            padding: 2rem;
            color: white;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .welcome-banner::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
        }

        .welcome-banner h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .welcome-banner p {
            opacity: 0.9;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s;
            cursor: pointer;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .stat-info h3 {
            font-size: 0.85rem;
            color: #718096;
            margin-bottom: 0.5rem;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #2d3748;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }

        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .card {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }

        .card:hover {
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e2e8f0;
        }

        .card-header h3 {
            font-size: 1.1rem;
            color: #2d3748;
        }

        .card-header i {
            color: #667eea;
            font-size: 1.2rem;
        }

        /* Course Progress */
        .course-item {
            margin-bottom: 1rem;
        }

        .course-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            font-size: 0.85rem;
        }

        .progress-bar {
            height: 8px;
            background: #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #667eea, #764ba2);
            border-radius: 4px;
            transition: width 0.3s;
        }

        /* Event Items */
        .event-item {
            padding: 0.8rem;
            margin-bottom: 0.8rem;
            background: #f7fafc;
            border-radius: 0.5rem;
            border-left: 3px solid;
            transition: all 0.3s;
        }

        .event-item:hover {
            transform: translateX(5px);
        }

        .event-exam { border-left-color: #dc3545; }
        .event-deadline { border-left-color: #ffc107; }
        .event-holiday { border-left-color: #28a745; }
        .event-event { border-left-color: #667eea; }

        .event-title {
            font-weight: 600;
            margin-bottom: 0.3rem;
        }

        .event-date {
            font-size: 0.75rem;
            color: #718096;
        }

        /* Message Items */
        .message-item {
            padding: 0.8rem;
            margin-bottom: 0.8rem;
            background: #f7fafc;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: all 0.3s;
        }

        .message-item:hover {
            background: #edf2f7;
            transform: translateX(5px);
        }

        .message-sender {
            font-weight: 600;
            margin-bottom: 0.3rem;
        }

        .message-subject {
            font-size: 0.85rem;
            color: #4a5568;
        }

        .message-time {
            font-size: 0.7rem;
            color: #a0aec0;
            margin-top: 0.3rem;
        }

        /* Topic Items */
        .topic-item {
            padding: 0.8rem;
            margin-bottom: 0.8rem;
            background: #f7fafc;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: all 0.3s;
        }

        .topic-item:hover {
            background: #edf2f7;
            transform: translateX(5px);
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .dashboard-container {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
                position: static;
            }
            .sidebar-menu {
                display: flex;
                flex-wrap: wrap;
                gap: 0.5rem;
            }
            .sidebar-menu li {
                margin-bottom: 0;
            }
        }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 0 1rem;
            }
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .stat-card, .card, .welcome-banner {
            animation: fadeInUp 0.6s ease-out;
        }
    </style>
</head>
<body>
    <div class="modern-header">
        <div class="header-container">
            <div class="logo-area">
                <h2><i class="fas fa-graduation-cap"></i> Student Portal</h2>
            </div>
            <div class="user-area">
                <div class="notification-icon" onclick="window.location.href='messages.php'">
                    <i class="fas fa-bell" style="font-size: 1.2rem;"></i>
                    <?php if ($stats['unread_messages'] > 0): ?>
                        <span class="notification-badge"><?php echo $stats['unread_messages']; ?></span>
                    <?php endif; ?>
                </div>
                <div class="user-profile" onclick="window.location.href='profile.php'">
                    <img src="uploads/profiles/<?php echo $user['profile_pic']; ?>" alt="Avatar" class="user-avatar" onerror="this.src='https://via.placeholder.com/40'">
                    <div>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($user['name']); ?></div>
                        <div style="font-size: 0.75rem; opacity: 0.8;"><?php echo htmlspecialchars($user['student_id']); ?></div>
                    </div>
                    <i class="fas fa-chevron-down"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="dashboard-container">
        <aside class="sidebar">
            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="profile.php"><i class="fas fa-user"></i> My Profile</a></li>
                <li><a href="assignments.php"><i class="fas fa-tasks"></i> Assignments</a></li>
                <li><a href="forum.php"><i class="fas fa-comments"></i> Discussion Forum</a></li>
                <li><a href="calendar.php"><i class="fas fa-calendar-alt"></i> Calendar</a></li>
                <li><a href="messages.php"><i class="fas fa-envelope"></i> Messages 
                    <?php if ($stats['unread_messages'] > 0): ?>
                        <span style="background: #ff4757; padding: 2px 6px; border-radius: 10px; font-size: 0.7rem; margin-left: 5px;"><?php echo $stats['unread_messages']; ?></span>
                    <?php endif; ?>
                </a></li>
                <li><a href="payments.php"><i class="fas fa-credit-card"></i> Payments</a></li>
                <li><a href="library.php"><i class="fas fa-book"></i> Library</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <!-- Welcome Banner -->
            <div class="welcome-banner">
                <h1>Welcome back, <?php echo htmlspecialchars($user['name']); ?>! 👋</h1>
                <p>Here's what's happening with your academic journey today.</p>
                <div style="margin-top: 1rem;">
                    <span style="background: rgba(255,255,255,0.2); padding: 0.3rem 0.8rem; border-radius: 1rem; font-size: 0.85rem;">
                        <i class="fas fa-calendar"></i> <?php echo date('l, F j, Y'); ?>
                    </span>
                    <span style="background: rgba(255,255,255,0.2); padding: 0.3rem 0.8rem; border-radius: 1rem; font-size: 0.85rem; margin-left: 0.5rem;">
                        <i class="fas fa-clock"></i> Semester: Fall 2024
                    </span>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card" onclick="window.location.href='assignments.php'">
                    <div class="stat-info">
                        <h3>Pending Assignments</h3>
                        <div class="stat-number"><?php echo $stats['pending_assignments']; ?></div>
                        <small style="color: #718096;"><?php echo $stats['submitted_assignments']; ?> submitted</small>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-tasks"></i>
                    </div>
                </div>
                <div class="stat-card" onclick="window.location.href='messages.php'">
                    <div class="stat-info">
                        <h3>Unread Messages</h3>
                        <div class="stat-number"><?php echo $stats['unread_messages']; ?></div>
                        <small style="color: #718096;">Check your inbox</small>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                </div>
                <div class="stat-card" onclick="window.location.href='library.php'">
                    <div class="stat-info">
                        <h3>Books Borrowed</h3>
                        <div class="stat-number"><?php echo $stats['borrowed_books']; ?></div>
                        <small style="color: #718096;">Return by due date</small>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-book"></i>
                    </div>
                </div>
                <div class="stat-card" onclick="window.location.href='payments.php'">
                    <div class="stat-info">
                        <h3>Current Balance</h3>
                        <div class="stat-number">$<?php echo number_format(max(0, $balance), 2); ?></div>
                        <small style="color: #718096;">of $<?php echo number_format($tuition_fee, 2); ?></small>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                </div>
            </div>

            <!-- Main Dashboard Grid -->
            <div class="dashboard-grid">
                <!-- Course Progress -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-line"></i> Course Progress</h3>
                        <i class="fas fa-chevron-right" style="cursor: pointer;" onclick="window.location.href='profile.php'"></i>
                    </div>
                    <div>
                        <?php foreach ($courses_progress as $course): ?>
                            <div class="course-item">
                                <div class="course-info">
                                    <span><strong><?php echo htmlspecialchars($course['code']); ?></strong> - <?php echo htmlspecialchars($course['name']); ?></span>
                                    <span style="color: #667eea;">Grade: <?php echo $course['grade']; ?></span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $course['progress']; ?>%"></div>
                                </div>
                                <div class="course-info" style="margin-top: 0.3rem;">
                                    <small>Progress: <?php echo $course['progress']; ?>%</small>
                                    <small>GPA: <?php echo number_format($gpa, 2); ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Upcoming Events -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-calendar-alt"></i> Upcoming Events</h3>
                        <i class="fas fa-chevron-right" style="cursor: pointer;" onclick="window.location.href='calendar.php'"></i>
                    </div>
                    <div>
                        <?php if (count($upcoming_events) > 0): ?>
                            <?php foreach ($upcoming_events as $event): ?>
                                <?php
                                $eventClass = '';
                                switch($event['event_type']) {
                                    case 'exam': $eventClass = 'event-exam'; $icon = 'fa-file-excel'; break;
                                    case 'deadline': $eventClass = 'event-deadline'; $icon = 'fa-clock'; break;
                                    case 'holiday': $eventClass = 'event-holiday'; $icon = 'fa-umbrella-beach'; break;
                                    default: $eventClass = 'event-event'; $icon = 'fa-calendar-day';
                                }
                                ?>
                                <div class="event-item <?php echo $eventClass; ?>">
                                    <div class="event-title">
                                        <i class="fas <?php echo $icon; ?>"></i> <?php echo htmlspecialchars($event['title']); ?>
                                    </div>
                                    <div class="event-date">
                                        <i class="far fa-calendar"></i> <?php echo date('F j, Y g:i A', strtotime($event['start_date'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="text-align: center; color: #718096;">No upcoming events</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Messages -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-envelope"></i> Recent Messages</h3>
                        <i class="fas fa-chevron-right" style="cursor: pointer;" onclick="window.location.href='messages.php'"></i>
                    </div>
                    <div>
                        <?php if (count($recent_messages) > 0): ?>
                            <?php foreach ($recent_messages as $message): ?>
                                <div class="message-item" onclick="window.location.href='messages.php'">
                                    <div class="message-sender">
                                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($message['sender_name']); ?>
                                        <?php if (!$message['is_read']): ?>
                                            <span style="background: #667eea; color: white; padding: 2px 6px; border-radius: 10px; font-size: 0.7rem; margin-left: 5px;">New</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="message-subject"><?php echo htmlspecialchars($message['subject']); ?></div>
                                    <div class="message-time">
                                        <i class="far fa-clock"></i> <?php echo date('M j, g:i A', strtotime($message['created_at'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="text-align: center; color: #718096;">No messages yet</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Forum Topics -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-comments"></i> Recent Discussions</h3>
                        <i class="fas fa-chevron-right" style="cursor: pointer;" onclick="window.location.href='forum.php'"></i>
                    </div>
                    <div>
                        <?php if (count($recent_topics) > 0): ?>
                            <?php foreach ($recent_topics as $topic): ?>
                                <div class="topic-item" onclick="window.location.href='forum.php?topic=<?php echo $topic['id']; ?>'">
                                    <div style="font-weight: 600; margin-bottom: 0.3rem;">
                                        <?php echo htmlspecialchars($topic['title']); ?>
                                    </div>
                                    <div style="font-size: 0.75rem; color: #718096;">
                                        <i class="fas fa-folder"></i> <?php echo htmlspecialchars($topic['category_name']); ?> • 
                                        by <?php echo htmlspecialchars($topic['name']); ?> • 
                                        <?php echo $topic['replies']; ?> replies
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="text-align: center; color: #718096;">No recent discussions</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recently Borrowed Books -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-book-reader"></i> Recently Borrowed</h3>
                        <i class="fas fa-chevron-right" style="cursor: pointer;" onclick="window.location.href='library.php'"></i>
                    </div>
                    <div>
                        <?php if (count($recent_books) > 0): ?>
                            <?php foreach ($recent_books as $book): ?>
                                <div class="course-item">
                                    <div class="course-info">
                                        <span><strong><?php echo htmlspecialchars($book['title']); ?></strong></span>
                                        <span style="color: #667eea;">
                                            <?php
                                            $due = new DateTime($book['due_date']);
                                            $today = new DateTime();
                                            if ($due < $today) {
                                                echo '<span style="color: #dc3545;">Overdue!</span>';
                                            } else {
                                                echo $due->diff($today)->days . ' days left';
                                            }
                                            ?>
                                        </span>
                                    </div>
                                    <div style="font-size: 0.75rem; color: #718096;">
                                        Borrowed: <?php echo date('M j, Y', strtotime($book['borrow_date'])); ?> • 
                                        Due: <?php echo date('M j, Y', strtotime($book['due_date'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="text-align: center; color: #718096;">No books borrowed</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                        <i class="fas fa-chevron-right"></i>
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem;">
                        <button onclick="window.location.href='assignments.php'" style="padding: 0.8rem; background: linear-gradient(135deg, #667eea, #764ba2); color: white; border: none; border-radius: 0.5rem; cursor: pointer;">
                            <i class="fas fa-upload"></i> Submit Assignment
                        </button>
                        <button onclick="window.location.href='messages.php'" style="padding: 0.8rem; background: #48bb78; color: white; border: none; border-radius: 0.5rem; cursor: pointer;">
                            <i class="fas fa-paper-plane"></i> Send Message
                        </button>
                        <button onclick="window.location.href='forum.php'" style="padding: 0.8rem; background: #4299e1; color: white; border: none; border-radius: 0.5rem; cursor: pointer;">
                            <i class="fas fa-plus-circle"></i> New Topic
                        </button>
                        <button onclick="window.location.href='payments.php'" style="padding: 0.8rem; background: #ed8936; color: white; border: none; border-radius: 0.5rem; cursor: pointer;">
                            <i class="fas fa-credit-card"></i> Make Payment
                        </button>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Add smooth scrolling
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });

        // Auto-refresh notifications every 30 seconds (optional)
        setInterval(function() {
            location.reload();
        }, 300000); // Refresh every 5 minutes
    </script>
</body>
</html>