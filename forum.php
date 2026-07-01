<?php
require_once 'config.php';
requireLogin();
$user = getCurrentUser();
$pdo = getDBConnection();

// Handle new topic
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['new_topic'])) {
        $stmt = $pdo->prepare("INSERT INTO forum_topics (category_id, title, content, user_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_POST['category_id'], $_POST['title'], $_POST['content'], $user['id']]);
        header('Location: forum.php');
        exit();
    }
    
    if (isset($_POST['reply'])) {
        $stmt = $pdo->prepare("INSERT INTO forum_replies (topic_id, content, user_id) VALUES (?, ?, ?)");
        $stmt->execute([$_POST['topic_id'], $_POST['content'], $user['id']]);
        $pdo->prepare("UPDATE forum_topics SET replies = replies + 1, last_activity = NOW() WHERE id = ?")->execute([$_POST['topic_id']]);
        header("Location: forum.php?topic={$_POST['topic_id']}");
        exit();
    }
}

$categories = $pdo->query("SELECT * FROM forum_categories")->fetchAll();

// Show single topic if specified
$topic_id = isset($_GET['topic']) ? (int)$_GET['topic'] : 0;
if ($topic_id) {
    $topic = $pdo->prepare("SELECT t.*, u.name FROM forum_topics t JOIN users u ON t.user_id = u.id WHERE t.id = ?");
    $topic->execute([$topic_id]);
    $topic = $topic->fetch();
    
    $replies = $pdo->prepare("SELECT r.*, u.name, u.profile_pic FROM forum_replies r JOIN users u ON r.user_id = u.id WHERE r.topic_id = ? ORDER BY r.created_at ASC");
    $replies->execute([$topic_id]);
    $replies = $replies->fetchAll();
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Forum Topic - Student Portal</title>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
        <style>
            body { font-family: 'Inter', sans-serif; background: #f5f7fa; margin: 0; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 1rem 2rem; }
            .header-content { max-width: 1400px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
            .nav-links { display: flex; gap: 1rem; flex-wrap: wrap; }
            .nav-links a { color: white; text-decoration: none; padding: 0.5rem 1rem; border-radius: 0.5rem; }
            .container { max-width: 1000px; margin: 2rem auto; padding: 0 2rem; }
            .post-card { background: white; border-radius: 1rem; padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
            .reply-card { background: #f8f9fa; border-left: 3px solid #667eea; margin-bottom: 1rem; padding: 1rem; border-radius: 0.5rem; }
            .btn { padding: 0.5rem 1rem; border: none; border-radius: 0.5rem; cursor: pointer; background: #667eea; color: white; }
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
            <a href="forum.php" style="color: #667eea; text-decoration: none;">← Back to Forum</a>
            <div class="post-card">
                <h2><?php echo htmlspecialchars($topic['title']); ?></h2>
                <p><small>Posted by <?php echo htmlspecialchars($topic['name']); ?> on <?php echo date('F j, Y', strtotime($topic['created_at'])); ?></small></p>
                <p><?php echo nl2br(htmlspecialchars($topic['content'])); ?></p>
            </div>
            
            <h3>Replies (<?php echo count($replies); ?>)</h3>
            <?php foreach ($replies as $reply): ?>
                <div class="reply-card">
                    <p><strong><?php echo htmlspecialchars($reply['name']); ?></strong> <small><?php echo date('F j, Y g:i A', strtotime($reply['created_at'])); ?></small></p>
                    <p><?php echo nl2br(htmlspecialchars($reply['content'])); ?></p>
                </div>
            <?php endforeach; ?>
            
            <div class="post-card">
                <h3>Your Reply</h3>
                <form method="POST">
                    <input type="hidden" name="topic_id" value="<?php echo $topic_id; ?>">
                    <textarea name="content" rows="5" style="width: 100%; padding: 0.5rem; margin-bottom: 1rem;" required></textarea>
                    <button type="submit" name="reply" class="btn">Post Reply</button>
                </form>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Discussion Forum - Student Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f5f7fa; margin: 0; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 1rem 2rem; }
        .header-content { max-width: 1400px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        .nav-links { display: flex; gap: 1rem; flex-wrap: wrap; }
        .nav-links a { color: white; text-decoration: none; padding: 0.5rem 1rem; border-radius: 0.5rem; }
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 2rem; }
        .category-card { background: white; border-radius: 1rem; padding: 1.5rem; margin-bottom: 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .topic-item { padding: 1rem; border-bottom: 1px solid #ddd; cursor: pointer; transition: background 0.3s; }
        .topic-item:hover { background: #f8f9fa; }
        .btn { padding: 0.5rem 1rem; border: none; border-radius: 0.5rem; cursor: pointer; background: #667eea; color: white; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; }
        .modal-content { background: white; padding: 2rem; border-radius: 1rem; max-width: 600px; width: 90%; }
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
            <h2><i class="fas fa-comments"></i> Discussion Forum</h2>
            <button class="btn" onclick="openModal()"><i class="fas fa-plus"></i> New Topic</button>
        </div>
        
        <?php foreach ($categories as $category): ?>
            <?php
            $topics = $pdo->prepare("SELECT t.*, u.name FROM forum_topics t JOIN users u ON t.user_id = u.id WHERE t.category_id = ? ORDER BY t.last_activity DESC LIMIT 10");
            $topics->execute([$category['id']]);
            $topics = $topics->fetchAll();
            ?>
            <div class="category-card">
                <h3><i class="fas fa-folder"></i> <?php echo htmlspecialchars($category['name']); ?></h3>
                <p><?php echo htmlspecialchars($category['description']); ?></p>
                
                <?php foreach ($topics as $topic): ?>
                    <div class="topic-item" onclick="window.location.href='forum.php?topic=<?php echo $topic['id']; ?>'">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <strong><?php echo htmlspecialchars($topic['title']); ?></strong><br>
                                <small>by <?php echo htmlspecialchars($topic['name']); ?> • <?php echo $topic['replies']; ?> replies</small>
                            </div>
                            <small><?php echo date('M j', strtotime($topic['last_activity'])); ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- New Topic Modal -->
    <div id="topicModal" class="modal">
        <div class="modal-content">
            <h3>Create New Topic</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id" class="form-control" required>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Content</label>
                    <textarea name="content" rows="5" class="form-control" required></textarea>
                </div>
                <button type="submit" name="new_topic" class="btn">Post Topic</button>
                <button type="button" class="btn" onclick="closeModal()" style="background: #6c757d;">Cancel</button>
            </form>
        </div>
    </div>
    
    <script>
        function openModal() { document.getElementById('topicModal').style.display = 'flex'; }
        function closeModal() { document.getElementById('topicModal').style.display = 'none'; }
    </script>
</body>
</html>