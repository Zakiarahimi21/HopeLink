<?php
session_start();
require_once('connect.php');

$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $action = $_POST['action'] ?? 'login';

    if ($action === 'signup') {
        $fullname = trim($_POST['fullname']);
        $role = trim($_POST['role']);

        if (empty($fullname) || empty($email) || empty($password)) {
            $msg = "⚠️ All fields are required.";
        } else {
            $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $check->bind_param("s", $email);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $msg = "⚠️ Email already exists. Please log in.";
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (fullname, email, password, role, status) VALUES (?, ?, ?, ?, 'active')");
                $stmt->bind_param("ssss", $fullname, $email, $hashed, $role);

                if ($stmt->execute()) {
                    $msg = "✅ Account created successfully! Please log in.";
                } else {
                    $msg = "❌ Error creating account.";
                }
                $stmt->close();
            }
            $check->close();
        }
    } else {
        $stmt = $conn->prepare("SELECT id, fullname, password, role, status FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();

            if ($user['status'] !== 'active') {
                $msg = "⚠️ Your account is not active. contact Admin";
            } elseif (password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user'] = $user['fullname'];
                $_SESSION['role'] = $user['role'];

                
                if ($user['role'] === 'donor') {
                    header("Location: donor_dashboard.php");
                } elseif ($user['role'] === 'receiver') {
                    header("Location: receiver_dashboard.php");
                } elseif ($user['role'] === 'admin') {
                    header("Location: admin_dashboard.php");
                } else {
                    header("Location: index.php");
                }
                exit;
            } else {
                $msg = "❌ Wrong password!";
            }
        } else {
            $msg = "⚠️ No account found. Please create one.";
        }
        $stmt->close();
    }
}

if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>HopeLink - Login</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', sans-serif;
    background: #f8fafc;
    color: #1e293b;
    line-height: 1.6;
}

.navbar {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    height: 70px;
    background: #fff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 40px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    z-index: 1000;
}

.logo img {
    height: 45px;
}

.nav-links a {
    text-decoration: none;
    margin-left: 25px;
    color: #1e293b;
    font-weight: 500;
    transition: color 0.3s;
}

.nav-links a:hover {
    color: #0dab67;
}

.container {
    display: flex;
    min-height: 100vh;
    margin-top: 70px;
}

