<?php
require_once 'config.php';
requireLogin();
$user = getCurrentUser();
$pdo = getDBConnection();

// Search books
$search = isset($_GET['search']) ? $_GET['search'] : '';
$books_query = "SELECT * FROM library_books WHERE title LIKE ? OR author LIKE ? OR isbn LIKE ?";
$books_stmt = $pdo->prepare($books_query);
$search_param = "%$search%";
$books_stmt->execute([$search_param, $search_param, $search_param]);
$books = $books_stmt->fetchAll();

// Borrow book
if (isset($_GET['borrow'])) {
    $book_id = $_GET['borrow'];
    $book = $pdo->prepare("SELECT * FROM library_books WHERE id = ?");
    $book->execute([$book_id]);
    $book = $book->fetch();
    
    if ($book['copies_available'] > 0) {
        $due_date = date('Y-m-d', strtotime('+14 days'));
        $borrow_stmt = $pdo->prepare("INSERT INTO book_borrowings (book_id, student_id, due_date) VALUES (?, ?, ?)");
        $borrow_stmt->execute([$book_id, $user['id'], $due_date]);
        
        $update_stmt = $pdo->prepare("UPDATE library_books SET copies_available = copies_available - 1 WHERE id = ?");
        $update_stmt->execute([$book_id]);
        $success = "Book borrowed successfully! Due date: " . date('F j, Y', strtotime($due_date));
    } else {
        $error = "No copies available!";
    }
}

// Get borrowed books
$borrowed = $pdo->prepare("SELECT b.*, lb.title, lb.author, lb.isbn FROM book_borrowings b JOIN library_books lb ON b.book_id = lb.id WHERE b.student_id = ? AND b.status = 'borrowed' ORDER BY b.due_date ASC");
$borrowed->execute([$user['id']]);
$borrowed = $borrowed->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library - Student Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f5f7fa; margin: 0; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 1rem 2rem; }
        .header-content { max-width: 1400px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        .nav-links { display: flex; gap: 1rem; flex-wrap: wrap; }
        .nav-links a { color: white; text-decoration: none; padding: 0.5rem 1rem; border-radius: 0.5rem; }
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 2rem; }
        .search-bar { display: flex; gap: 1rem; margin-bottom: 2rem; }
        .search-bar input { flex: 1; padding: 0.75rem; border: 1px solid #ddd; border-radius: 0.5rem; }
        .book-card, .borrowed-card { background: white; border-radius: 1rem; padding: 1.5rem; margin-bottom: 1rem; box-shadow: 0 2px 10px rgba(0,0,0,0.1); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        .btn { padding: 0.5rem 1rem; border: none; border-radius: 0.5rem; cursor: pointer; background: #667eea; color: white; text-decoration: none; display: inline-block; }
        .btn-danger { background: #dc3545; }
        .btn-success { background: #28a745; }
        .badge { padding: 0.25rem 0.5rem; border-radius: 0.25rem; font-size: 0.75rem; }
        .badge-warning { background: #ffc107; color: #000; }
        .badge-danger { background: #dc3545; color: white; }
        @media (max-width: 768px) { .header-content { flex-direction: column; } .book-card { flex-direction: column; text-align: center; gap: 1rem; } }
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
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <h2><i class="fas fa-book"></i> Library Catalog</h2>
        
        <div class="search-bar">
            <form method="GET" style="display: flex; gap: 1rem; width: 100%;">
                <input type="text" name="search" placeholder="Search by title, author, or ISBN..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn"><i class="fas fa-search"></i> Search</button>
            </form>
        </div>
        
        <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
            <div class="stat-card" style="background: white; padding: 1rem; border-radius: 0.5rem; text-align: center;">
                <h4>Books Available</h4>
                <div style="font-size: 1.5rem;"><?php echo array_sum(array_column($books, 'copies_available')); ?></div>
            </div>
            <div class="stat-card" style="background: white; padding: 1rem; border-radius: 0.5rem; text-align: center;">
                <h4>Currently Borrowed</h4>
                <div style="font-size: 1.5rem;"><?php echo count($borrowed); ?></div>
            </div>
        </div>
        
        <h3><i class="fas fa-search"></i> Search Results</h3>
        <?php foreach ($books as $book): ?>
            <div class="book-card">
                <div>
                    <strong><?php echo htmlspecialchars($book['title']); ?></strong><br>
                    by <?php echo htmlspecialchars($book['author']); ?><br>
                    <small>ISBN: <?php echo htmlspecialchars($book['isbn']); ?> | Publisher: <?php echo htmlspecialchars($book['publisher']); ?> (<?php echo $book['year']; ?>)</small><br>
                    <small>Location: <?php echo htmlspecialchars($book['location']); ?> | Available: <?php echo $book['copies_available']; ?>/<?php echo $book['total_copies']; ?></small>
                </div>
                <?php if ($book['copies_available'] > 0): ?>
                    <a href="?borrow=<?php echo $book['id']; ?>&search=<?php echo urlencode($search); ?>" class="btn btn-success" onclick="return confirm('Borrow this book?')">Borrow</a>
                <?php else: ?>
                    <button class="btn" disabled style="background: #6c757d;">Not Available</button>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        
        <?php if (count($borrowed) > 0): ?>
            <h3><i class="fas fa-book-reader"></i> My Borrowed Books</h3>
            <?php foreach ($borrowed as $book): ?>
                <div class="borrowed-card">
                    <div>
                        <strong><?php echo htmlspecialchars($book['title']); ?></strong><br>
                        by <?php echo htmlspecialchars($book['author']); ?><br>
                        <small>Borrowed: <?php echo date('M j, Y', strtotime($book['borrow_date'])); ?></small><br>
                        <small>Due: <?php echo date('M j, Y', strtotime($book['due_date'])); ?></small>
                    </div>
                    <?php
                    $today = new DateTime();
                    $due = new DateTime($book['due_date']);
                    $days_left = $today->diff($due)->days;
                    if ($due < $today) {
                        echo '<span class="badge badge-danger">Overdue!</span>';
                    } elseif ($days_left <= 3) {
                        echo '<span class="badge badge-warning">Due soon!</span>';
                    } else {
                        echo '<span class="badge" style="background: #28a745; color: white;">On Time</span>';
                    }
                    ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</body>
</html>