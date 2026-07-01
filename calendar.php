<?php
require_once 'config.php';
requireLogin();
$pdo = getDBConnection();
$events = $pdo->query("SELECT * FROM calendar_events WHERE start_date >= NOW() ORDER BY start_date ASC LIMIT 20")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendar - Student Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f5f7fa; margin: 0; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 1rem 2rem; }
        .header-content { max-width: 1400px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        .nav-links { display: flex; gap: 1rem; flex-wrap: wrap; }
        .nav-links a { color: white; text-decoration: none; padding: 0.5rem 1rem; border-radius: 0.5rem; }
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 2rem; }
        .calendar-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem; }
        .event-card { background: white; border-radius: 1rem; padding: 1.5rem; margin-bottom: 1rem; box-shadow: 0 2px 10px rgba(0,0,0,0.1); border-left: 4px solid; }
        .event-exam { border-left-color: #dc3545; }
        .event-deadline { border-left-color: #ffc107; }
        .event-holiday { border-left-color: #28a745; }
        .event-event { border-left-color: #667eea; }
        @media (max-width: 768px) { .header-content { flex-direction: column; } }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h2><i class="fas fa-graduation-cap"></i> Student Portal</h2>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="profile.php">Profile</a>
                <a href="assignments.php">Assignments</a>
                <a href="forum.php">Forum</a>
                <a href="calendar.php">Calendar</a>
                <a href="messages.php">Messages</a>
                <a href="payments.php">Payments</a>
                <a href="library.php">Library</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <h2><i class="fas fa-calendar-alt"></i> Academic Calendar</h2>
        <div class="calendar-grid">
            <?php foreach ($events as $event): ?>
                <?php
                $eventClass = '';
                switch($event['event_type']) {
                    case 'exam': $eventClass = 'event-exam'; $icon = 'fa-file-excel'; break;
                    case 'deadline': $eventClass = 'event-deadline'; $icon = 'fa-clock'; break;
                    case 'holiday': $eventClass = 'event-holiday'; $icon = 'fa-umbrella-beach'; break;
                    default: $eventClass = 'event-event'; $icon = 'fa-calendar-day';
                }
                ?>
                <div class="event-card <?php echo $eventClass; ?>">
                    <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1rem;">
                        <i class="fas <?php echo $icon; ?>" style="font-size: 1.5rem;"></i>
                        <h3 style="margin: 0;"><?php echo htmlspecialchars($event['title']); ?></h3>
                    </div>
                    <p><strong>Date:</strong> <?php echo date('F j, Y g:i A', strtotime($event['start_date'])); ?></p>
                    <?php if ($event['end_date']): ?>
                        <p><strong>Until:</strong> <?php echo date('F j, Y', strtotime($event['end_date'])); ?></p>
                    <?php endif; ?>
                    <?php if ($event['location']): ?>
                        <p><strong>Location:</strong> <?php echo htmlspecialchars($event['location']); ?></p>
                    <?php endif; ?>
                    <p><?php echo nl2br(htmlspecialchars($event['description'])); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>