<?php
require_once 'config.php';
// If already logged in, redirect to appropriate dashboard
if (isLoggedIn()) {
    $role = $_SESSION['user_role'];
    switch($role) {
        case 'student': header('Location: student_dashboard.php'); break;
        case 'teacher': header('Location: teacher_dashboard.php'); break;
        case 'admin': header('Location: admin_dashboard.php'); break;
        case 'bursar': header('Location: bursar_dashboard.php'); break;
        default: header('Location: dashboard.php');
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Portal - Multi-Role Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            width: 100%;
            max-width: 1200px;
            display: flex;
            gap: 50px;
            flex-wrap: wrap;
            align-items: center;
        }
        .hero {
            flex: 1;
            color: white;
        }
        .hero h1 {
            font-size: 3rem;
            margin-bottom: 20px;
        }
        .hero p {
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 30px;
        }
        .role-cards {
            display: flex;
            gap: 20px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        .role-card {
            background: rgba(255,255,255,0.1);
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            flex: 1;
            cursor: pointer;
            transition: all 0.3s;
        }
        .role-card:hover, .role-card.active {
            background: rgba(255,255,255,0.2);
            transform: translateY(-5px);
        }
        .role-card i {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        .login-card {
            flex: 1;
            background: white;
            border-radius: 2rem;
            padding: 2rem;
            box-shadow: 0 25px 45px rgba(0,0,0,0.2);
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        .input-wrapper {
            display: flex;
            align-items: center;
            border: 1px solid #ddd;
            border-radius: 0.5rem;
            padding: 0.75rem;
            transition: all 0.3s;
        }
        .input-wrapper:focus-within {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102,126,234,0.1);
        }
        .input-wrapper i {
            color: #999;
            margin-right: 10px;
        }
        .input-wrapper input {
            border: none;
            outline: none;
            width: 100%;
            font-size: 1rem;
        }
        .btn {
            width: 100%;
            padding: 0.75rem;
            border: none;
            border-radius: 0.5rem;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s;
        }
        .btn:hover {
            transform: translateY(-2px);
        }
        .register-link {
            text-align: center;
            margin-top: 1rem;
        }
        .register-link a {
            color: #667eea;
            text-decoration: none;
        }
        .message {
            padding: 0.75rem;
            border-radius: 0.5rem;
            margin-bottom: 1rem;
            display: none;
        }
        .message.error {
            background: #fee;
            color: #c33;
            display: block;
        }
        .message.success {
            background: #efe;
            color: #3c3;
            display: block;
        }
        @media (max-width: 768px) {
            .hero h1 { font-size: 2rem; }
            .container { flex-direction: column; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="hero">
        <h1><i class="fas fa-graduation-cap"></i> Student Portal</h1>
        <p>Your complete academic management system. Login to access your personalized dashboard.</p>
        <div class="role-cards">
            <div class="role-card" data-role="student">
                <i class="fas fa-user-graduate"></i>
                <h3>Student</h3>
                <p>Access courses, assignments, and grades</p>
            </div>
            <div class="role-card" data-role="teacher">
                <i class="fas fa-chalkboard-user"></i>
                <h3>Teacher</h3>
                <p>Manage courses and grade students</p>
            </div>
            <div class="role-card" data-role="bursar">
                <i class="fas fa-coins"></i>
                <h3>Bursar</h3>
                <p>Manage payments and fees</p>
            </div>
            <div class="role-card" data-role="admin">
                <i class="fas fa-user-shield"></i>
                <h3>Admin</h3>
                <p>System administration</p>
            </div>
        </div>
    </div>
    <div class="login-card">
        <h2 id="formTitle">Student Login</h2>
        <div id="message" class="message"></div>
        <form id="loginForm">
            <div class="form-group">
                <label>Email Address</label>
                <div class="input-wrapper">
                    <i class="fas fa-envelope"></i>
                    <input type="email" id="email" required placeholder="Enter your email">
                </div>
            </div>
            <div class="form-group">
                <label>Password</label>
                <div class="input-wrapper">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="password" required placeholder="Enter your password">
                </div>
            </div>
            <input type="hidden" id="role" value="student">
            <button type="submit" class="btn">Login</button>
        </form>
        <div class="register-link">
            <p>Don't have an account? <a href="register.php">Register as Student</a></p>
            <p style="margin-top: 10px; font-size: 0.85rem; color: #666;">
                <i class="fas fa-info-circle"></i> Staff members are registered by admin only
            </p>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.role-card').forEach(card => {
    card.addEventListener('click', function() {
        document.querySelectorAll('.role-card').forEach(c => c.classList.remove('active'));
        this.classList.add('active');
        const role = this.dataset.role;
        document.getElementById('role').value = role;
        const titles = {
            student: 'Student Login',
            teacher: 'Teacher Login',
            bursar: 'Bursar Login',
            admin: 'Admin Login'
        };
        document.getElementById('formTitle').textContent = titles[role];
    });
});

document.getElementById('loginForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    const role = document.getElementById('role').value;
    const messageDiv = document.getElementById('message');
    
    const formData = new FormData();
    formData.append('action', 'login');
    formData.append('email', email);
    formData.append('password', password);
    formData.append('role', role);
    
    try {
        const response = await fetch('api.php', { method: 'POST', body: formData });
        const result = await response.json();
        
        if (result.success) {
            messageDiv.className = 'message success';
            messageDiv.textContent = result.message;
            setTimeout(() => {
                window.location.href = result.data.redirect;
            }, 1000);
        } else {
            messageDiv.className = 'message error';
            messageDiv.textContent = result.message;
        }
    } catch (error) {
        messageDiv.className = 'message error';
        messageDiv.textContent = 'Connection error. Please try again.';
    }
});
</script>
</body>
</html>