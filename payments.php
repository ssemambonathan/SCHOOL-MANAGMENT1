<?php
require_once 'config.php';
requireLogin();
$user = getCurrentUser();
$pdo = getDBConnection();

// Process payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['make_payment'])) {
    $transaction_id = 'TXN' . time() . rand(1000, 9999);
    $stmt = $pdo->prepare("INSERT INTO payments (student_id, amount, payment_type, semester, transaction_id, payment_method, status) VALUES (?, ?, ?, ?, ?, ?, 'completed')");
    $stmt->execute([$user['id'], $_POST['amount'], $_POST['payment_type'], $_POST['semester'], $transaction_id, $_POST['payment_method']]);
    $success = "Payment of $" . $_POST['amount'] . " processed successfully! Transaction ID: $transaction_id";
}

// Get payment history
$payments = $pdo->prepare("SELECT * FROM payments WHERE student_id = ? ORDER BY payment_date DESC");
$payments->execute([$user['id']]);
$payments = $payments->fetchAll();

// Calculate total paid
$total_paid = array_sum(array_column($payments, 'amount'));
$tuition_fee = 5000; // Sample tuition fee per semester
$balance = $tuition_fee - $total_paid;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments - Student Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f5f7fa; margin: 0; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 1rem 2rem; }
        .header-content { max-width: 1400px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        .nav-links { display: flex; gap: 1rem; flex-wrap: wrap; }
        .nav-links a { color: white; text-decoration: none; padding: 0.5rem 1rem; border-radius: 0.5rem; }
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 2rem; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
        .stat-card { background: white; border-radius: 1rem; padding: 1.5rem; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .payment-card { background: white; border-radius: 1rem; padding: 1.5rem; margin-bottom: 1rem; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .btn { padding: 0.5rem 1rem; border: none; border-radius: 0.5rem; cursor: pointer; background: #667eea; color: white; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; }
        .modal-content { background: white; padding: 2rem; border-radius: 1rem; max-width: 500px; width: 90%; }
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
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-dollar-sign" style="font-size: 2rem; color: #28a745;"></i>
                <h3>Total Paid</h3>
                <div style="font-size: 2rem; font-weight: bold;">$<?php echo number_format($total_paid, 2); ?></div>
            </div>
            <div class="stat-card">
                <i class="fas fa-receipt" style="font-size: 2rem; color: #ffc107;"></i>
                <h3>Tuition Fee</h3>
                <div style="font-size: 2rem; font-weight: bold;">$<?php echo number_format($tuition_fee, 2); ?></div>
            </div>
            <div class="stat-card">
                <i class="fas fa-balance-scale" style="font-size: 2rem; color: #dc3545;"></i>
                <h3>Balance</h3>
                <div style="font-size: 2rem; font-weight: bold;">$<?php echo number_format(max(0, $balance), 2); ?></div>
            </div>
        </div>
        
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <h2><i class="fas fa-credit-card"></i> Payment History</h2>
            <button class="btn" onclick="openModal()"><i class="fas fa-plus"></i> Make Payment</button>
        </div>
        
        <?php foreach ($payments as $payment): ?>
            <div class="payment-card">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <strong><i class="fas fa-receipt"></i> <?php echo ucfirst($payment['payment_type']); ?> Fee</strong><br>
                        <small>Semester: <?php echo htmlspecialchars($payment['semester']); ?></small><br>
                        <small>Transaction: <?php echo htmlspecialchars($payment['transaction_id']); ?></small>
                    </div>
                    <div style="text-align: right;">
                        <div style="font-size: 1.5rem; font-weight: bold; color: #28a745;">$<?php echo number_format($payment['amount'], 2); ?></div>
                        <small><?php echo date('F j, Y', strtotime($payment['payment_date'])); ?></small><br>
                        <span class="badge" style="background: #28a745; color: white; padding: 0.25rem 0.5rem; border-radius: 0.25rem;"><?php echo $payment['status']; ?></span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Payment Modal -->
    <div id="paymentModal" class="modal">
        <div class="modal-content">
            <h3>Make a Payment</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Amount ($)</label>
                    <input type="number" name="amount" step="0.01" required class="form-control">
                </div>
                <div class="form-group">
                    <label>Payment Type</label>
                    <select name="payment_type" class="form-control" required>
                        <option value="tuition">Tuition Fee</option>
                        <option value="library">Library Fee</option>
                        <option value="activity">Activity Fee</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Semester</label>
                    <input type="text" name="semester" placeholder="Fall 2024" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Payment Method</label>
                    <select name="payment_method" class="form-control" required>
                        <option value="credit_card">Credit Card</option>
                        <option value="debit_card">Debit Card</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="cash">Cash</option>
                    </select>
                </div>
                <button type="submit" name="make_payment" class="btn">Process Payment</button>
                <button type="button" class="btn" onclick="closeModal()" style="background: #6c757d;">Cancel</button>
            </form>
        </div>
    </div>
    
    <script>
        function openModal() { document.getElementById('paymentModal').style.display = 'flex'; }
        function closeModal() { document.getElementById('paymentModal').style.display = 'none'; }
    </script>
</body>
</html>