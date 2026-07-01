<?php
require_once 'config.php';
requireLogin();
$user = getCurrentUser();
$pdo = getDBConnection();

// Send message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, subject, message) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user['id'], $_POST['receiver_id'], $_POST['subject'], $_POST['message']]);
    $success = "Message sent!";
}

// Get conversations
$received = $pdo->prepare("SELECT m.*, u.name as sender_name FROM messages m JOIN users u ON m.sender_id = u.id WHERE m.receiver_id = ? ORDER BY m.created_at DESC");
$received->execute([$user['id']]);
$received = $received->fetchAll();

$sent = $pdo->prepare("SELECT m.*, u.name as receiver_name FROM messages m JOIN users u ON m.receiver_id = u.id WHERE m.sender_id = ? ORDER BY m.created_at DESC");
$sent->execute([$user['id']]);
$sent = $sent->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Student Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f5f7fa; margin: 0; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 1rem 2rem; }
        .header-content { max-width: 1400px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        .nav-links { display: flex; gap: 1rem; flex-wrap: wrap; }
        .nav-links a { color: white; text-decoration: none; padding: 0.5rem 1rem; border-radius: 0.5rem; }
        .container { max-width: 1000px; margin: 2rem auto; padding: 0 2rem; }
        .message-card { background: white; border-radius: 1rem; padding: 1.5rem; margin-bottom: 1rem; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; }
        .modal-content { background: white; padding: 2rem; border-radius: 1rem; max-width: 500px; width: 90%; }
        .btn { padding: 0.5rem 1rem; border: none; border-radius: 0.5rem; cursor: pointer; background: #667eea; color: white; }
        .tabs { display: flex; gap: 1rem; margin-bottom: 2rem; border-bottom: 2px solid #ddd; }
        .tab { padding: 0.5rem 1rem; cursor: pointer; background: none; border: none; font-size: 1rem; }
        .tab.active { border-bottom: 2px solid #667eea; color: #667eea; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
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
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <h2><i class="fas fa-envelope"></i> Messages</h2>
            <button class="btn" onclick="openModal()"><i class="fas fa-plus"></i> New Message</button>
        </div>
        
        <div class="tabs">
            <button class="tab active" onclick="showTab('received')">Received (<?php echo count($received); ?>)</button>
            <button class="tab" onclick="showTab('sent')">Sent (<?php echo count($sent); ?>)</button>
        </div>
        
        <div id="received" class="tab-content active">
            <?php foreach ($received as $msg): ?>
                <div class="message-card">
                    <div style="display: flex; justify-content: space-between;">
                        <strong><i class="fas fa-user"></i> From: <?php echo htmlspecialchars($msg['sender_name']); ?></strong>
                        <small><?php echo date('F j, Y g:i A', strtotime($msg['created_at'])); ?></small>
                    </div>
                    <strong>Subject: <?php echo htmlspecialchars($msg['subject']); ?></strong>
                    <p><?php echo nl2br(htmlspecialchars($msg['message'])); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div id="sent" class="tab-content">
            <?php foreach ($sent as $msg): ?>
                <div class="message-card">
                    <div style="display: flex; justify-content: space-between;">
                        <strong><i class="fas fa-user"></i> To: <?php echo htmlspecialchars($msg['receiver_name']); ?></strong>
                        <small><?php echo date('F j, Y g:i A', strtotime($msg['created_at'])); ?></small>
                    </div>
                    <strong>Subject: <?php echo htmlspecialchars($msg['subject']); ?></strong>
                    <p><?php echo nl2br(htmlspecialchars($msg['message'])); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- New Message Modal -->
    <div id="messageModal" class="modal">
        <div class="modal-content">
            <h3>Send New Message</h3>
            <?php if (isset($success)) echo "<div class='alert alert-success'>$success</div>"; ?>
            <form method="POST">
                <div class="form-group">
                    <label>To (Student ID or Name)</label>
                    <select name="receiver_id" class="form-control" required>
                        <option value="">Select recipient</option>
                        <?php
                        $students = $pdo->query("SELECT id, name, student_id FROM users WHERE id != {$user['id']}")->fetchAll();
                        foreach ($students as $student):
                        ?>
                            <option value="<?php echo $student['id']; ?>"><?php echo htmlspecialchars($student['name'] . ' (' . $student['student_id'] . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Subject</label>
                    <input type="text" name="subject" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Message</label>
                    <textarea name="message" rows="5" class="form-control" required></textarea>
                </div>
                <button type="submit" name="send_message" class="btn">Send Message</button>
                <button type="button" class="btn" onclick="closeModal()" style="background: #6c757d;">Cancel</button>
            </form>
        </div>
    </div>
    
    <script>
        function openModal() { document.getElementById('messageModal').style.display = 'flex'; }
        function closeModal() { document.getElementById('messageModal').style.display = 'none'; }
        function showTab(tab) {
            document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            document.getElementById(tab).classList.add('active');
            event.target.classList.add('active');
        }
    </script>
</body>
</html>