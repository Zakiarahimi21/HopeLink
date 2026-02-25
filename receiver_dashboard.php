<?php
require_once('session.php');
requireRole('receiver');
require_once('connect.php');

$msg = "";


if (isset($_POST['submit_case'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $cause_id = intval($_POST['cause_id']);
    $needed_amount = floatval($_POST['needed_amount']);
    $urgency = $_POST['urgency'];
    $receiver_id = $_SESSION['user_id'];

    if (empty($title) || empty($description) || empty($cause_id) || empty($needed_amount)) {
        $msg = "⚠️ All fields are required.";
    } else {
        $stmt = $conn->prepare("INSERT INTO cases (receiver_id, cause_id, title, description, needed_amount, urgency, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())");
        $stmt->bind_param("iissds", $receiver_id, $cause_id, $title, $description, $needed_amount, $urgency);
        
        if ($stmt->execute()) {
            $msg = "✅ Case submitted successfully! Waiting for admin approval.";
        } else {
            $msg = "❌ Error submitting case.";
        }
        $stmt->close();
    }
}


$causes_result = $conn->query("SELECT id, name FROM causes WHERE status='active' ORDER BY name");


$receiver_id = $_SESSION['user_id'];
$cases_result = $conn->query("
    SELECT c.*, ca.name as cause_name, 
           DATE_FORMAT(c.created_at, '%Y-%m-%d %H:%i:%s') AS created_at_formatted
    FROM cases c 
    JOIN causes ca ON c.cause_id = ca.id 
    WHERE c.receiver_id = $receiver_id 
    ORDER BY c.created_at DESC 
    LIMIT 10
");


$assigned_result = $conn->query("
    SELECT d.*, u.fullname AS donor_name, cs.title as case_title, ca.name as cause_name,
           DATE_FORMAT(d.updated_at, '%Y-%m-%d %H:%i:%s') AS assigned_at
    FROM donations d 
    JOIN users u ON d.donor_id = u.id 
    JOIN cases cs ON d.case_id = cs.id 
    JOIN causes ca ON cs.cause_id = ca.id 
    WHERE cs.receiver_id = $receiver_id AND d.status = 'assigned'
    ORDER BY d.updated_at DESC 
    LIMIT 10
");


$total_cases = $conn->query("SELECT COUNT(*) AS count FROM cases WHERE receiver_id=$receiver_id")->fetch_assoc()['count'];
$pending_cases = $conn->query("SELECT COUNT(*) AS count FROM cases WHERE receiver_id=$receiver_id AND status='pending'")->fetch_assoc()['count'];
$active_cases = $conn->query("SELECT COUNT(*) AS count FROM cases WHERE receiver_id=$receiver_id AND status='active'")->fetch_assoc()['count'];
$fulfilled_cases = $conn->query("SELECT COUNT(*) AS count FROM cases WHERE receiver_id=$receiver_id AND status='fulfilled'")->fetch_assoc()['count'];
$total_raised = $conn->query("SELECT COALESCE(SUM(raised_amount), 0) AS total FROM cases WHERE receiver_id=$receiver_id")->fetch_assoc()['total'];
$total_assigned = $conn->query("SELECT COUNT(*) AS count FROM donations d JOIN cases c ON d.case_id = c.id WHERE c.receiver_id=$receiver_id AND d.status='assigned'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receiver Dashboard - HopeLink</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Poppins", sans-serif;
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

        .navbar .logo img {
            height: 45px;
        }

        .navbar .nav-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .navbar .nav-right .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #0dab67;
            font-weight: 500;
        }

        .navbar .nav-right a {
            color: #0dab67;
            text-decoration: none;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .navbar .nav-right a:hover {
            background: #f0fdf4;
        }

        .sidebar {
            position: fixed;
            top: 70px;
            left: 0;
            width: 260px;
            height: calc(100% - 70px);
            background: linear-gradient(180deg, #0dab67 0%, #0a8f50 100%);
            padding: 30px 0;
            border-top-right-radius: 20px;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.1);
        }

        .sidebar a {
            color: #fff;
            text-decoration: none;
            padding: 12px 30px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: rgba(255, 255, 255, 0.15);
            border-left-color: #fff;
        }

        .sidebar a i {
            width: 20px;
            text-align: center;
        }

        .container {
            margin-left: 260px;
            padding: 100px 40px 40px;
            max-width: 1400px;
        }

        .msg {
            padding: 15px 20px;
            background: #d1fae5;
            border-radius: 12px;
            margin-bottom: 30px;
            border-left: 4px solid #0dab67;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: linear-gradient(135deg, #fff 0%, #f8fafc 100%);
            padding: 20px;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
            border: 1px solid #e2e8f0;
            text-align: center;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card i {
            font-size: 28px;
            color: #0dab67;
            margin-bottom: 10px;
        }

        .stat-card h3 {
            color: #64748b;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .stat-card .number {
            color: #0f172a;
            font-size: 24px;
            font-weight: 700;
        }

        .section {
            background: #fff;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 4px 25px rgba(0, 0, 0, 0.06);
            border: 1px solid #f1f5f9;
        }

        .section-title {
            color: #0dab67;
            font-size: 22px;
            font-weight: 600;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .section-title i {
            font-size: 20px;
        }

        .case-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            font-weight: 600;
            color: #475569;
            font-size: 14px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 16px;
            transition: border-color 0.3s;
            font-family: "Poppins", sans-serif;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #0dab67;
        }

        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 16px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #0dab67, #0a8f50);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(13, 171, 103, 0.3);
        }

        .table-container {
            overflow-x: auto;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
        }

        th {
            background: #f8fafc;
            padding: 16px 20px;
            text-align: left;
            font-weight: 600;
            color: #475569;
            border-bottom: 1px solid #e2e8f0;
        }

        td {
            padding: 16px 20px;
            border-bottom: 1px solid #f1f5f9;
        }

        tr:hover {
            background: #f8fafc;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-pending {
            background: #fef3c7;
            color: #d97706;
        }

        .status-active {
            background: #d1fae5;
            color: #065f46;
        }

        .status-fulfilled {
            background: #dcfce7;
            color: #166534;
        }

        .status-rejected {
            background: #fee2e2;
            color: #dc2626;
        }

        .urgency-badge {
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
        }

        .urgency-low {
            background: #d1fae5;
            color: #065f46;
        }

        .urgency-medium {
            background: #fef3c7;
            color: #d97706;
        }

        .urgency-high {
            background: #fee2e2;
            color: #dc2626;
        }

        .progress-bar {
            height: 8px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            margin-top: 4px;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #0dab67, #0a8f50);
            border-radius: 10px;
        }

        .amount {
            font-weight: 600;
            color: #0f172a;
        }

        .date {
            color: #64748b;
            font-size: 14px;
        }

        @media (max-width: 1024px) {
            .sidebar {
                width: 80px;
            }
            .sidebar a span {
                display: none;
            }
            .sidebar a i {
                margin-right: 0;
                font-size: 18px;
            }
            .container {
                margin-left: 80px;
                padding: 100px 20px 20px;
            }
            .case-form {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
                display: flex;
                border-radius: 0;
            }
            .sidebar a {
                flex: 1;
                justify-content: center;
            }
            .container {
                margin-left: 0;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>

<div class="navbar">
    <div class="logo">
        <a href="index.php" aria-label="HopeLink Home">
        <img src="images\Icon1.png" alt="HopeLink">
    </div>
    <div class="nav-right">
        <div class="user-info">
            <i class="fas fa-user-circle"></i>
            <?= htmlspecialchars($_SESSION['user']) ?>
        </div>
        <a href="logout.php">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>

<div class="sidebar">
    <a href="#create-case" class="active">
        <i class="fas fa-plus-circle"></i>
        <span>Create Case</span>
    </a>
    <a href="#my-cases">
        <i class="fas fa-list-alt"></i>
        <span>My Cases</span>
    </a>
    <a href="#assigned-donations">
        <i class="fas fa-handshake"></i>
        <span>Assigned Donations</span>
    </a>
</div>

<div class="container">
    <?php if ($msg): ?>
        <div class="msg"><?= $msg ?></div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card">
            <i class="fas fa-list-alt"></i>
            <h3>Total Cases</h3>
            <div class="number"><?= $total_cases ?></div>
        </div>
        <div class="stat-card">
            <i class="fas fa-clock"></i>
            <h3>Pending Cases</h3>
            <div class="number"><?= $pending_cases ?></div>
        </div>
        <div class="stat-card">
            <i class="fas fa-check-circle"></i>
            <h3>Active Cases</h3>
            <div class="number"><?= $active_cases ?></div>
        </div>
        <div class="stat-card">
            <i class="fas fa-trophy"></i>
            <h3>Fulfilled Cases</h3>
            <div class="number"><?= $fulfilled_cases ?></div>
        </div>
        <div class="stat-card">
            <i class="fas fa-hand-holding-usd"></i>
            <h3>Total Raised</h3>
            <div class="number">$<?= number_format($total_raised, 2) ?></div>
        </div>
        <div class="stat-card">
            <i class="fas fa-donate"></i>
            <h3>Assigned Donations</h3>
            <div class="number"><?= $total_assigned ?></div>
        </div>
    </div>

    
    <div class="section" id="create-case">
        <h2 class="section-title">
            <i class="fas fa-plus-circle"></i> Create New Case
        </h2>
        <form method="POST">
            <div class="case-form">
                <div class="form-group">
                    <label for="title">Case Title *</label>
                    <input type="text" id="title" name="title" placeholder="e.g., School Fees for Orphan Children" required>
                </div>
                
                <div class="form-group">
                    <label for="cause_id">Cause *</label>
                    <select id="cause_id" name="cause_id" required>
                        <option value="">Select a Cause</option>
                        <?php while ($cause = $causes_result->fetch_assoc()): ?>
                        <option value="<?= $cause['id'] ?>"><?= htmlspecialchars($cause['name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="needed_amount">Amount Needed ($) *</label>
                    <input type="number" id="needed_amount" name="needed_amount" min="1" step="0.01" placeholder="e.g., 5000.00" required>
                </div>
                
                <div class="form-group">
                    <label for="urgency">Urgency Level *</label>
                    <select id="urgency" name="urgency" required>
                        <option value="low">Low</option>
                        <option value="medium" selected>Medium</option>
                        <option value="high">High</option>
                    </select>
                </div>
                
                <div class="form-group full-width">
                    <label for="description">Your Story & Needs *</label>
                    <textarea id="description" name="description" placeholder="Tell your story and explain what you need help with. Be specific about how the funds will be used..." required></textarea>
                </div>
            </div>
            
            <button type="submit" name="submit_case" class="btn btn-primary">
                <i class="fas fa-paper-plane"></i> Submit Case for Approval
            </button>
        </form>
    </div>

    
    <div class="section" id="my-cases">
        <h2 class="section-title">
            <i class="fas fa-list-alt"></i> My Cases
        </h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Cause</th>
                        <th>Amount Needed</th>
                        <th>Progress</th>
                        <th>Urgency</th>
                        <th>Status</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($case = $cases_result->fetch_assoc()): 
                        $progress = $case['needed_amount'] > 0 ? ($case['raised_amount'] / $case['needed_amount']) * 100 : 0;
                    ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($case['title']) ?></strong>
                            <div style="font-size: 12px; color: #64748b; margin-top: 4px;">
                                <?= htmlspecialchars(substr($case['description'], 0, 100)) ?>...
                            </div>
                        </td>
                        <td><?= htmlspecialchars($case['cause_name']) ?></td>
                        <td class="amount">
                            $<?= number_format($case['raised_amount'], 2) ?> / $<?= number_format($case['needed_amount'], 2) ?>
                        </td>
                        <td>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?= min($progress, 100) ?>%"></div>
                            </div>
                            <small><?= number_format($progress, 1) ?>%</small>
                        </td>
                        <td>
                            <span class="urgency-badge urgency-<?= $case['urgency'] ?>">
                                <?= ucfirst($case['urgency']) ?>
                            </span>
                        </td>
                        <td>
                            <span class="status-badge status-<?= $case['status'] ?>">
                                <?= ucfirst($case['status']) ?>
                            </span>
                        </td>
                        <td class="date"><?= date('M j, Y', strtotime($case['created_at_formatted'])) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    
    <div class="section" id="assigned-donations">
        <h2 class="section-title">
            <i class="fas fa-handshake"></i> Assigned Donations
        </h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Case</th>
                        <th>Cause</th>
                        <th>Donor</th>
                        <th>Amount</th>
                        <th>Assigned Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($assigned = $assigned_result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($assigned['case_title']) ?></td>
                        <td><?= htmlspecialchars($assigned['cause_name']) ?></td>
                        <td><?= htmlspecialchars($assigned['donor_name']) ?></td>
                        <td class="amount">$<?= number_format($assigned['amount'], 2) ?></td>
                        <td class="date"><?= date('M j, Y', strtotime($assigned['assigned_at'])) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>

document.querySelectorAll('.sidebar a').forEach(link => {
    link.addEventListener('click', function(e) {
        e.preventDefault();
        const targetId = this.getAttribute('href').substring(1);
        const targetElement = document.getElementById(targetId);
        if (targetElement) {
            targetElement.scrollIntoView({ 
                behavior: 'smooth', 
                block: 'start' 
            });
        }
    });
});


window.addEventListener('scroll', function() {
    const sections = document.querySelectorAll('.section');
    const sidebarLinks = document.querySelectorAll('.sidebar a');
    
    let currentSection = '';
    sections.forEach(section => {
        const sectionTop = section.offsetTop - 100;
        if (window.scrollY >= sectionTop) {
            currentSection = section.getAttribute('id');
        }
    });

    sidebarLinks.forEach(link => {
        link.classList.remove('active');
        if (link.getAttribute('href').substring(1) === currentSection) {
            link.classList.add('active');
        }
    });
});
</script>

</body>
</html>