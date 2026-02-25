<?php
require_once('session.php');
requireRole('donor');
require_once('connect.php');

$msg = "";


if (isset($_POST['make_donation'])) {
    $amount = floatval($_POST['amount']);
    $cause_id = intval($_POST['cause_id']);
    $donor_id = $_SESSION['user_id'];
    
    
    $stmt = $conn->prepare("INSERT INTO donations (donor_id, cause_id, amount, status, created_at) VALUES (?, ?, ?, 'pending', NOW())");
    $stmt->bind_param("iid", $donor_id, $cause_id, $amount);
    
    if ($stmt->execute()) {
        $msg = "✅ Donation of $" . number_format($amount, 2) . " submitted! Waiting for admin approval.";
    } else {
        $msg = "❌ Error submitting donation.";
    }
    $stmt->close();
}


$new_causes = [
    ['Animal Welfare', 'Support animal shelters, rescue operations, and wildlife conservation', 40000.00, 0],
    ['Natural Disaster', 'Emergency relief for victims of earthquakes, floods, and other natural disasters', 100000.00, 0]
];

foreach ($new_causes as $cause) {
    $check = $conn->prepare("SELECT id FROM causes WHERE name = ?");
    $check->bind_param("s", $cause[0]);
    $check->execute();
    $check->store_result();
    
    if ($check->num_rows == 0) {
        $stmt = $conn->prepare("INSERT INTO causes (name, description, target_amount, current_amount, status) VALUES (?, ?, ?, ?, 'active')");
        $stmt->bind_param("ssdd", $cause[0], $cause[1], $cause[2], $cause[3]);
        $stmt->execute();
        $stmt->close();
    }
    $check->close();
}


$causes_result = $conn->query("SELECT * FROM causes WHERE status='active' ORDER BY name");