.sidebar {
    flex: 1;
    background: linear-gradient(135deg, #0dab67 0%, #0a8f50 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px;
    color: white;
    position: relative;
    overflow: hidden;
}

.sidebar-content {
    text-align: center;
    max-width: 500px;
    animation: fadeInUp 1s ease-out;
}

.sidebar-content h1 {
    font-size: 3rem;
    font-weight: 700;
    margin-bottom: 20px;
    line-height: 1.2;
}

.sidebar-content p {
    font-size: 1.3rem;
    opacity: 0.9;
    line-height: 1.6;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.form-section {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px;
}

.form-container {
    background: #fff;
    padding: 40px;
    border-radius: 20px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
    width: 100%;
    max-width: 400px;
    animation: fadeInRight 1s ease-out;
}

@keyframes fadeInRight {
    from {
        opacity: 0;
        transform: translateX(30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.form-container h2 {
    color: #0dab67;
    font-size: 1.8rem;
    font-weight: 600;
    margin-bottom: 30px;
    text-align: center;
}

.input-group {
    margin-bottom: 20px;
}

.input-group label {
    display: block;
    margin-bottom: 8px;
    color: #475569;
    font-weight: 500;
    font-size: 0.9rem;
}

.input-group input,
.input-group select {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    font-size: 1rem;
    transition: all 0.3s;
    background: #fff;
}

.input-group input:focus,
.input-group select:focus {
    outline: none;
    border-color: #0dab67;
    box-shadow: 0 0 0 3px rgba(13, 171, 103, 0.1);
}

.btn {
    width: 100%;
    padding: 14px;
    background: linear-gradient(135deg, #0dab67, #0a8f50);
    color: white;
    border: none;
    border-radius: 12px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s;
    margin-top: 10px;
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(13, 171, 103, 0.3);
}

.toggle {
    text-align: center;
    margin-top: 20px;
    color: #64748b;
}

.toggle a {
    color: #0dab67;
    text-decoration: none;
    font-weight: 500;
    cursor: pointer;
}

.toggle a:hover {
    text-decoration: underline;
}

.msg {
    padding: 12px 16px;
    border-radius: 12px;
    margin-top: 20px;
    font-size: 0.9rem;
    text-align: center;
}

.msg.success {
    background: #d1fae5;
    color: #065f46;
    border: 1px solid #a7f3d0;
}

.msg.error {
    background: #fee2e2;
    color: #dc2626;
    border: 1px solid #fecaca;
}

.msg.warning {
    background: #fef3c7;
    color: #d97706;
    border: 1px solid #fde68a;
}

.signup-fields {
    display: none;
}

.welcome-section {
    text-align: center;
    padding: 60px 20px;
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
    max-width: 500px;
    margin: 100px auto;
}

.welcome-section h2 {
    color: #0dab67;
    margin-bottom: 15px;
}

.welcome-section .btn {
    width: auto;
    padding: 12px 30px;
    margin-top: 20px;
}

@media (max-width: 768px) {
    .container {
        flex-direction: column;
    }
    
    .sidebar {
        padding: 60px 20px;
    }
    
    .sidebar-content h1 {
        font-size: 2.5rem;
    }
    
    .sidebar-content p {
        font-size: 1.1rem;
    }
    
    .form-section {
        padding: 40px 20px;
    }
    
    .form-container {
        padding: 30px 20px;
    }
    
    .navbar {
        padding: 0 20px;
    }
    
    .nav-links a {
        margin-left: 15px;
        font-size: 0.9rem;
    }
}
</style>
<script>
function toggleSignup() {
    const signupFields = document.querySelectorAll('.signup-fields');
    const action = document.getElementById('action');
    const toggleText = document.getElementById('toggleText');
    const title = document.getElementById('formTitle');
    const submitBtn = document.querySelector('button[type="submit"]');
    
    if(signupFields[0].style.display === 'none' || signupFields[0].style.display === ''){
        
        signupFields.forEach(field => {
            field.style.display = 'block';
        });
        action.value = 'signup';
        toggleText.innerHTML = 'Already have an account? <a onclick="toggleSignup()">Log in</a>';
        title.innerText = 'Create Account';
        submitBtn.innerText = 'Sign Up';
    } else {
        
        signupFields.forEach(field => {
            field.style.display = 'none';
        });
        action.value = 'login';
        toggleText.innerHTML = 'Don\'t have an account? <a onclick="toggleSignup()">Create one</a>';
        title.innerText = 'Welcome Back';
        submitBtn.innerText = 'Login';
    }
}


document.addEventListener('DOMContentLoaded', function() {
    const msgDiv = document.querySelector('.msg');
    if (msgDiv) {
        const msgText = msgDiv.textContent;
        if (msgText.includes('✅')) {
            msgDiv.className = 'msg success';
        } else if (msgText.includes('❌')) {
            msgDiv.className = 'msg error';
        } else if (msgText.includes('⚠️')) {
            msgDiv.className = 'msg warning';
        }
    }
});
</script>
</head>
<body>

<div class="navbar">
    <div class="logo">
        <a href="index.php" aria-label="HopeLink Home"><img src="images\Icon1.png" alt="HopeLink">
    </div>
    <div class="nav-links">
        <a href="index.php">Home</a>
        <a href="Causes.php">Causes</a>
    </div>
</div>

<?php if(!isset($_SESSION['user'])): ?>
<div class="container">
    <div class="sidebar">
        <div class="sidebar-content">
            <h1>Join HopeLink</h1>
            <p>Be part of a community that makes a difference. Your support can change lives.</p>
        </div>
    </div>

    <div class="form-section">
        <div class="form-container">
            <h2 id="formTitle">Welcome Back</h2>
            
            <form method="POST">
                <input type="hidden" name="action" id="action" value="login">

                <div class="signup-fields">
                    <div class="input-group">
                        <label for="fullname">Full Name</label>
                        <input type="text" id="fullname" name="fullname" placeholder="Enter your full name">
                    </div>
                </div>

                <div class="input-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="Enter your email" required>
                </div>

                <div class="input-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                </div>

                <div class="signup-fields">
                    <div class="input-group">
                        <label for="role">I want to</label>
                        <select id="role" name="role">
                            <option value="">Select Role</option>
                            <option value="donor">Donate to Causes</option>
                            <option value="receiver">Receive Support</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn">Login</button>
                
                <div class="toggle" id="toggleText">
                    Don't have an account? <a onclick="toggleSignup()">Create one</a>
                </div>

                <?php if ($msg): ?>
                    <div class="msg"><?= $msg ?></div>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>
<?php else: ?>
<div class="welcome-section">
    <h2>Welcome, <?= htmlspecialchars($_SESSION['user']) ?>!</h2>
    <p>You are logged in as <b><?= htmlspecialchars($_SESSION['role']) ?></b></p>
    <a href="?logout=1" class="btn">Logout</a>
</div>
<?php endif; ?>

</body>
</html>