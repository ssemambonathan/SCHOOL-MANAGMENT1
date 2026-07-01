<?php
require_once 'config.php';
requireRole('teacher');
$user = getCurrentUser();
$pdo = getDBConnection();

// Get courses taught by this teacher
$courses = $pdo->prepare("SELECT * FROM courses WHERE teacher_id = ?");
$courses->execute([$user['id']]);
$courses = $courses->fetchAll();

// Get all students
$students = $pdo->query("SELECT id, name, email, student_id, course FROM users WHERE role = 'student'")->fetchAll();

// Get pending submissions to grade
$pending_submissions = $pdo->prepare("
    SELECT s.*, a.title as assignment_title, a.course_id, c.course_name, u.name as student_name, u.student_id
    FROM assignment_submissions s
    JOIN assignments a ON s.assignment_id = a.id
    JOIN courses c ON a.course_id = c.id
    JOIN users u ON s.student_id = u.id
    WHERE s.status = 'submitted' AND a.course_id IN (SELECT id FROM courses WHERE teacher_id = ?)
    ORDER BY s.submitted_at DESC
");
$pending_submissions->execute([$user['id']]);
$pending_submissions = $pending_submissions->fetchAll();

// Get announcements made by this teacher
$announcements = $pdo->prepare("SELECT * FROM announcements WHERE posted_by = ? ORDER BY created_at DESC");
$announcements->execute([$user['id']]);
$announcements = $announcements->fetchAll();

// Get assignments created by this teacher
$assignments = $pdo->prepare("
    SELECT a.*, c.course_name 
    FROM assignments a 
    JOIN courses c ON a.course_id = c.id 
    WHERE a.created_by = ? 
    ORDER BY a.created_at DESC
");
$assignments->execute([$user['id']]);
$assignments = $assignments->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - <?php echo htmlspecialchars($user['name']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f0f2f5; }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 2rem;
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
        .nav-links {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .nav-links a {
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            transition: background 0.3s;
        }
        .nav-links a:hover { background: rgba(255,255,255,0.2); }
        
        .container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            text-align: center;
            cursor: pointer;
        }
        .stat-number { font-size: 2rem; font-weight: bold; color: #667eea; }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .card {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 0.5rem;
            cursor: pointer;
            background: #667eea;
            color: white;
        }
        .btn-primary { background: #667eea; }
        .btn-danger { background: #dc3545; }
        .btn-success { background: #28a745; }
        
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
            max-width: 600px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 0.5rem;
        }
        
        .item-list {
            max-height: 400px;
            overflow-y: auto;
        }
        .item {
            padding: 0.8rem;
            margin-bottom: 0.5rem;
            background: #f8fafc;
            border-radius: 0.5rem;
            cursor: pointer;
        }
        .item:hover { background: #edf2f7; }
        
        @media (max-width: 768px) {
            .dashboard-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h2><i class="fas fa-chalkboard-user"></i> Teacher Portal</h2>
            <div class="nav-links">
                <a href="teacher_dashboard.php">Dashboard</a>
                <a href="#" onclick="showModal('announcementModal')">Post Announcement</a>
                <a href="#" onclick="showModal('assignmentModal')">Post Assignment</a>
                <a href="#" onclick="showModal('enrollModal')">Enroll Student</a>
                <a href="#" onclick="showModal('reportModal')">Issue Report</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="stats-grid">
            <div class="stat-card" onclick="showSection('courses')">
                <div class="stat-number"><?php echo count($courses); ?></div>
                <div>My Courses</div>
            </div>
            <div class="stat-card" onclick="showSection('submissions')">
                <div class="stat-number"><?php echo count($pending_submissions); ?></div>
                <div>Pending Grading</div>
            </div>
            <div class="stat-card" onclick="showSection('students')">
                <div class="stat-number"><?php echo count($students); ?></div>
                <div>Total Students</div>
            </div>
            <div class="stat-card" onclick="showSection('assignments')">
                <div class="stat-number"><?php echo count($assignments); ?></div>
                <div>Assignments Posted</div>
            </div>
        </div>
        
        <div id="coursesSection" class="dashboard-grid">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-book"></i> My Courses</h3>
                    <button class="btn" onclick="showModal('courseModal')">+ Add Course</button>
                </div>
                <div class="item-list">
                    <?php foreach ($courses as $course): ?>
                    <div class="item" onclick="viewCourse(<?php echo $course['id']; ?>)">
                        <strong><?php echo htmlspecialchars($course['course_code']); ?></strong> - <?php echo htmlspecialchars($course['course_name']); ?>
                        <div style="font-size: 0.8rem; color: #666;">Schedule: <?php echo htmlspecialchars($course['schedule']); ?> | Room: <?php echo htmlspecialchars($course['room']); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-check-circle"></i> Pending Submissions</h3>
                </div>
                <div class="item-list">
                    <?php foreach ($pending_submissions as $submission): ?>
                    <div class="item" onclick="gradeSubmission(<?php echo $submission['id']; ?>)">
                        <strong><?php echo htmlspecialchars($submission['student_name']); ?></strong><br>
                        <small><?php echo htmlspecialchars($submission['assignment_title']); ?> (<?php echo htmlspecialchars($submission['course_code']); ?>)</small>
                        <div style="font-size: 0.7rem; color: #666;">Submitted: <?php echo date('M j, g:i A', strtotime($submission['submitted_at'])); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <div id="submissionsSection" style="display: none;">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-check-circle"></i> All Submissions to Grade</h3>
                </div>
                <?php foreach ($pending_submissions as $submission): ?>
                <div class="item" onclick="gradeSubmission(<?php echo $submission['id']; ?>)">
                    <div style="display: flex; justify-content: space-between;">
                        <div>
                            <strong><?php echo htmlspecialchars($submission['student_name']); ?></strong><br>
                            <small><?php echo htmlspecialchars($submission['assignment_title']); ?></small>
                        </div>
                        <div class="btn" style="padding: 0.25rem 0.5rem;">Grade</div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div id="studentsSection" style="display: none;">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-users"></i> Registered Students</h3>
                    <button class="btn" onclick="showModal('registerStudentModal')">+ Register Student</button>
                </div>
                <div class="item-list">
                    <?php foreach ($students as $student): ?>
                    <div class="item">
                        <strong><?php echo htmlspecialchars($student['name']); ?></strong><br>
                        <small>ID: <?php echo htmlspecialchars($student['student_id']); ?> | Email: <?php echo htmlspecialchars($student['email']); ?> | Course: <?php echo htmlspecialchars($student['course']); ?></small>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <div id="assignmentsSection" style="display: none;">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-tasks"></i> Posted Assignments</h3>
                </div>
                <?php foreach ($assignments as $assignment): ?>
                <div class="item">
                    <strong><?php echo htmlspecialchars($assignment['title']); ?></strong><br>
                    <small><?php echo htmlspecialchars($assignment['course_name']); ?> | Due: <?php echo date('M j, Y', strtotime($assignment['due_date'])); ?></small>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Modals -->
    <div id="announcementModal" class="modal">
        <div class="modal-content">
            <h3>Post Announcement</h3>
            <form id="announcementForm">
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" required>
                </div>
                <div class="form-group">
                    <label>Content</label>
                    <textarea name="content" rows="4" required></textarea>
                </div>
                <div class="form-group">
                    <label>Target Audience</label>
                    <select name="target">
                        <option value="all">Everyone</option>
                        <option value="students">Students Only</option>
                        <option value="teachers">Teachers Only</option>
                    </select>
                </div>
                <button type="submit" class="btn">Post</button>
                <button type="button" class="btn btn-danger" onclick="closeModal()">Cancel</button>
            </form>
        </div>
    </div>
    
    <div id="assignmentModal" class="modal">
        <div class="modal-content">
            <h3>Post Assignment</h3>
            <form id="assignmentForm" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Course</label>
                    <select name="course_id" required>
                        <option value="">Select Course</option>
                        <?php foreach ($courses as $course): ?>
                        <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label>Due Date</label>
                    <input type="datetime-local" name="due_date" required>
                </div>
                <div class="form-group">
                    <label>Total Points</label>
                    <input type="number" name="total_points" value="100">
                </div>
                <div class="form-group">
                    <label>Attachment (Optional)</label>
                    <input type="file" name="assignment_file">
                </div>
                <button type="submit" class="btn">Post Assignment</button>
                <button type="button" class="btn btn-danger" onclick="closeModal()">Cancel</button>
            </form>
        </div>
    </div>
    
    <div id="enrollModal" class="modal">
        <div class="modal-content">
            <h3>Enroll Student in Course</h3>
            <form id="enrollForm">
                <div class="form-group">
                    <label>Student</label>
                    <select name="student_id" required>
                        <option value="">Select Student</option>
                        <?php foreach ($students as $student): ?>
                        <option value="<?php echo $student['id']; ?>"><?php echo htmlspecialchars($student['name'] . ' (' . $student['student_id'] . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Course</label>
                    <select name="course_id" required>
                        <option value="">Select Course</option>
                        <?php foreach ($courses as $course): ?>
                        <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn">Enroll</button>
                <button type="button" class="btn btn-danger" onclick="closeModal()">Cancel</button>
            </form>
        </div>
    </div>
    
    <div id="courseModal" class="modal">
        <div class="modal-content">
            <h3>Add New Course</h3>
            <form id="courseForm">
                <div class="form-group">
                    <label>Course Code</label>
                    <input type="text" name="course_code" required>
                </div>
                <div class="form-group">
                    <label>Course Name</label>
                    <input type="text" name="course_name" required>
                </div>
                <div class="form-group">
                    <label>Department</label>
                    <input type="text" name="department">
                </div>
                <div class="form-group">
                    <label>Credits</label>
                    <input type="number" name="credits" value="3">
                </div>
                <div class="form-group">
                    <label>Schedule</label>
                    <input type="text" name="schedule" placeholder="Mon/Wed 10:00 AM">
                </div>
                <div class="form-group">
                    <label>Room</label>
                    <input type="text" name="room">
                </div>
                <div class="form-group">
                    <label>Capacity</label>
                    <input type="number" name="capacity" value="30">
                </div>
                <button type="submit" class="btn">Create Course</button>
                <button type="button" class="btn btn-danger" onclick="closeModal()">Cancel</button>
            </form>
        </div>
    </div>
    
    <div id="reportModal" class="modal">
        <div class="modal-content">
            <h3>Issue Student Report</h3>
            <form id="reportForm" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Student</label>
                    <select name="student_id" required>
                        <option value="">Select Student</option>
                        <?php foreach ($students as $student): ?>
                        <option value="<?php echo $student['id']; ?>"><?php echo htmlspecialchars($student['name'] . ' (' . $student['student_id'] . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Report Type</label>
                    <select name="report_type">
                        <option value="transcript">Transcript</option>
                        <option value="attendance">Attendance Report</option>
                        <option value="behavior">Behavior Report</option>
                        <option value="custom">Custom Report</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" required>
                </div>
                <div class="form-group">
                    <label>Content</label>
                    <textarea name="content" rows="4" required></textarea>
                </div>
                <div class="form-group">
                    <label>Attachment (Optional)</label>
                    <input type="file" name="report_file">
                </div>
                <button type="submit" class="btn">Issue Report</button>
                <button type="button" class="btn btn-danger" onclick="closeModal()">Cancel</button>
            </form>
        </div>
    </div>
    
    <div id="gradeModal" class="modal">
        <div class="modal-content">
            <h3>Grade Submission</h3>
            <div id="submissionInfo"></div>
            <form id="gradeForm">
                <input type="hidden" name="submission_id" id="grade_submission_id">
                <div class="form-group">
                    <label>Grade (0-100)</label>
                    <input type="number" name="grade" step="0.01" min="0" max="100" required>
                </div>
                <div class="form-group">
                    <label>Feedback</label>
                    <textarea name="feedback" rows="3"></textarea>
                </div>
                <button type="submit" class="btn">Submit Grade</button>
                <button type="button" class="btn btn-danger" onclick="closeGradeModal()">Cancel</button>
            </form>
        </div>
    </div>
    
    <div id="registerStudentModal" class="modal">
        <div class="modal-content">
            <h3>Register New Student</h3>
            <form id="registerStudentForm">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="phone">
                </div>
                <div class="form-group">
                    <label>Course</label>
                    <input type="text" name="course" required>
                </div>
                <div class="form-group">
                    <label>Temporary Password</label>
                    <input type="text" name="password" value="<?php echo bin2hex(random_bytes(4)); ?>" readonly>
                </div>
                <button type="submit" class="btn">Register Student</button>
                <button type="button" class="btn btn-danger" onclick="closeModal()">Cancel</button>
            </form>
        </div>
    </div>
    
    <script>
        function showModal(modalId) {
            document.getElementById(modalId).style.display = 'flex';
        }
        
        function closeModal() {
            document.querySelectorAll('.modal').forEach(modal => {
                modal.style.display = 'none';
            });
        }
        
        function showSection(section) {
            document.querySelectorAll('[id$="Section"]').forEach(el => {
                el.style.display = 'none';
            });
            document.getElementById(section + 'Section').style.display = 'grid';
        }
        
        // Announcement Form
        document.getElementById('announcementForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            formData.append('action', 'post_announcement');
            
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const result = await response.json();
            
            if (result.success) {
                alert('Announcement posted!');
                location.reload();
            } else {
                alert(result.message);
            }
        });
        
        // Assignment Form
        document.getElementById('assignmentForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            formData.append('action', 'post_assignment');
            
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const result = await response.json();
            
            if (result.success) {
                alert('Assignment posted!');
                location.reload();
            } else {
                alert(result.message);
            }
        });
        
        // Enroll Form
        document.getElementById('enrollForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            formData.append('action', 'enroll_student_course');
            
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const result = await response.json();
            
            if (result.success) {
                alert('Student enrolled!');
                location.reload();
            } else {
                alert(result.message);
            }
        });
        
        // Course Form
        document.getElementById('courseForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            formData.append('action', 'create_course');
            
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const result = await response.json();
            
            if (result.success) {
                alert('Course created!');
                location.reload();
            } else {
                alert(result.message);
            }
        });
        
        // Report Form
        document.getElementById('reportForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            formData.append('action', 'issue_report');
            
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const result = await response.json();
            
            if (result.success) {
                alert('Report issued!');
                location.reload();
            } else {
                alert(result.message);
            }
        });
        
        // Register Student Form
        document.getElementById('registerStudentForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            formData.append('action', 'register_student');
            
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const result = await response.json();
            
            if (result.success) {
                alert('Student registered! Password: ' + result.data.password);
                location.reload();
            } else {
                alert(result.message);
            }
        });
        
        function gradeSubmission(id) {
            fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=get_submission&submission_id=' + id
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('submissionInfo').innerHTML = `
                        <p><strong>Student:</strong> ${data.data.student_name}</p>
                        <p><strong>Assignment:</strong> ${data.data.assignment_title}</p>
                        <p><strong>Submitted:</strong> ${new Date(data.data.submitted_at).toLocaleString()}</p>
                        ${data.data.submission_text ? `<p><strong>Answer:</strong> ${data.data.submission_text}</p>` : ''}
                        ${data.data.file_path ? `<a href="uploads/assignments/${data.data.file_path}" target="_blank" class="btn">View File</a>` : ''}
                    `;
                    document.getElementById('grade_submission_id').value = id;
                    document.getElementById('gradeModal').style.display = 'flex';
                }
            });
        }
        
        document.getElementById('gradeForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            formData.append('action', 'grade_student');
            
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const result = await response.json();
            
            if (result.success) {
                alert('Grade submitted!');
                location.reload();
            } else {
                alert(result.message);
            }
        });
        
        function closeGradeModal() {
            document.getElementById('gradeModal').style.display = 'none';
        }
        
        function viewCourse(id) {
            alert('Course details feature coming soon!');
        }
    </script>
</body>
</html>