$donor_id = $_SESSION['user_id'];
$donations_result = $conn->query("
    SELECT 
        d.*, 
        c.name as cause_name, 
        c.image_url,
        DATE_FORMAT(d.created_at, '%Y-%m-%d %H:%i:%s') AS created_at_formatted
    FROM donations d 
    JOIN causes c ON d.cause_id = c.id 
    WHERE d.donor_id = $donor_id 
    ORDER BY d.created_at DESC 
    LIMIT 10
");


$assigned_result = $conn->query("
    SELECT 
        d.*, 
        c.name as cause_name, 
        cs.title as case_title, 
        u.fullname as receiver_name,
        DATE_FORMAT(d.updated_at, '%Y-%m-%d %H:%i:%s') AS assigned_at
    FROM donations d 
    JOIN causes c ON d.cause_id = c.id 
    LEFT JOIN cases cs ON d.case_id = cs.id 
    LEFT JOIN users u ON cs.receiver_id = u.id 
    WHERE d.donor_id = $donor_id AND d.status = 'assigned'
    ORDER BY d.updated_at DESC 
    LIMIT 10
");


$total_donated = $conn->query("
    SELECT COALESCE(SUM(amount), 0) as total 
    FROM donations 
    WHERE donor_id = $donor_id AND status IN ('approved', 'assigned', 'completed')
")->fetch_assoc()['total'];

$pending_amount = $conn->query("
    SELECT COALESCE(SUM(amount), 0) as total 
    FROM donations 
    WHERE donor_id = $donor_id AND status = 'pending'
")->fetch_assoc()['total'];

$total_donations_count = $conn->query("
    SELECT COUNT(*) as count 
    FROM donations 
    WHERE donor_id = $donor_id
")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donor Dashboard - HopeLink</title>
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
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: linear-gradient(135deg, #fff 0%, #f8fafc 100%);
            padding: 24px;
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
            font-size: 32px;
            color: #0dab67;
            margin-bottom: 12px;
        }

        .stat-card h3 {
            color: #64748b;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .stat-card .number {
            color: #0f172a;
            font-size: 28px;
            font-weight: 700;
        }

        .section {
            background: #fff;
            border-radius: 20px;
            padding: 32px;
            margin-bottom: 32px;
            box-shadow: 0 4px 25px rgba(0, 0, 0, 0.06);
            border: 1px solid #f1f5f9;
        }

        .section-title {
            color: #0dab67;
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .section-title i {
            font-size: 20px;
        }

        .causes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 24px;
            margin-bottom: 32px;
        }

        .cause-card {
            background: #fff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s;
            border: 1px solid #e2e8f0;
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .cause-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
        }

        .cause-image {
            height: 160px;
            background: linear-gradient(135deg, #0dab67, #0a8f50);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
        }

        .cause-content {
            padding: 24px;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .cause-title {
            font-size: 18px;
            font-weight: 600;
            color: #0f172a;
            margin: 0;
        }

        .cause-description {
            color: #64748b;
            font-size: 14px;
            line-height: 1.5;
            margin: 0;
            flex: 1;
        }

        .cause-progress {
            margin: 0;
        }

        .progress-bar {
            height: 8px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 6px;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #0dab67, #0a8f50);
            border-radius: 10px;
        }

        .progress-text {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            color: #64748b;
        }

        .donation-form {
            display: flex;
            gap: 12px;
            align-items: flex-end;
            margin: 0;
        }

        .donation-form input {
            flex: 1;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 16px;
            transition: border-color 0.3s;
            min-width: 0;
        }

        .donation-form input:focus {
            outline: none;
            border-color: #0dab67;
        }

        .donation-form button {
            background: linear-gradient(135deg, #0dab67, #0a8f50);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .donation-form button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(13, 171, 103, 0.3);
        }

        .table-container {
            overflow-x: auto;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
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

        .status-approved {
            background: #d1fae5;
            color: #065f46;
        }

        .status-assigned {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-completed {
            background: #dcfce7;
            color: #166534;
        }

        .status-rejected {
            background: #fee2e2;
            color: #dc2626;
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
            .causes-grid {
                grid-template-columns: 1fr;
            }
            .donation-form {
                flex-direction: column;
            }
            .donation-form input,
            .donation-form button {
                width: 100%;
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
    <a href="#causes" class="active">
        <i class="fas fa-heart"></i>
        <span>Browse Causes</span>
    </a>
    <a href="#donations">
        <i class="fas fa-donate"></i>
        <span>My Donations</span>
    </a>
    <a href="#assigned">
        <i class="fas fa-handshake"></i>
        <span>Assigned Donations</span>
    </a>
    <a href="#profile">
        <i class="fas fa-user"></i>
        <span>Profile</span>
    </a>
</div>

<div class="container">
    <?php if ($msg): ?>
        <div class="msg"><?= $msg ?></div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card">
            <i class="fas fa-hand-holding-usd"></i>
            <h3>Total Donated</h3>
            <div class="number">$<?= number_format($total_donated, 2) ?></div>
        </div>
        <div class="stat-card">
            <i class="fas fa-clock"></i>
            <h3>Pending Amount</h3>
            <div class="number">$<?= number_format($pending_amount, 2) ?></div>
        </div>
        <div class="stat-card">
            <i class="fas fa-list"></i>
            <h3>Total Donations</h3>
            <div class="number"><?= $total_donations_count ?></div>
        </div>
        <div class="stat-card">
            <i class="fas fa-check-circle"></i>
            <h3>Assigned</h3>
            <div class="number"><?= $assigned_result->num_rows ?></div>
        </div>
    </div>

    <div class="section" id="causes">
        <h2 class="section-title">
            <i class="fas fa-heart"></i> Support a Cause
        </h2>
        <div class="causes-grid">
            <?php while ($cause = $causes_result->fetch_assoc()): 
                $progress = $cause['target_amount'] > 0 ? ($cause['current_amount'] / $cause['target_amount']) * 100 : 0;
                $icon = match($cause['name']) {
                    'Education' => 'graduation-cap',
                    'Healthcare' => 'heartbeat',
                    'Food Support' => 'utensils',
                    'Shelter' => 'home',
                    'Animal Welfare' => 'paw',
                    'Natural Disaster' => 'cloud-showers-heavy',
                    default => 'heart'
                };
            ?>
            <div class="cause-card">
                <div class="cause-image">
                    <i class="fas fa-<?= $icon ?>"></i>
                </div>
                <div class="cause-content">
                    <h3 class="cause-title">
                        <?= htmlspecialchars($cause['name']) ?>
                    </h3>
                    <p class="cause-description">
                        <?= htmlspecialchars($cause['description']) ?>
                    </p>
                    
                    <div class="cause-progress">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?= min($progress, 100) ?>%"></div>
                        </div>
                        <div class="progress-text">
                            <span>$<?= number_format($cause['current_amount'], 2) ?> raised</span>
                            <span>$<?= number_format($cause['target_amount'], 2) ?> goal</span>
                        </div>
                    </div>
                    
                    <form method="POST" class="donation-form">
                        <input type="hidden" name="cause_id" value="<?= $cause['id'] ?>">
                        <input type="number" name="amount" min="1" step="0.01" placeholder="Enter amount ($)" required>
                        <button type="submit" name="make_donation">
                            <i class="fas fa-donate"></i> Donate
                        </button>
                    </form>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <div class="section" id="donations">
        <h2 class="section-title">
            <i class="fas fa-donate"></i> My Donations
        </h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Cause</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($donation = $donations_result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($donation['cause_name']) ?></td>
                        <td class="amount">$<?= number_format($donation['amount'], 2) ?></td>
                        <td>
                            <span class="status-badge status-<?= $donation['status'] ?>">
                                <?= ucfirst($donation['status']) ?>
                            </span>
                        </td>
                        <td class="date"><?= $donation['created_at_formatted'] ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="section" id="assigned">
        <h2 class="section-title">
            <i class="fas fa-handshake"></i> Assigned Donations
        </h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Cause</th>
                        <th>Amount</th>
                        <th>Assigned To</th>
                        <th>Case</th>
                        <th>Assigned Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($assigned = $assigned_result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($assigned['cause_name']) ?></td>
                        <td class="amount">$<?= number_format($assigned['amount'], 2) ?></td>
                        <td><?= htmlspecialchars($assigned['receiver_name'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($assigned['case_title'] ?? 'Not specified') ?></td>
                        <td class="date"><?= $assigned['assigned_at'] ?></td>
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


document.addEventListener('DOMContentLoaded', function() {
    const donationForms = document.querySelectorAll('.donation-form');
    donationForms.forEach(form => {
        form.addEventListener('submit', function() {
            
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        });
    });
});
</script>

</body>
</html>