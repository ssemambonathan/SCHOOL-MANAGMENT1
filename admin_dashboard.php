<?php
require_once 'config.php';
requireRole('admin');
$pdo = getDBConnection();

// Get all staff members
$staff = $pdo->query("SELECT * FROM users WHERE role IN ('teacher', 'bursar') ORDER BY created_at DESC")->fetchAll();

// Get all students
$students = $pdo->query("SELECT * FROM users WHERE role = 'student' ORDER BY created_at DESC")->fetchAll();

// Get all courses
$courses = $pdo->query("SELECT c.*, u.name as teacher_name FROM courses c LEFT JOIN users u ON c.teacher_id = u.id")->fetchAll();

// Get system statistics
$stats = [
    'total_students' => count($students),
    'total_teachers' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher'")->fetchColumn(),
    'total_courses' => count($courses),
    'total_payments' => $pdo->query("SELECT SUM(amount) FROM payments WHERE status = 'completed'")->fetchColumn()
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f0f2f5; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 1rem 2rem; }
        .header-content { max-width: 1400px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        .nav-links a { color: white; text-decoration: none; padding: 0.5rem 1rem; border-radius: 0.5rem; }
        .container { max-width: 1400px; margin: 2rem auto; padding: 0 2rem; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
        .stat-card { background: white; border-radius: 1rem; padding: 1.5rem; text-align: center; }
        .stat-number { font-size: 2rem; font-weight: bold; color: #667eea; }
        .card { background: white; border-radius: 1rem; padding: 1.5rem; margin-bottom: 1.5rem; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 2px solid #e2e8f0; padding-bottom: 0.5rem; }
        .btn { padding: 0.5rem 1rem; border: none; border-radius: 0.5rem; cursor: pointer; background: #667eea; color: white; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.75rem; text-align: left; border-bottom: 1px solid #e2e8f0; }
        th { background: #f8fafc; }
        @media (max-width: 768px) { .stats-grid { grid-template-columns: 1fr; } table { display: block; overflow-x: auto; } }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h2><i class="fas fa-user-shield"></i> Admin Panel</h2>
            <div class="nav-links">
                <a href="admin_dashboard.php">Dashboard</a>
                <a href="#" onclick="showSection('staff')">Manage Staff</a>
                <a href="#" onclick="showSection('students')">Manage Students</a>
                <a href="#" onclick="showSection('courses')">Manage Courses</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </div>
    <div class="container">
        <div class="stats-grid">
            <div class="stat-card"><div class="stat-number"><?php echo $stats['total_students']; ?></div><div>Students</div></div>
            <div class="stat-card"><div class="stat-number"><?php echo $stats['total_teachers']; ?></div><div>Teachers</div></div>
            <div class="stat-card"><div class="stat-number"><?php echo $stats['total_courses']; ?></div><div>Courses</div></div>
            <div class="stat-card"><div class="stat-number">$<?php echo number_format($stats['total_payments'] ?? 0, 2); ?></div><div>Total Revenue</div></div>
        </div>
        
        <div id="staffSection" class="card">
            <div class="card-header"><h3>👥 Staff Members</h3><button class="btn" onclick="showStaffModal()">+ Add Staff</button></div>
            <table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Staff ID</th><th>Department</th></tr></thead>
            <tbody><?php foreach ($staff as $s): ?><tr><td><?php echo htmlspecialchars($s['name']); ?></td><td><?php echo htmlspecialchars($s['email']); ?></td><td><?php echo ucfirst($s['role']); ?></td><td><?php echo htmlspecialchars($s['staff_id']); ?></td><td><?php echo htmlspecialchars($s['department']); ?></td></tr><?php endforeach; ?></tbody>
            </table>
        </div>
        
        <div id="studentsSection" class="card" style="display: none;">
            <div class="card-header"><h3>🎓 Students</h3></div>
            <table><thead><tr><th>Name</th><th>Email</th><th>Student ID</th><th>Course</th><th>Status</th></tr></thead>
            <tbody><?php foreach ($students as $s): ?><tr><td><?php echo htmlspecialchars($s['name']); ?></td><td><?php echo htmlspecialchars($s['email']); ?></td><td><?php echo htmlspecialchars($s['student_id']); ?></td><td><?php echo htmlspecialchars($s['course']); ?></td><td><?php echo $s['is_active'] ? 'Active' : 'Inactive'; ?></td></tr><?php endforeach; ?></tbody>
            </table>
        </div>
        
        <div id="coursesSection" class="card" style="display: none;">
            <div class="card-header"><h3>📚 Courses</h3><button class="btn" onclick="showCourseModal()">+ Add Course</button></div>
            <table><thead><tr><th>Code</th><th>Name</th><th>Teacher</th><th>Credits</th><th>Enrolled</th></tr></thead>
            <tbody><?php foreach ($courses as $c): ?><tr><td><?php echo htmlspecialchars($c['course_code']); ?></td><td><?php echo htmlspecialchars($c['course_name']); ?></td><td><?php echo htmlspecialchars($c['teacher_name']); ?></td><td><?php echo $c['credits']; ?></td><td><?php echo $c['enrolled_count']; ?>/<?php echo $c['capacity']; ?></td></tr><?php endforeach; ?></tbody>
            </table>
        </div>
    </div>
    
    <div id="staffModal" class="modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center;"><div class="modal-content" style="background:white; padding:2rem; border-radius:1rem; max-width:400px;"><h3>Add Staff Member</h3><form id="staffForm"><div class="form-group"><label>Name</label><input type="text" name="name" required></div><div class="form-group"><label>Email</label><input type="email" name="email" required></div><div class="form-group"><label>Role</label><select name="role"><option value="teacher">Teacher</option><option value="bursar">Bursar</option></select></div><div class="form-group"><label>Department</label><input type="text" name="department"></div><button type="submit" class="btn">Register</button><button type="button" class="btn" onclick="closeStaffModal()" style="background:#666;">Cancel</button></form></div></div>
    
    <div id="courseModal" class="modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center;"><div class="modal-content" style="background:white; padding:2rem; border-radius:1rem; max-width:400px;"><h3>Add Course</h3><form id="courseForm"><div class="form-group"><label>Course Code</label><input type="text" name="course_code" required></div><div class="form-group"><label>Course Name</label><input type="text" name="course_name" required></div><div class="form-group"><label>Teacher</label><select name="teacher_id"><?php foreach ($staff as $s): if($s['role']=='teacher'){ ?><option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option><?php } }?></select></div><div class="form-group"><label>Credits</label><input type="number" name="credits" value="3"></div><div class="form-group"><label>Capacity</label><input type="number" name="capacity" value="30"></div><button type="submit" class="btn">Create</button><button type="button" class="btn" onclick="closeCourseModal()" style="background:#666;">Cancel</button></form></div></div>
    
    <script>
        function showSection(section) {
            document.querySelectorAll('[id$="Section"]').forEach(el => el.style.display = 'none');
            document.getElementById(section + 'Section').style.display = 'block';
        }
        function showStaffModal() { document.getElementById('staffModal').style.display = 'flex'; }
        function closeStaffModal() { document.getElementById('staffModal').style.display = 'none'; }
        function showCourseModal() { document.getElementById('courseModal').style.display = 'flex'; }
        function closeCourseModal() { document.getElementById('courseModal').style.display = 'none'; }
        
        document.getElementById('staffForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            formData.append('action', 'register_staff');
            const res = await fetch('api.php', { method: 'POST', body: formData });
            const result = await res.json();
            alert(result.message);
            if(result.success) location.reload();
        });
        
        document.getElementById('courseForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            formData.append('action', 'create_course');
            const res = await fetch('api.php', { method: 'POST', body: formData });
            const result = await res.json();
            alert(result.message);
            if(result.success) location.reload();
        });
    </script>
</body>
</html>