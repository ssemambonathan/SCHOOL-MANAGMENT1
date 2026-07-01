<?php
require_once 'config.php';
requireRole('bursar');
$pdo = getDBConnection();
$user = getCurrentUser();

// Get all students for dropdown
$students = $pdo->query("SELECT id, name, email, student_id FROM users WHERE role = 'student' ORDER BY name")->fetchAll();

// Get dashboard statistics
$stats = [
    'total_payments' => $pdo->query("SELECT COUNT(*) FROM payments")->fetchColumn(),
    'total_collected' => $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'completed'")->fetchColumn(),
    'pending_payments' => $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'")->fetchColumn(),
    'total_students' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn(),
    'pending_amount' => $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'pending'")->fetchColumn(),
    'refunded_amount' => $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'refunded'")->fetchColumn()
];

// Get recent payments
$recent_payments = $pdo->query("
    SELECT p.*, u.name as student_name, u.student_id 
    FROM payments p 
    JOIN users u ON p.student_id = u.id 
    ORDER BY p.payment_date DESC 
    LIMIT 10
")->fetchAll();

// Get payment summary by type
$payment_by_type = $pdo->query("
    SELECT payment_type, COUNT(*) as count, SUM(amount) as total 
    FROM payments 
    WHERE status = 'completed' 
    GROUP BY payment_type
")->fetchAll();

// Get monthly collections for current year
$monthly_collections = $pdo->query("
    SELECT 
        MONTHNAME(payment_date) as month,
        MONTH(payment_date) as month_num,
        SUM(amount) as total,
        COUNT(*) as count
    FROM payments 
    WHERE status = 'completed' 
        AND YEAR(payment_date) = YEAR(CURDATE())
    GROUP BY MONTH(payment_date), MONTHNAME(payment_date)
    ORDER BY month_num
")->fetchAll();

// Get students with outstanding balances (simplified)
$outstanding_students = $pdo->query("
    SELECT 
        u.id,
        u.name,
        u.student_id,
        u.email,
        u.course,
        COALESCE(SUM(p.amount), 0) as total_paid,
        " . TUITION_FEE_PER_SEMESTER . " as expected_amount,
        (" . TUITION_FEE_PER_SEMESTER . " - COALESCE(SUM(p.amount), 0)) as balance
    FROM users u
    LEFT JOIN payments p ON u.id = p.student_id AND p.status = 'completed'
    WHERE u.role = 'student'
    GROUP BY u.id
    HAVING balance > 0
    ORDER BY balance DESC
    LIMIT 10
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bursar Dashboard - Student Portal</title>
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
        }

        /* Header Styles */
        .header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 1rem 2rem;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .logo h2 {
            font-size: 1.5rem;
            font-weight: 700;
        }

        .logo i {
            margin-right: 10px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .nav-links {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            transition: background 0.3s;
        }

        .nav-links a:hover, .nav-links a.active {
            background: rgba(255,255,255,0.2);
        }

        /* Container */
        .container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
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
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .stat-info h3 {
            font-size: 0.85rem;
            color: #64748b;
            margin-bottom: 0.5rem;
        }

        .stat-number {
            font-size: 1.8rem;
            font-weight: 700;
            color: #1e293b;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #1e3c72, #2a5298);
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
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .card {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: box-shadow 0.3s;
        }

        .card:hover {
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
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
            color: #1e293b;
        }

        .card-header i {
            color: #2a5298;
            font-size: 1.2rem;
        }

        /* Table Styles */
        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        th {
            background: #f8fafc;
            font-weight: 600;
            color: #475569;
        }

        tr:hover {
            background: #f8fafc;
        }

        /* Status Badges */
        .status-completed {
            background: #10b981;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-pending {
            background: #f59e0b;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-failed {
            background: #ef4444;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-refunded {
            background: #8b5cf6;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-size: 0.75rem;
            font-weight: 600;
        }

        /* Buttons */
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 0.5rem;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-primary {
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(30,60,114,0.3);
        }

        .btn-success {
            background: #10b981;
            color: white;
        }

        .btn-danger {
            background: #ef4444;
            color: white;
        }

        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.8rem;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            justify-content: center;
            align-items: center;
            z-index: 2000;
        }

        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 1rem;
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e2e8f0;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #1e293b;
        }

        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 0.5rem;
            font-family: inherit;
            font-size: 0.9rem;
        }

        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #2a5298;
            box-shadow: 0 0 0 3px rgba(42,82,152,0.1);
        }

        /* Chart Container */
        .chart-container {
            height: 250px;
            margin-top: 1rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                text-align: center;
            }
            .container {
                padding: 0 1rem;
            }
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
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

        .stat-card, .card {
            animation: fadeInUp 0.5s ease-out;
        }

        /* Print Styles */
        @media print {
            .header, .btn, .nav-links, .modal {
                display: none;
            }
            .container {
                margin: 0;
                padding: 0;
            }
            .card {
                break-inside: avoid;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo">
                <h2><i class="fas fa-coins"></i> Bursar Portal</h2>
            </div>
            <div class="nav-links">
                <a href="bursar_dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="#" onclick="showModal('paymentModal')"><i class="fas fa-plus-circle"></i> Record Payment</a>
                <a href="#" onclick="showSection('transactions')"><i class="fas fa-history"></i> Transactions</a>
                <a href="#" onclick="showSection('reports')"><i class="fas fa-chart-line"></i> Reports</a>
                <a href="#" onclick="window.print()"><i class="fas fa-print"></i> Print</a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user-tie fa-2x"></i>
                </div>
                <div>
                    <div style="font-weight: 600;"><?php echo htmlspecialchars($user['name']); ?></div>
                    <div style="font-size: 0.75rem; opacity: 0.8;"><?php echo htmlspecialchars($user['staff_id']); ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card" onclick="showSection('transactions')">
                <div class="stat-info">
                    <h3>Total Revenue</h3>
                    <div class="stat-number"><?php echo formatCurrency($stats['total_collected']); ?></div>
                    <small>From <?php echo $stats['total_payments']; ?> transactions</small>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-dollar-sign"></i>
                </div>
            </div>
            <div class="stat-card" onclick="showSection('pending')">
                <div class="stat-info">
                    <h3>Pending Payments</h3>
                    <div class="stat-number"><?php echo $stats['pending_payments']; ?></div>
                    <small>Amount: <?php echo formatCurrency($stats['pending_amount']); ?></small>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
            <div class="stat-card" onclick="showSection('students')">
                <div class="stat-info">
                    <h3>Total Students</h3>
                    <div class="stat-number"><?php echo $stats['total_students']; ?></div>
                    <small>Active enrollments</small>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
            </div>
            <div class="stat-card" onclick="showSection('reports')">
                <div class="stat-info">
                    <h3>Refunded Amount</h3>
                    <div class="stat-number"><?php echo formatCurrency($stats['refunded_amount']); ?></div>
                    <small>Total refunds processed</small>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-undo-alt"></i>
                </div>
            </div>
        </div>

        <!-- Dashboard Grid -->
        <div class="dashboard-grid" id="mainDashboard">
            <!-- Recent Transactions -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-history"></i> Recent Transactions</h3>
                    <i class="fas fa-chevron-right" style="cursor: pointer;" onclick="showSection('transactions')"></i>
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Student</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_payments as $payment): ?>
                            <tr>
                                <td><?php echo formatDate($payment['payment_date'], 'M j, Y'); ?></td>
                                <td><?php echo htmlspecialchars($payment['student_name']); ?><br><small><?php echo $payment['student_id']; ?></small></td>
                                <td><?php echo ucfirst($payment['payment_type']); ?></td>
                                <td><strong><?php echo formatCurrency($payment['amount']); ?></strong></td>
                                <td>
                                    <span class="status-<?php echo $payment['status']; ?>">
                                        <?php echo ucfirst($payment['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Payment by Type Chart -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-chart-pie"></i> Revenue by Type</h3>
                    <i class="fas fa-chart-line" style="cursor: pointer;" onclick="showSection('reports')"></i>
                </div>
                <canvas id="paymentTypeChart" style="height: 250px;"></canvas>
            </div>

            <!-- Outstanding Balances -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-exclamation-triangle"></i> Outstanding Balances</h3>
                    <i class="fas fa-users" style="cursor: pointer;" onclick="showSection('students')"></i>
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Course</th>
                                <th>Paid</th>
                                <th>Balance</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($outstanding_students as $student): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['name']); ?><br><small><?php echo $student['student_id']; ?></small></td>
                                <td><?php echo htmlspecialchars($student['course']); ?></td>
                                <td><?php echo formatCurrency($student['total_paid']); ?></td>
                                <td style="color: #dc2626; font-weight: bold;"><?php echo formatCurrency($student['balance']); ?></td>
                                <td>
                                    <button class="btn btn-primary btn-sm" onclick="recordPaymentForStudent(<?php echo $student['id']; ?>, '<?php echo addslashes($student['name']); ?>')">
                                        Record Payment
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Monthly Collections Chart -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-chart-line"></i> Monthly Collections (<?php echo date('Y'); ?>)</h3>
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <canvas id="monthlyChart" style="height: 250px;"></canvas>
            </div>
        </div>

        <!-- Transactions Section (Hidden by default) -->
        <div id="transactionsSection" style="display: none;">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> All Transactions</h3>
                    <div>
                        <button class="btn btn-primary btn-sm" onclick="exportTransactions()"><i class="fas fa-download"></i> Export</button>
                        <button class="btn btn-primary btn-sm" onclick="showDashboard()"><i class="fas fa-arrow-left"></i> Back</button>
                    </div>
                </div>
                <div class="table-container">
                    <table id="transactionsTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Date</th>
                                <th>Student</th>
                                <th>Student ID</th>
                                <th>Type</th>
                                <th>Semester</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Transaction ID</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="transactionsList">
                            <!-- Will be loaded via AJAX -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Pending Section -->
        <div id="pendingSection" style="display: none;">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-clock"></i> Pending Payments</h3>
                    <button class="btn btn-primary btn-sm" onclick="showDashboard()">Back</button>
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr><th>Date</th><th>Student</th><th>Type</th><th>Amount</th><th>Method</th><th>Action</th></tr>
                        </thead>
                        <tbody id="pendingList"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Students Section -->
        <div id="studentsSection" style="display: none;">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-users"></i> All Students</h3>
                    <button class="btn btn-primary btn-sm" onclick="showDashboard()">Back</button>
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr><th>Name</th><th>Student ID</th><th>Email</th><th>Course</th><th>Total Paid</th><th>Balance</th><th>Action</th></tr>
                        </thead>
                        <tbody id="studentsList"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Reports Section -->
        <div id="reportsSection" style="display: none;">
            <div class="dashboard-grid">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-line"></i> Revenue Report</h3>
                        <button class="btn btn-primary btn-sm" onclick="showDashboard()">Back</button>
                    </div>
                    <canvas id="revenueChart" style="height: 300px;"></canvas>
                </div>
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-file-alt"></i> Generate Report</h3>
                    </div>
                    <form id="reportForm">
                        <div class="form-group">
                            <label>Report Type</label>
                            <select name="report_type" id="report_type">
                                <option value="daily">Daily Collection Report</option>
                                <option value="weekly">Weekly Collection Report</option>
                                <option value="monthly">Monthly Collection Report</option>
                                <option value="yearly">Yearly Collection Report</option>
                                <option value="student">Student Statement</option>
                            </select>
                        </div>
                        <div class="form-group" id="dateRangeGroup">
                            <label>Date Range</label>
                            <input type="date" name="start_date" id="start_date">
                            <input type="date" name="end_date" id="end_date" style="margin-top: 0.5rem;">
                        </div>
                        <div class="form-group" id="studentSelectGroup" style="display: none;">
                            <label>Select Student</label>
                            <select name="student_id" id="student_id">
                                <option value="">Select Student</option>
                                <?php foreach ($students as $student): ?>
                                <option value="<?php echo $student['id']; ?>"><?php echo htmlspecialchars($student['name'] . ' (' . $student['student_id'] . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Generate Report</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Record Payment Modal -->
    <div id="paymentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-credit-card"></i> Record Payment</h3>
                <i class="fas fa-times" style="cursor: pointer; font-size: 1.5rem;" onclick="closeModal()"></i>
            </div>
            <form id="paymentForm">
                <div class="form-group">
                    <label>Student *</label>
                    <select name="student_id" id="payment_student_id" required>
                        <option value="">Select Student</option>
                        <?php foreach ($students as $student): ?>
                        <option value="<?php echo $student['id']; ?>"><?php echo htmlspecialchars($student['name'] . ' (' . $student['student_id'] . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Amount *</label>
                    <input type="number" name="amount" step="0.01" min="0.01" required placeholder="Enter amount">
                </div>
                <div class="form-group">
                    <label>Payment Type *</label>
                    <select name="payment_type" required>
                        <option value="tuition">Tuition Fee</option>
                        <option value="library">Library Fee</option>
                        <option value="activity">Activity Fee</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Semester</label>
                    <input type="text" name="semester" placeholder="e.g., Fall 2024" value="<?php echo CURRENT_SEMESTER; ?>">
                </div>
                <div class="form-group">
                    <label>Payment Method *</label>
                    <select name="payment_method" required>
                        <option value="cash">Cash</option>
                        <option value="credit_card">Credit Card</option>
                        <option value="debit_card">Debit Card</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="mobile_money">Mobile Money</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Notes (Optional)</label>
                    <textarea name="notes" rows="3" placeholder="Any additional notes"></textarea>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">Process Payment</button>
            </form>
        </div>
    </div>

    <script>
        // Chart.js Charts
        const paymentTypeCtx = document.getElementById('paymentTypeChart').getContext('2d');
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        
        // Payment Type Chart Data
        const paymentTypeData = <?php 
            $labels = [];
            $totals = [];
            foreach ($payment_by_type as $type) {
                $labels[] = ucfirst($type['payment_type']);
                $totals[] = $type['total'];
            }
            echo json_encode(['labels' => $labels, 'totals' => $totals]);
        ?>;
        
        new Chart(paymentTypeCtx, {
            type: 'doughnut',
            data: {
                labels: paymentTypeData.labels,
                datasets: [{
                    data: paymentTypeData.totals,
                    backgroundColor: ['#10b981', '#3b82f6', '#f59e0b', '#8b5cf6'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
        
        // Monthly Collections Chart
        const monthlyData = <?php 
            $months = [];
            $totals = [];
            foreach ($monthly_collections as $month) {
                $months[] = $month['month'];
                $totals[] = $month['total'];
            }
            echo json_encode(['months' => $months, 'totals' => $totals]);
        ?>;
        
        new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: monthlyData.months,
                datasets: [{
                    label: 'Collections ($)',
                    data: monthlyData.totals,
                    backgroundColor: '#2a5298',
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { position: 'top' }
                },
                scales: {
                    y: { beginAtZero: true, title: { display: true, text: 'Amount ($)' } }
                }
            }
        });
        
        // Section Navigation
        function showSection(section) {
            document.getElementById('mainDashboard').style.display = 'none';
            document.getElementById('transactionsSection').style.display = 'none';
            document.getElementById('pendingSection').style.display = 'none';
            document.getElementById('studentsSection').style.display = 'none';
            document.getElementById('reportsSection').style.display = 'none';
            
            document.getElementById(section + 'Section').style.display = 'block';
            
            if (section === 'transactions') loadTransactions();
            if (section === 'pending') loadPending();
            if (section === 'students') loadStudents();
        }
        
        function showDashboard() {
            document.getElementById('mainDashboard').style.display = 'grid';
            document.getElementById('transactionsSection').style.display = 'none';
            document.getElementById('pendingSection').style.display = 'none';
            document.getElementById('studentsSection').style.display = 'none';
            document.getElementById('reportsSection').style.display = 'none';
        }
        
        // Load Transactions via AJAX
        async function loadTransactions() {
            const response = await fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=get_payments'
            });
            const result = await response.json();
            
            if (result.success) {
                const tbody = document.getElementById('transactionsList');
                tbody.innerHTML = result.data.map(p => `
                    <tr>
                        <td>${p.id}</td>
                        <td>${new Date(p.payment_date).toLocaleDateString()}</td>
                        <td>${p.student_name}</td>
                        <td>${p.student_id}</td>
                        <td>${p.payment_type}</td>
                        <td>${p.semester || '-'}</td>
                        <td><strong>$${parseFloat(p.amount).toFixed(2)}</strong></td>
                        <td>${p.payment_method}</td>
                        <td><small>${p.transaction_id}</small></td>
                        <td><span class="status-${p.status}">${p.status}</span></td>
                        <td>
                            <button class="btn btn-sm btn-success" onclick="updateStatus(${p.id}, 'completed')">Complete</button>
                            <button class="btn btn-sm btn-danger" onclick="updateStatus(${p.id}, 'refunded')">Refund</button>
                        </td>
                    </tr>
                `).join('');
            }
        }
        
        // Load Pending Payments
        async function loadPending() {
            const response = await fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=get_payments'
            });
            const result = await response.json();
            
            if (result.success) {
                const pending = result.data.filter(p => p.status === 'pending');
                const tbody = document.getElementById('pendingList');
                tbody.innerHTML = pending.map(p => `
                    <tr>
                        <td>${new Date(p.payment_date).toLocaleDateString()}</td>
                        <td>${p.student_name}<br><small>${p.student_id}</small></td>
                        <td>${p.payment_type}</td>
                        <td>$${parseFloat(p.amount).toFixed(2)}</td>
                        <td>${p.payment_method}</td>
                        <td>
                            <button class="btn btn-sm btn-success" onclick="updateStatus(${p.id}, 'completed')">Approve</button>
                            <button class="btn btn-sm btn-danger" onclick="updateStatus(${p.id}, 'failed')">Reject</button>
                        </td>
                    </tr>
                `).join('');
            }
        }
        
        // Load Students with balances
        async function loadStudents() {
            const response = await fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=get_students'
            });
            const result = await response.json();
            
            if (result.success) {
                const tbody = document.getElementById('studentsList');
                tbody.innerHTML = result.data.map(s => `
                    <tr>
                        <td>${s.name}</td>
                        <td>${s.student_id}</td>
                        <td>${s.email}</td>
                        <td>${s.course || '-'}</td>
                        <td>$${parseFloat(s.total_paid || 0).toFixed(2)}</td>
                        <td style="color: ${(5000 - (s.total_paid || 0)) > 0 ? '#dc2626' : '#10b981'}">
                            $${(5000 - (s.total_paid || 0)).toFixed(2)}
                        </td>
                        <td>
                            <button class="btn btn-sm btn-primary" onclick="recordPaymentForStudent(${s.id}, '${s.name}')">Record Payment</button>
                        </td>
                    </tr>
                `).join('');
            }
        }
        
        // Update Payment Status
        async function updateStatus(paymentId, status) {
            if (!confirm(`Are you sure you want to mark this payment as ${status}?`)) return;
            
            const formData = new FormData();
            formData.append('action', 'update_payment_status');
            formData.append('payment_id', paymentId);
            formData.append('status', status);
            
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const result = await response.json();
            
            alert(result.message);
            if (result.success) {
                loadTransactions();
                loadPending();
                location.reload();
            }
        }
        
        // Record Payment Form
        document.getElementById('paymentForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            formData.append('action', 'process_payment');
            
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const result = await response.json();
            
            alert(result.message);
            if (result.success) {
                closeModal();
                location.reload();
            }
        });
        
        function recordPaymentForStudent(studentId, studentName) {
            document.getElementById('payment_student_id').value = studentId;
            showModal('paymentModal');
        }
        
        // Report Generation
        document.getElementById('report_type').addEventListener('change', function() {
            const dateGroup = document.getElementById('dateRangeGroup');
            const studentGroup = document.getElementById('studentSelectGroup');
            
            if (this.value === 'student') {
                dateGroup.style.display = 'none';
                studentGroup.style.display = 'block';
            } else {
                dateGroup.style.display = 'block';
                studentGroup.style.display = 'none';
            }
        });
        
        document.getElementById('reportForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const reportType = document.getElementById('report_type').value;
            
            let url = `reports.php?type=${reportType}`;
            if (reportType === 'student') {
                url += `&student_id=${document.getElementById('student_id').value}`;
            } else {
                url += `&start=${document.getElementById('start_date').value}&end=${document.getElementById('end_date').value}`;
            }
            
            window.open(url, '_blank');
        });
        
        function exportTransactions() {
            const table = document.getElementById('transactionsTable');
            let csv = [];
            for (let row of table.querySelectorAll('tr')) {
                let rowData = [];
                for (let cell of row.querySelectorAll('th, td')) {
                    rowData.push(cell.innerText);
                }
                csv.push(rowData.join(','));
            }
            const blob = new Blob([csv.join('\n')], { type: 'text/csv' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `transactions_${new Date().toISOString().split('T')[0]}.csv`;
            a.click();
            URL.revokeObjectURL(url);
        }
        
        function showModal(modalId) {
            document.getElementById(modalId).style.display = 'flex';
        }
        
        function closeModal() {
            document.querySelectorAll('.modal').forEach(modal => {
                modal.style.display = 'none';
            });
        }
        
        // Initialize second chart for reports section
        const revenueCtx = document.getElementById('revenueChart');
        if (revenueCtx) {
            new Chart(revenueCtx.getContext('2d'), {
                type: 'line',
                data: {
                    labels: monthlyData.months,
                    datasets: [{
                        label: 'Monthly Revenue ($)',
                        data: monthlyData.totals,
                        borderColor: '#2a5298',
                        backgroundColor: 'rgba(42,82,152,0.1)',
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true
                }
            });
        }
    </script>
</body>
</html> 