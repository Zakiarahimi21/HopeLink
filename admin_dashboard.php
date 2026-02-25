<?php
require_once('session.php');
requireRole('admin');
require_once('connect.php');

$msg = "";


if (isset($_POST['update_status'])) {
    $user_id = intval($_POST['user_id']);
    $status = $_POST['status'];
    $stmt = $conn->prepare("UPDATE users SET status=? WHERE id=?");
    $stmt->bind_param("si", $status, $user_id);
    $stmt->execute();
    $stmt->close();
    $msg = "✅ Status updated successfully.";
}

if (isset($_POST['delete_user'])) {
    $user_id = intval($_POST['user_id']);
    $stmt = $conn->prepare("DELETE FROM users WHERE id=? AND role!='admin'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
    $msg = "✅ User deleted successfully.";
}

if (isset($_POST['update_case'])) {
    $case_id = intval($_POST['case_id']);
    $status = $_POST['case_status'];
    $stmt = $conn->prepare("UPDATE cases SET status=? WHERE id=?");
    $stmt->bind_param("si", $status, $case_id);
    $stmt->execute();
    $stmt->close();
    $msg = "✅ Case updated.";
}


if (isset($_POST['approve_donation'])) {
    $donation_id = intval($_POST['donation_id']);
    $stmt = $conn->prepare("UPDATE donations SET status='approved' WHERE id=?");
    $stmt->bind_param("i", $donation_id);
    if ($stmt->execute()) {
        $msg = "✅ Donation approved successfully! Cause amount updated.";
    } else {
        $msg = "❌ Error approving donation.";
    }
    $stmt->close();
}

if (isset($_POST['reject_donation'])) {
    $donation_id = intval($_POST['donation_id']);
    $stmt = $conn->prepare("UPDATE donations SET status='rejected' WHERE id=?");
    $stmt->bind_param("i", $donation_id);
    if ($stmt->execute()) {
        $msg = "✅ Donation rejected!";
    } else {
        $msg = "❌ Error rejecting donation.";
    }
    $stmt->close();
}


if (isset($_POST['assign_donation'])) {
    $donation_id = intval($_POST['donation_id']);
    $case_id = intval($_POST['case_id']);
    
    
    $stmt = $conn->prepare("UPDATE donations SET case_id=?, status='assigned', updated_at=NOW() WHERE id=?");
    $stmt->bind_param("ii", $case_id, $donation_id);
    
    if ($stmt->execute()) {
        $msg = "✅ Donation assigned successfully! Case amount updated.";
    } else {
        $msg = "❌ Error assigning donation.";
    }
    $stmt->close();
}


$total_users = $conn->query("SELECT COUNT(*) AS count FROM users WHERE role!='admin'")->fetch_assoc()['count'];
$active_users = $conn->query("SELECT COUNT(*) AS count FROM users WHERE role!='admin' AND status='active'")->fetch_assoc()['count'];
$total_cases = $conn->query("SELECT COUNT(*) AS count FROM cases")->fetch_assoc()['count'];
$pending_cases = $conn->query("SELECT COUNT(*) AS count FROM cases WHERE status='pending'")->fetch_assoc()['count'];
$total_donations = $conn->query("SELECT COUNT(*) AS count FROM donations")->fetch_assoc()['count'];
$pending_donations = $conn->query("SELECT COUNT(*) AS count FROM donations WHERE status='pending'")->fetch_assoc()['count'];
$total_causes = $conn->query("SELECT COUNT(*) AS count FROM causes")->fetch_assoc()['count'];


$users_result = $conn->query("
    SELECT id, fullname, email, role, status, created_at 
    FROM users 
    WHERE role != 'admin' 
    ORDER BY created_at DESC 
    LIMIT 10
");


$cases_result = $conn->query("
    SELECT c.*, u.fullname AS receiver_name, ca.name as cause_name
    FROM cases c 
    JOIN users u ON c.receiver_id = u.id 
    JOIN causes ca ON c.cause_id = ca.id 
    ORDER BY c.created_at DESC 
    LIMIT 10
");


$pending_donations_result = $conn->query("
    SELECT d.*, u.fullname AS donor_name, ca.name as cause_name
    FROM donations d 
    JOIN users u ON d.donor_id = u.id 
    JOIN causes ca ON d.cause_id = ca.id 
    WHERE d.status = 'pending'
    ORDER BY d.created_at DESC 
    LIMIT 10
");


$approved_donations = $conn->query("
    SELECT d.*, u.fullname AS donor_name, ca.name as cause_name
    FROM donations d 
    JOIN users u ON d.donor_id = u.id 
    JOIN causes ca ON d.cause_id = ca.id 
    WHERE d.status = 'approved' AND d.case_id IS NULL
    ORDER BY d.created_at DESC 
    LIMIT 10
");


$approved_cases = $conn->query("
    SELECT c.*, u.fullname AS receiver_name, ca.name as cause_name
    FROM cases c 
    JOIN users u ON c.receiver_id = u.id 
    JOIN causes ca ON c.cause_id = ca.id 
    WHERE c.status = 'active' AND c.raised_amount < c.needed_amount
    ORDER BY c.created_at ASC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - HopeLink</title>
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

        .status-active {
            background: #d1fae5;
            color: #065f46;
        }

        .status-inactive {
            background: #fef3c7;
            color: #d97706;
        }

        .status-banned {
            background: #fee2e2;
            color: #dc2626;
        }

        .status-pending {
            background: #fef3c7;
            color: #d97706;
        }

        .status-approved, .status-active {
            background: #d1fae5;
            color: #065f46;
        }

        .status-rejected {
            background: #fee2e2;
            color: #dc2626;
        }

        .status-assigned {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-completed, .status-fulfilled {
            background: #dcfce7;
            color: #166534;
        }

        .action-form {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
        }

        .action-form select {
            padding: 6px 10px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 14px;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 14px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #0dab67, #0a8f50);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(13, 171, 103, 0.3);
        }

        .btn-danger {
            background: #ef4444;
            color: white;
        }

        .btn-danger:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }

        .btn-warning {
            background: #f59e0b;
            color: white;
        }

        .btn-warning:hover {
            background: #d97706;
            transform: translateY(-2px);
        }

        .assign-form {
            display: grid;
            grid-template-columns: 1fr 1fr auto;
            gap: 12px;
            align-items: end;
            margin-bottom: 20px;
        }

        .assign-form select {
            padding: 12px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        .assign-form select:focus {
            outline: none;
            border-color: #0dab67;
        }

        .progress-bar {
            height: 6px;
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
            .assign-form {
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
            .action-form {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>

<div class="navbar">
    <div class="logo"><a href="index.php" aria-label="HopeLink Home">
        <img src="images\Icon1.png" alt="HopeLink">
    </div>
    <div class="nav-right">
        <div class="user-info">
            <i class="fas fa-user-shield"></i>
            <?= htmlspecialchars($_SESSION['user']) ?> (Admin)
        </div>
        <a href="logout.php">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>
</div>

<div class="sidebar">
    <a href="#users" class="active">
        <i class="fas fa-users"></i>
        <span>Manage Users</span>
    </a>
    <a href="#cases">
        <i class="fas fa-list-alt"></i>
        <span>Manage Cases</span>
    </a>
    <a href="#donations">
        <i class="fas fa-donate"></i>
        <span>Approve Donations</span>
    </a>
    <a href="#assign">
        <i class="fas fa-handshake"></i>
        <span>Assign Donations</span>
    </a>
</div>

<div class="container">
    <?php if ($msg): ?>
        <div class="msg"><?= $msg ?></div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card">
            <i class="fas fa-users"></i>
            <h3>Total Users</h3>
            <div class="number"><?= $total_users ?></div>
        </div>
        <div class="stat-card">
            <i class="fas fa-user-check"></i>
            <h3>Active Users</h3>
            <div class="number"><?= $active_users ?></div>
        </div>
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
            <i class="fas fa-donate"></i>
            <h3>Total Donations</h3>
            <div class="number"><?= $total_donations ?></div>
        </div>
        <div class="stat-card">
            <i class="fas fa-hourglass-half"></i>
            <h3>Pending Donations</h3>
            <div class="number"><?= $pending_donations ?></div>
        </div>
    </div>

    
    <div class="section" id="users">
        <h2 class="section-title">
            <i class="fas fa-users"></i> Manage Users
        </h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = $users_result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $user['id'] ?></td>
                        <td><?= htmlspecialchars($user['fullname']) ?></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td><?= ucfirst($user['role']) ?></td>
                        <td>
                            <span class="status-badge status-<?= $user['status'] ?>">
                                <?= ucfirst($user['status']) ?>
                            </span>
                        </td>
                        <td><?= date('M j, Y', strtotime($user['created_at'])) ?></td>
                        <td>
                            <form method="POST" class="action-form">
                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                <select name="status">
                                    <option value="active" <?= $user['status']=='active'?'selected':'' ?>>Active</option>
                                    <option value="inactive" <?= $user['status']=='inactive'?'selected':'' ?>>Inactive</option>
                                    <option value="banned" <?= $user['status']=='banned'?'selected':'' ?>>Banned</option>
                                </select>
                                <button type="submit" name="update_status" class="btn btn-primary">
                                    <i class="fas fa-sync-alt"></i> Update
                                </button>
                                <?php if ($user['role'] != 'admin'): ?>
                                <button type="submit" name="delete_user" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this user?')">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                                <?php endif; ?>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>


    <div class="section" id="cases">
        <h2 class="section-title">
            <i class="fas fa-list-alt"></i> Manage Cases
        </h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Receiver</th>
                        <th>Cause</th>
                        <th>Title</th>
                        <th>Amount</th>
                        <th>Progress</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($case = $cases_result->fetch_assoc()): 
                        $progress = $case['needed_amount'] > 0 ? ($case['raised_amount'] / $case['needed_amount']) * 100 : 0;
                    ?>
                    <tr>
                        <td><?= $case['id'] ?></td>
                        <td><?= htmlspecialchars($case['receiver_name']) ?></td>
                        <td><?= htmlspecialchars($case['cause_name']) ?></td>
                        <td><?= htmlspecialchars($case['title']) ?></td>
                        <td>$<?= number_format($case['raised_amount'], 2) ?> / $<?= number_format($case['needed_amount'], 2) ?></td>
                        <td>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?= min($progress, 100) ?>%"></div>
                            </div>
                            <small><?= number_format($progress, 1) ?>%</small>
                        </td>
                        <td>
                            <span class="status-badge status-<?= $case['status'] ?>">
                                <?= ucfirst($case['status']) ?>
                            </span>
                        </td>
                        <td><?= date('M j, Y', strtotime($case['created_at'])) ?></td>
                        <td>
                            <form method="POST" class="action-form">
                                <input type="hidden" name="case_id" value="<?= $case['id'] ?>">
                                <select name="case_status">
                                    <option value="pending" <?= $case['status']=='pending'?'selected':'' ?>>Pending</option>
                                    <option value="active" <?= $case['status']=='active'?'selected':'' ?>>Active</option>
                                    <option value="fulfilled" <?= $case['status']=='fulfilled'?'selected':'' ?>>Fulfilled</option>
                                    <option value="rejected" <?= $case['status']=='rejected'?'selected':'' ?>>Rejected</option>
                                </select>
                                <button type="submit" name="update_case" class="btn btn-primary">
                                    <i class="fas fa-sync-alt"></i> Update
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    
    <div class="section" id="donations">
        <h2 class="section-title">
            <i class="fas fa-donate"></i> Approve Donations
        </h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Donor</th>
                        <th>Cause</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($donation = $pending_donations_result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $donation['id'] ?></td>
                        <td><?= htmlspecialchars($donation['donor_name']) ?></td>
                        <td><?= htmlspecialchars($donation['cause_name']) ?></td>
                        <td>$<?= number_format($donation['amount'], 2) ?></td>
                        <td>
                            <span class="status-badge status-<?= $donation['status'] ?>">
                                <?= ucfirst($donation['status']) ?>
                            </span>
                        </td>
                        <td><?= date('M j, Y', strtotime($donation['created_at'])) ?></td>
                        <td>
                            <form method="POST" class="action-form">
                                <input type="hidden" name="donation_id" value="<?= $donation['id'] ?>">
                                <button type="submit" name="approve_donation" class="btn btn-primary">
                                    <i class="fas fa-check"></i> Approve
                                </button>
                                <button type="submit" name="reject_donation" class="btn btn-danger" onclick="return confirm('Are you sure you want to reject this donation?')">
                                    <i class="fas fa-times"></i> Reject
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    
    <div class="section" id="assign">
        <h2 class="section-title">
            <i class="fas fa-handshake"></i> Assign Donations to Cases
        </h2>
        
        <form method="POST" class="assign-form">
            <select name="donation_id" required>
                <option value="">Select Approved Donation</option>
                <?php while ($donation = $approved_donations->fetch_assoc()): ?>
                <option value="<?= $donation['id'] ?>">
                    Donation #<?= $donation['id'] ?> - $<?= number_format($donation['amount'], 2) ?> 
                    (<?= htmlspecialchars($donation['donor_name']) ?> - <?= htmlspecialchars($donation['cause_name']) ?>)
                </option>
                <?php endwhile; ?>
            </select>
            
            <select name="case_id" required>
                <option value="">Select Active Case</option>
                <?php while ($case = $approved_cases->fetch_assoc()): ?>
                <option value="<?= $case['id'] ?>">
                    Case #<?= $case['id'] ?> - <?= htmlspecialchars($case['title']) ?> 
                    (<?= htmlspecialchars($case['receiver_name']) ?> - <?= htmlspecialchars($case['cause_name']) ?>)
                </option>
                <?php endwhile; ?>
            </select>
            
            <button type="submit" name="assign_donation" class="btn btn-primary">
                <i class="fas fa-handshake"></i> Assign Donation
            </button>
        </form>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Donor</th>
                        <th>Cause</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Created At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    
                    $approved_donations->data_seek(0);
                    while ($donation = $approved_donations->fetch_assoc()): 
                    ?>
                    <tr>
                        <td><?= $donation['id'] ?></td>
                        <td><?= htmlspecialchars($donation['donor_name']) ?></td>
                        <td><?= htmlspecialchars($donation['cause_name']) ?></td>
                        <td>$<?= number_format($donation['amount'], 2) ?></td>
                        <td>
                            <span class="status-badge status-<?= $donation['status'] ?>">
                                <?= ucfirst($donation['status']) ?>
                            </span>
                        </td>
                        <td><?= date('M j, Y', strtotime($donation['created_at'])) ?></td>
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