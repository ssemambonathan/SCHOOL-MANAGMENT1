<?php
require_once 'config.php';
requireLogin();
$user = getCurrentUser();
$pdo = getDBConnection();

// Handle assignment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_assignment'])) {
    $assignment_id = $_POST['assignment_id'];
    $submission_text = $_POST['submission_text'];
    
    $file_path = '';
    if (isset($_FILES['assignment_file']) && $_FILES['assignment_file']['error'] === 0) {
        $filename = 'submission_' . $user['id'] . '_' . time() . '_' . $_FILES['assignment_file']['name'];
        $upload_path = 'uploads/assignments/' . $filename;
        if (move_uploaded_file($_FILES['assignment_file']['tmp_name'], $upload_path)) {
            $file_path = $filename;
        }
    }
    
    $stmt = $pdo->prepare("INSERT INTO assignment_submissions (assignment_id, student_id, file_path, submission_text) VALUES (?, ?, ?, ?)");
    $stmt->execute([$assignment_id, $user['id'], $file_path, $submission_text]);
    $success = "Assignment submitted successfully!";
}

// Get assignments
$assignments = $pdo->query("SELECT * FROM assignments WHERE due_date > NOW() ORDER BY due_date ASC")->fetchAll();
$submissions = $pdo->prepare("SELECT assignment_id FROM assignment_submissions WHERE student_id = ?");
$submissions->execute([$user['id']]);
$submitted = $submissions->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assignments - Student Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Same header/nav styles as profile.php */
        body { font-family: 'Inter', sans-serif; background: #f5f7fa; margin: 0; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 1rem 2rem; }
        .header-content { max-width: 1400px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        .nav-links { display: flex; gap: 1rem; flex-wrap: wrap; }
        .nav-links a { color: white; text-decoration: none; padding: 0.5rem 1rem; border-radius: 0.5rem; }
        .nav-links a:hover { background: rgba(255,255,255,0.2); }
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 2rem; }
        .assignment-card { background: white; border-radius: 1rem; padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .btn { padding: 0.5rem 1rem; border: none; border-radius: 0.5rem; cursor: pointer; background: #667eea; color: white; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; }
        .modal-content { background: white; padding: 2rem; border-radius: 1rem; max-width: 500px; width: 90%; }
        @media (max-width: 768px) { .header-content { flex-direction: column; gap: 1rem; } }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h2><i class="fas fa-graduation-cap"></i> Student Portal</h2>
            <div class="nav-links">
                <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
                <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
                <a href="assignments.php"><i class="fas fa-tasks"></i> Assignments</a>
                <a href="forum.php"><i class="fas fa-comments"></i> Forum</a>
                <a href="calendar.php"><i class="fas fa-calendar"></i> Calendar</a>
                <a href="messages.php"><i class="fas fa-envelope"></i> Messages</a>
                <a href="payments.php"><i class="fas fa-credit-card"></i> Payments</a>
                <a href="library.php"><i class="fas fa-book"></i> Library</a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <h2><i class="fas fa-tasks"></i> My Assignments</h2>
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php foreach ($assignments as $assignment): ?>
            <div class="assignment-card">
                <h3><?php echo htmlspecialchars($assignment['title']); ?></h3>
                <p><strong>Course:</strong> <?php echo htmlspecialchars($assignment['course_code']); ?></p>
                <p><strong>Due Date:</strong> <?php echo date('F j, Y g:i A', strtotime($assignment['due_date'])); ?></p>
                <p><strong>Points:</strong> <?php echo $assignment['total_points']; ?></p>
                <p><?php echo nl2br(htmlspecialchars($assignment['description'])); ?></p>
                
                <?php if (in_array($assignment['id'], $submitted)): ?>
                    <button class="btn" disabled style="background: #28a745;">✓ Already Submitted</button>
                <?php else: ?>
                    <button class="btn" onclick="openModal(<?php echo $assignment['id']; ?>)">Submit Assignment</button>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Submission Modal -->
    <div id="submissionModal" class="modal">
        <div class="modal-content">
            <h3>Submit Assignment</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="assignment_id" id="assignment_id">
                <div class="form-group">
                    <label>Your Answer</label>
                    <textarea name="submission_text" rows="5" class="form-control"></textarea>
                </div>
                <div class="form-group">
                    <label>Attach File (Optional)</label>
                    <input type="file" name="assignment_file">
                </div>
                <button type="submit" name="submit_assignment" class="btn">Submit</button>
                <button type="button" class="btn" onclick="closeModal()" style="background: #6c757d;">Cancel</button>
            </form>
        </div>
    </div>
    
    <script>
        function openModal(assignmentId) {
            document.getElementById('assignment_id').value = assignmentId;
            document.getElementById('submissionModal').style.display = 'flex';
        }
        function closeModal() {
            document.getElementById('submissionModal').style.display = 'none';
        }
    </script>
</body>
</html>