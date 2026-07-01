<?php
require_once 'config.php';
requireRole('student');
$user = getCurrentUser();
$pdo = getDBConnection();

// Get enrolled courses
$courses = $pdo->prepare("
    SELECT c.*, e.grade, e.status, u.name as teacher_name 
    FROM enrollments e 
    JOIN courses c ON e.course_id = c.id 
    LEFT JOIN users u ON c.teacher_id = u.id 
    WHERE e.student_id = ? AND e.status = 'active'
");
$courses->execute([$user['id']]);
$courses = $courses->fetchAll();

// Get assignments for enrolled courses
$assignments = $pdo->prepare("
    SELECT a.*, c.course_name, c.course_code,
           (SELECT status FROM assignment_submissions WHERE assignment_id = a.id AND student_id = ?) as submission_status
    FROM assignments a 
    JOIN courses c ON a.course_id = c.id 
    JOIN enrollments e ON c.id = e.course_id 
    WHERE e.student_id = ? AND e.status = 'active'
    ORDER BY a.due_date ASC
");
$assignments->execute([$user['id'], $user['id']]);
$assignments = $assignments->fetchAll();

// Get announcements
$announcements = $pdo->query("
    SELECT * FROM announcements 
    WHERE target_role IN ('all', 'students') 
    ORDER BY created_at DESC LIMIT 10
")->fetchAll();

// Get grades summary
$grades_summary = $pdo->prepare("
    SELECT c.course_name, c.course_code, e.grade, e.grade_points
    FROM enrollments e 
    JOIN courses c ON e.course_id = c.id 
    WHERE e.student_id = ? AND e.grade IS NOT NULL
");
$grades_summary->execute([$user['id']]);
$grades = $grades_summary->fetchAll();

// Calculate GPA
$total_points = 0;
$total_courses = count($grades);
foreach ($grades as $grade) {
    $grade_points = match($grade['grade']) {
        'A' => 4.0, 'A-' => 3.7, 'B+' => 3.3, 'B' => 3.0,
        'B-' => 2.7, 'C+' => 2.3, 'C' => 2.0, 'D' => 1.0,
        default => 0
    };
    $total_points += $grade_points;
}
$gpa = $total_courses > 0 ? round($total_points / $total_courses, 2) : 0;

// Get reports
$reports = $pdo->prepare("SELECT * FROM reports WHERE student_id = ? ORDER BY generated_at DESC");
$reports->execute([$user['id']]);
$reports = $reports->fetchAll();

// Get available courses for enrollment
$available_courses = $pdo->prepare("
    SELECT c.*, u.name as teacher_name 
    FROM courses c 
    LEFT JOIN users u ON c.teacher_id = u.id 
    WHERE c.id NOT IN (SELECT course_id FROM enrollments WHERE student_id = ?)
");
$available_courses->execute([$user['id']]);
$available_courses = $available_courses->fetchAll();

// Get forum topics
$forum_topics = $pdo->query("
    SELECT t.*, u.name, c.name as category_name 
    FROM forum_topics t 
    JOIN users u ON t.user_id = u.id 
    JOIN forum_categories c ON t.category_id = c.id 
    ORDER BY t.created_at DESC LIMIT 10
")->fetchAll();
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
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: #f0f2f5; }
        
        /* Header */
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 2rem;
            position: sticky;
            top: 0;
            z-index: 1000;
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
        .nav-links a:hover, .nav-links a.active {
            background: rgba(255,255,255,0.2);
        }
        
        /* Container */
        .container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 1rem;
            padding: 2rem;
            color: white;
            margin-bottom: 2rem;
        }
        
        /* Stats Grid */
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
            transition: transform 0.3s;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-number { font-size: 2rem; font-weight: bold; color: #667eea; }
        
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
        }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e2e8f0;
        }
        
        /* Course Items */
        .course-item, .assignment-item {
            padding: 0.8rem;
            margin-bottom: 0.8rem;
            background: #f8fafc;
            border-radius: 0.5rem;
            cursor: pointer;
        }
        .course-item:hover, .assignment-item:hover { background: #edf2f7; }
        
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
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 0.5rem;
            cursor: pointer;
            background: #667eea;
            color: white;
        }
        .btn-danger { background: #dc3545; }
        .btn-success { background: #28a745; }
        
        @media (max-width: 768px) {
            .header-content { flex-direction: column; }
            .container { padding: 0 1rem; }
            .dashboard-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h2><i class="fas fa-graduation-cap"></i> Student Portal</h2>
            <div class="nav-links">
                <a href="student_dashboard.php" class="active">Dashboard</a>
                <a href="#" onclick="showSection('courses')">My Courses</a>
                <a href="#" onclick="showSection('assignments')">Assignments</a>
                <a href="#" onclick="showSection('grades')">Grades</a>
                <a href="#" onclick="showSection('reports')">Reports</a>
                <a href="#" onclick="showSection('forum')">Forum</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <h1>Welcome, <?php echo htmlspecialchars($user['name']); ?>! 🎓</h1>
            <p>Student ID: <?php echo htmlspecialchars($user['student_id']); ?> | Course: <?php echo htmlspecialchars($user['course']); ?></p>
        </div>
        
        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card" onclick="showSection('courses')">
                <div class="stat-number"><?php echo count($courses); ?></div>
                <div>Enrolled Courses</div>
            </div>
            <div class="stat-card" onclick="showSection('assignments')">
                <div class="stat-number"><?php echo count($assignments); ?></div>
                <div>Pending Assignments</div>
            </div>
            <div class="stat-card" onclick="showSection('grades')">
                <div class="stat-number"><?php echo $gpa; ?></div>
                <div>Current GPA</div>
            </div>
            <div class="stat-card" onclick="showSection('reports')">
                <div class="stat-number"><?php echo count($reports); ?></div>
                <div>Reports Issued</div>
            </div>
        </div>
        
        <!-- Dashboard Sections -->
        <div id="coursesSection" class="dashboard-grid">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-book"></i> My Enrolled Courses</h3>
                    <button class="btn" onclick="showEnrollModal()">+ Enroll New</button>
                </div>
                <?php foreach ($courses as $course): ?>
                <div class="course-item">
                    <div style="display: flex; justify-content: space-between;">
                        <div>
                            <strong><?php echo htmlspecialchars($course['course_code']); ?></strong><br>
                            <?php echo htmlspecialchars($course['course_name']); ?>
                        </div>
                        <div class="stat-number" style="font-size: 1rem;">
                            <?php echo $course['grade'] ?: 'In Progress'; ?>
                        </div>
                    </div>
                    <div style="font-size: 0.8rem; color: #666; margin-top: 0.5rem;">
                        Instructor: <?php echo htmlspecialchars($course['teacher_name']); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-tasks"></i> Recent Assignments</h3>
                </div>
                <?php foreach (array_slice($assignments, 0, 5) as $assignment): ?>
                <div class="assignment-item" onclick="viewAssignment(<?php echo $assignment['id']; ?>)">
                    <div style="display: flex; justify-content: space-between;">
                        <div>
                            <strong><?php echo htmlspecialchars($assignment['title']); ?></strong><br>
                            <small><?php echo htmlspecialchars($assignment['course_code']); ?></small>
                        </div>
                        <div style="text-align: right;">
                            <small>Due: <?php echo date('M j', strtotime($assignment['due_date'])); ?></small><br>
                            <?php if ($assignment['submission_status']): ?>
                                <span style="color: #28a745;">✓ Submitted</span>
                            <?php else: ?>
                                <span style="color: #dc3545;">Pending</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-bullhorn"></i> Announcements</h3>
                </div>
                <?php foreach (array_slice($announcements, 0, 5) as $announcement): ?>
                <div class="course-item">
                    <strong><?php echo htmlspecialchars($announcement['title']); ?></strong>
                    <p style="font-size: 0.85rem; margin-top: 0.3rem;"><?php echo substr(htmlspecialchars($announcement['content']), 0, 100); ?>...</p>
                    <small style="color: #666;"><?php echo date('M j, Y', strtotime($announcement['created_at'])); ?></small>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div id="assignmentsSection" style="display: none;">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-tasks"></i> All Assignments</h3>
                </div>
                <?php foreach ($assignments as $assignment): ?>
                <div class="assignment-item" onclick="viewAssignment(<?php echo $assignment['id']; ?>)">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <strong><?php echo htmlspecialchars($assignment['title']); ?></strong><br>
                            <small><?php echo htmlspecialchars($assignment['course_code']); ?> - <?php echo htmlspecialchars($assignment['course_name']); ?></small><br>
                            <small>Due: <?php echo date('F j, Y g:i A', strtotime($assignment['due_date'])); ?></small>
                        </div>
                        <div>
                            <?php if ($assignment['submission_status']): ?>
                                <span class="btn-success" style="padding: 0.25rem 0.5rem; border-radius: 0.25rem;">Submitted</span>
                            <?php else: ?>
                                <button class="btn" onclick="event.stopPropagation(); submitAssignment(<?php echo $assignment['id']; ?>)">Submit</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div id="gradesSection" style="display: none;">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-chart-line"></i> My Grades</h3>
                </div>
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f8fafc;">
                            <th style="padding: 0.75rem; text-align: left;">Course</th>
                            <th style="padding: 0.75rem; text-align: left;">Code</th>
                            <th style="padding: 0.75rem; text-align: center;">Grade</th>
                            <th style="padding: 0.75rem; text-align: center;">Points</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grades as $grade): ?>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($grade['course_name']); ?></td>
                            <td style="padding: 0.75rem;"><?php echo htmlspecialchars($grade['course_code']); ?></td>
                            <td style="padding: 0.75rem; text-align: center; font-weight: bold; color: #667eea;"><?php echo $grade['grade']; ?></td>
                            <td style="padding: 0.75rem; text-align: center;"><?php echo $grade['grade_points'] ?: '-'; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div style="margin-top: 1rem; padding: 1rem; background: #f8fafc; border-radius: 0.5rem; text-align: center;">
                    <strong>Cumulative GPA: <?php echo $gpa; ?></strong> / 4.0
                </div>
            </div>
        </div>
        
        <div id="reportsSection" style="display: none;">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-file-alt"></i> My Reports</h3>
                </div>
                <?php foreach ($reports as $report): ?>
                <div class="course-item">
                    <strong><?php echo htmlspecialchars($report['title']); ?></strong>
                    <p style="margin-top: 0.3rem;"><?php echo htmlspecialchars(substr($report['content'], 0, 150)); ?></p>
                    <div style="display: flex; justify-content: space-between; margin-top: 0.5rem;">
                        <small><?php echo date('F j, Y', strtotime($report['generated_at'])); ?></small>
                        <?php if ($report['file_path']): ?>
                            <a href="uploads/reports/<?php echo $report['file_path']; ?>" download class="btn" style="padding: 0.25rem 0.5rem; font-size: 0.8rem;">Download</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div id="forumSection" style="display: none;">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-comments"></i> Discussion Forum</h3>
                    <button class="btn" onclick="showNewTopicModal()">+ New Topic</button>
                </div>
                <?php foreach ($forum_topics as $topic): ?>
                <div class="topic-item" style="padding: 1rem; border-bottom: 1px solid #e2e8f0; cursor: pointer;" onclick="viewTopic(<?php echo $topic['id']; ?>)">
                    <div style="display: flex; justify-content: space-between;">
                        <div>
                            <strong><?php echo htmlspecialchars($topic['title']); ?></strong><br>
                            <small>by <?php echo htmlspecialchars($topic['name']); ?> in <?php echo htmlspecialchars($topic['category_name']); ?></small>
                        </div>
                        <div style="text-align: right;">
                            <small><?php echo $topic['replies']; ?> replies</small>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <!-- Assignment Modal -->
    <div id="assignmentModal" class="modal">
        <div class="modal-content">
            <h3 id="assignmentTitle"></h3>
            <div id="assignmentDetails"></div>
            <form id="submissionForm" enctype="multipart/form-data">
                <input type="hidden" id="assignment_id" name="assignment_id">
                <div class="form-group" style="margin-top: 1rem;">
                    <label>Your Answer</label>
                    <textarea name="submission_text" rows="4" style="width: 100%; padding: 0.5rem;"></textarea>
                </div>
                <div class="form-group">
                    <label>Attach File (Optional)</label>
                    <input type="file" name="assignment_file">
                </div>
                <button type="submit" class="btn">Submit Assignment</button>
                <button type="button" class="btn btn-danger" onclick="closeModal()">Cancel</button>
            </form>
        </div>
    </div>
    
    <!-- Enroll Modal -->
    <div id="enrollModal" class="modal">
        <div class="modal-content">
            <h3>Enroll in New Course</h3>
            <form id="enrollForm">
                <div class="form-group">
                    <label>Select Course</label>
                    <select name="course_id" id="course_id" style="width: 100%; padding: 0.5rem;">
                        <option value="">Choose a course...</option>
                        <?php foreach ($available_courses as $course): ?>
                        <option value="<?php echo $course['id']; ?>">
                            <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?>
                            (Instructor: <?php echo htmlspecialchars($course['teacher_name']); ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn">Enroll</button>
                <button type="button" class="btn btn-danger" onclick="closeEnrollModal()">Cancel</button>
            </form>
        </div>
    </div>
    
    <!-- New Topic Modal -->
    <div id="topicModal" class="modal">
        <div class="modal-content">
            <h3>Create New Topic</h3>
            <form id="topicForm">
                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id" style="width: 100%; padding: 0.5rem;">
                        <option value="1">General Discussion</option>
                        <option value="2">Course Help</option>
                        <option value="3">Announcements</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" style="width: 100%; padding: 0.5rem;" required>
                </div>
                <div class="form-group">
                    <label>Content</label>
                    <textarea name="content" rows="4" style="width: 100%; padding: 0.5rem;" required></textarea>
                </div>
                <button type="submit" class="btn">Post Topic</button>
                <button type="button" class="btn btn-danger" onclick="closeTopicModal()">Cancel</button>
            </form>
        </div>
    </div>
    
    <script>
        function showSection(section) {
            document.getElementById('coursesSection').style.display = 'none';
            document.getElementById('assignmentsSection').style.display = 'none';
            document.getElementById('gradesSection').style.display = 'none';
            document.getElementById('reportsSection').style.display = 'none';
            document.getElementById('forumSection').style.display = 'none';
            document.getElementById(section + 'Section').style.display = 'block';
        }
        
        function viewAssignment(id) {
            fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=get_assignment&assignment_id=' + id
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('assignmentTitle').innerHTML = data.data.title;
                    document.getElementById('assignmentDetails').innerHTML = `
                        <p><strong>Course:</strong> ${data.data.course_name}</p>
                        <p><strong>Due Date:</strong> ${new Date(data.data.due_date).toLocaleString()}</p>
                        <p><strong>Points:</strong> ${data.data.total_points}</p>
                        <p>${data.data.description}</p>
                        ${data.data.file_path ? `<a href="uploads/assignments/${data.data.file_path}" download class="btn">Download Assignment File</a>` : ''}
                    `;
                    document.getElementById('assignment_id').value = id;
                    document.getElementById('assignmentModal').style.display = 'flex';
                }
            });
        }
        
        document.getElementById('submissionForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            formData.append('action', 'submit_assignment');
            
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const result = await response.json();
            
            if (result.success) {
                alert('Assignment submitted successfully!');
                location.reload();
            } else {
                alert(result.message);
            }
        });
        
        function showEnrollModal() {
            document.getElementById('enrollModal').style.display = 'flex';
        }
        
        document.getElementById('enrollForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            formData.append('action', 'enroll_course');
            
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const result = await response.json();
            
            if (result.success) {
                alert('Enrolled successfully!');
                location.reload();
            } else {
                alert(result.message);
            }
        });
        
        function showNewTopicModal() {
            document.getElementById('topicModal').style.display = 'flex';
        }
        
        document.getElementById('topicForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            formData.append('action', 'create_forum_topic');
            
            const response = await fetch('api.php', { method: 'POST', body: formData });
            const result = await response.json();
            
            if (result.success) {
                alert('Topic posted!');
                location.reload();
            } else {
                alert(result.message);
            }
        });
        
        function closeModal() { document.getElementById('assignmentModal').style.display = 'none'; }
        function closeEnrollModal() { document.getElementById('enrollModal').style.display = 'none'; }
        function closeTopicModal() { document.getElementById('topicModal').style.display = 'none'; }
        function viewTopic(id) { window.location.href = 'forum.php?topic=' + id; }
        function submitAssignment(id) { viewAssignment(id); }
    </script>
</body>
</html>