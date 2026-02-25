<?php  
session_start();
require_once('connect.php');


$causes_result = $conn->query("
    SELECT c.*, 
           (c.current_amount / c.target_amount * 100) as progress_percentage,
           COUNT(DISTINCT cs.id) as total_cases,
           COUNT(DISTINCT d.id) as total_donations
    FROM causes c 
    LEFT JOIN cases cs ON c.id = cs.cause_id AND cs.status IN ('active', 'fulfilled')
    LEFT JOIN donations d ON c.id = d.cause_id AND d.status IN ('approved', 'assigned', 'completed')
    WHERE c.status = 'active'
    GROUP BY c.id
    ORDER BY c.current_amount DESC, c.name ASC
");


$stats_result = $conn->query("
    SELECT 
        COUNT(*) as total_causes,
        COALESCE(SUM(current_amount), 0) as total_raised,
        COALESCE(SUM(target_amount), 0) as total_goal,
        COUNT(DISTINCT d.donor_id) as total_donors,
        COUNT(DISTINCT cs.receiver_id) as total_receivers
    FROM causes c
    LEFT JOIN donations d ON c.id = d.cause_id AND d.status IN ('approved', 'assigned', 'completed')
    LEFT JOIN cases cs ON c.id = cs.cause_id AND cs.status IN ('active', 'fulfilled')
    WHERE c.status = 'active'
")->fetch_assoc();

$total_causes = $stats_result['total_causes'];
$total_raised = $stats_result['total_raised'];
$total_goal = $stats_result['total_goal'];
$total_donors = $stats_result['total_donors'];
$total_receivers = $stats_result['total_receivers'];
$overall_progress = $total_goal > 0 ? ($total_raised / $total_goal * 100) : 0;


if (isset($_GET['ajax_search'])) {
    $q = $conn->real_escape_string($_GET['ajax_search']);
    $resultsFound = false;

    
    $sql = "SELECT id, name as title, LEFT(description, 50) as snippet FROM causes WHERE name LIKE '%$q%' OR description LIKE '%$q%' LIMIT 5";
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        $resultsFound = true;
        while ($row = $result->fetch_assoc()) {
            $snippet = htmlspecialchars($row['snippet']);
            echo '<div class="search-item" onclick="window.location=\'causes.php#cause-'.$row['id'].'\'"><strong>'.htmlspecialchars($row['title']).'</strong><br><small>'.$snippet.'...</small></div>';
        }
    }

    if (!$resultsFound) {
        echo '<div class="search-item">No results found</div>';
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Our Causes - HopeLink</title>
<link rel="icon" href="images/Icon1.png" size="120x120" type="image/png">


<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">


<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
body, html {
    margin: 0;
    padding: 0;
    font-family: "Inter", "Poppins", sans-serif;
    background-color: #f0fdf4;
    scroll-behavior: smooth;
}


.navbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background-color: #ffffff;
    padding: 0 40px;
    height: 80px;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    z-index: 1000;
    transition: all 0.3s ease;
    box-sizing: border-box;
}

.navbar.scrolled {
    height: 70px;
    box-shadow: 0 6px 12px rgba(0,0,0,0.15);
}

.logo img {
    max-height: 70px;  
    width: auto;
    cursor: pointer;
    transition: transform 0.3s ease;
}

.navbar.scrolled .logo img {
    max-height: 60px;
}

.logo img:hover {
    transform: scale(1.05);
}

.nav-right {
    display: flex;
    align-items: center;
    gap: 25px;
    position: relative;
}

.search-container {
    position: relative;
    display: flex;
    align-items: center;
    height: 40px;
}

.search-emoji {
    position: absolute;
    left: 12px;
    font-size: 16px;
    z-index: 2;
    pointer-events: none;
    top: 50%;
    transform: translateY(-50%);
    line-height: 1;
    margin: 0;
    padding: 0;
}

.navbar-search {
    height: 40px;
    padding: 0 15px 0 40px;
    border-radius: 25px;
    border: 1px solid #0dab67;
    font-size: 14px;
    transition: width 0.3s ease, border-color 0.3s ease;
    width: 180px;
    background-color: #f8fdfa;
    position: relative;
    line-height: normal;
    box-sizing: border-box;
}

.navbar-search:focus {
    width: 240px;
    border-color: #0dab67;
    outline: none;
    box-shadow: 0 0 0 2px rgba(13, 171, 103, 0.1);
}

#searchResults {
    position: absolute;
    top: 50px;
    left: 0;
    right: 0;
    background: #fff;
    border: 1px solid #0dab67;
    border-radius: 8px;
    max-height: 220px;
    overflow-y: auto;
    display: none;
    z-index: 1000;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.search-item {
    padding: 10px 15px;
    cursor: pointer;
    border-bottom: 1px solid #e5e5e5;
    font-size: 14px;
    transition: background-color 0.2s ease;
}

.search-item small {
    color: #555;
}

.search-item:hover {
    background-color: #d1fae5;
}

.search-item:last-child {
    border-bottom: none;
}

.nav-links {
    display: flex;
    gap: 25px;
    align-items: center;
}

.nav-links a {
    color: #0b0b0b;
    text-decoration: none;
    font-size: 17px;
    font-weight: 500;
    padding: 8px 0;
    transition: all 0.3s ease;
    position: relative;
}

.nav-links a:hover {
    color: #0dab67;
    transform: translateY(-2px);
}

.nav-links a::after {
    content: '';
    position: absolute;
    width: 0;
    height: 2px;
    bottom: 0;
    left: 0;
    background-color: #0dab67;
    transition: width 0.3s ease;
}

.nav-links a:hover::after {
    width: 100%;
}


.hero {
    text-align: center;
    color: #ffffff;
    padding: 140px 20px 100px;
    background-image: url('images/cause.jpg');
    background-size: cover;
    background-position: center;
    position: relative;
    margin-top: 80px;
    min-height: 400px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
}

.navbar.scrolled ~ .hero {
    margin-top: 70px;
}

.hero::after {
    content: "";
    position: absolute;
    top: 0; left: 0;
    right: 0; bottom: 0;
    background: rgba(0,0,0,0.45);
    z-index: 0;
}

.hero-content {
    position: relative;
    z-index: 1;
    max-width: 800px;
}

.hero h2 {
    font-size: 3.5rem;
    font-weight: 700;
    text-shadow: 2px 2px 6px rgba(0,0,0,0.5);
    margin-bottom: 20px;
    animation: fadeInUp 1s ease-out;
}

.hero p {
    font-size: 1.3rem;
    margin-bottom: 30px;
    text-shadow: 1px 1px 4px rgba(0,0,0,0.5);
    animation: fadeInUp 1.2s ease-out;
}

.donate-btn {
    display: inline-block;
    padding: 14px 40px;
    font-size: 18px;
    font-weight: 600;
    color: #ffffff;
    background-color: #0dab67;
    border: none;
    border-radius: 30px;
    cursor: pointer;
    transition: background-color 0.3s, transform 0.2s;
    text-decoration: none;
    position: relative;
    z-index: 1;
    animation: fadeInUp 1.4s ease-out;
}

.donate-btn:hover {
    background-color: #0a8f50;
    transform: translateY(-3px) scale(1.05);
    box-shadow: 0 8px 20px rgba(13, 171, 103, 0.4);
}


.impact-banner {
    background: linear-gradient(135deg, #0dab67 0%, #0a8f50 100%);
    color: white;
    padding: 60px 40px;
    text-align: center;
}

.impact-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 40px;
    max-width: 1200px;
    margin: 0 auto;
}

.stat-item {
    text-align: center;
}

.stat-number {
    font-size: 3rem;
    font-weight: 700;
    margin-bottom: 10px;
    display: block;
}

.stat-label {
    font-size: 1.1rem;
    opacity: 0.9;
}

.progress-overview {
    background: #fff;
    padding: 60px 40px;
    margin: 40px auto;
    max-width: 1000px;
    border-radius: 20px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
    text-align: center;
}

.progress-overview h2 {
    color: #0dab67;
    font-size: 2.2rem;
    margin-bottom: 30px;
}

.progress-bar-container {
    margin-bottom: 20px;
}

.progress-bar-large {
    height: 20px;
    background: #e2e8f0;
    border-radius: 10px;
    overflow: hidden;
    margin-bottom: 15px;
}

.progress-fill-large {
    height: 100%;
    background: linear-gradient(90deg, #0dab67, #0a8f50);
    border-radius: 10px;
    transition: width 1.5s ease-in-out;
}

.progress-text {
    display: flex;
    justify-content: space-between;
    font-size: 1.1rem;
    font-weight: 600;
    color: #1e293b;
}


.causes-section {
    padding: 60px 40px;
    max-width: 1200px;
    margin: 0 auto;
}

.causes-section h2 {
    text-align: center;
    color: #0dab67;
    font-size: 2.5rem;
    margin-bottom: 50px;
    font-weight: 700;
}

.causes-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 30px;
}

.cause-card {
    background: #fff;
    border-radius: 15px;
    padding: 30px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.08);
    transition: all 0.3s ease;
    border: 1px solid #e2e8f0;
}

.cause-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.15);
}

.cause-header {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
}

.cause-icon {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, #0dab67, #0a8f50);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 20px;
    flex-shrink: 0;
}

.cause-title h3 {
    color: #0f172a;
    font-size: 1.3rem;
    font-weight: 600;
    margin: 0;
}

.cause-stats {
    display: flex;
    gap: 15px;
    font-size: 0.85rem;
    color: #64748b;
    margin-top: 5px;
}

.cause-stats span {
    display: flex;
    align-items: center;
    gap: 4px;
}

.cause-description {
    color: #64748b;
    line-height: 1.6;
    margin-bottom: 25px;
    font-size: 0.95rem;
}

.cause-progress {
    margin-bottom: 25px;
}

.progress-info {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
    font-size: 0.9rem;
}

.progress-amount {
    font-weight: 600;
    color: #0f172a;
}

.progress-percent {
    color: #0dab67;
    font-weight: 600;
}

.progress-bar {
    height: 8px;
    background: #e2e8f0;
    border-radius: 10px;
    overflow: hidden;
    margin-bottom: 5px;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #0dab67, #0a8f50);
    border-radius: 10px;
    transition: width 1.5s ease-in-out;
}

.progress-goal {
    text-align: right;
    font-size: 0.8rem;
    color: #64748b;
}

.cause-actions {
    display: flex;
    gap: 12px;
}

.btn {
    padding: 12px 20px;
    border: none;
    border-radius: 10px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    flex: 1;
    justify-content: center;
    text-align: center;
}

.btn-primary {
    background: linear-gradient(135deg, #0dab67, #0a8f50);
    color: white;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(13, 171, 103, 0.3);
}

.btn-outline {
    background: transparent;
    color: #0dab67;
    border: 2px solid #0dab67;
}

.btn-outline:hover {
    background: #0dab67;
    color: white;
    transform: translateY(-2px);
}


.cta-section {
    background: linear-gradient(135deg, #e6f8ed 0%, #f0fdf4 100%);
    padding: 80px 40px;
    text-align: center;
    margin: 60px 0;
}

.cta-content {
    max-width: 600px;
    margin: 0 auto;
}

.cta-content h2 {
    color: #0dab67;
    font-size: 2.2rem;
    margin-bottom: 20px;
}

.cta-content p {
    font-size: 1.1rem;
    color: #64748b;
    margin-bottom: 30px;
    line-height: 1.6;
}


footer {
    background: #0dab67;
    color: #ffffff;
    padding: 40px 20px 20px;
    transition: all 0.3s ease;
}

footer:hover {
    background: #0a8f50;
}

.footer-container {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    max-width: 1200px;
    margin: 0 auto;
    gap: 40px;
}

.footer-section {
    flex: 1;
    min-width: 250px;
}

.footer-section h3 {
    color: #ffffff;
    margin-bottom: 20px;
    font-size: 18px;
    font-weight: 600;
}

.mission-content p {
    margin: 0;
    font-size: 14px;
    line-height: 1.5;
    opacity: 0.9;
}

.contact-info {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.contact-item {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 14px;
    transition: transform 0.3s ease;
}

.contact-item:hover {
    transform: translateX(5px);
}

.contact-icon {
    font-size: 16px;
    width: 20px;
}

.social-links {
    display: flex;
    gap: 15px;
    margin-top: 15px;
}

.social-links a {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
    color: white;
    font-size: 18px;
    transition: all 0.3s ease;
}

.social-links a:hover {
    background: rgba(255, 255, 255, 0.2);
    transform: translateY(-3px) scale(1.1);
}

.footer-bottom {
    text-align: center;
    margin-top: 40px;
    padding-top: 20px;
    font-size: 14px;
    color: rgba(255, 255, 255, 0.8);
    border-top: 1px solid rgba(255, 255, 255, 0.2);
}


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


@media (max-width: 768px) {
    .navbar {
        padding: 0 20px;
    }
    
    .nav-links {
        gap: 15px;
    }
    
    .navbar-search {
        width: 150px;
    }
    
    .hero {
        padding: 120px 20px 80px;
        min-height: 300px;
    }
    
    .hero h2 {
        font-size: 2.5rem;
    }
    
    .hero p {
        font-size: 1.1rem;
    }
    
    .impact-stats {
        grid-template-columns: repeat(2, 1fr);
        gap: 30px;
    }
    
    .stat-number {
        font-size: 2.5rem;
    }
    
    .causes-grid {
        grid-template-columns: 1fr;
    }
    
    .cause-actions {
        flex-direction: column;
    }
    
    .progress-overview, .causes-section {
        padding: 40px 20px;
    }
}

@media (max-width: 480px) {
    .impact-stats {
        grid-template-columns: 1fr;
    }
    
    .nav-links a {
        font-size: 14px;
    }
    
    .navbar-search {
        width: 120px;
    }
}
</style>
</head>
<body>


<div class="navbar">
    <div class="logo"><a href="index.php" aria-label="HopeLink Home"></a><img src="images/Icon1.png" alt="HopeLink Logo"></div>
    <div class="nav-right">
        <div class="search-container">
            <span class="search-emoji">🔍</span>
            <input type="text" class="navbar-search" id="navbarSearch" placeholder="Search">
            <div id="searchResults"></div>
                
        </div>
        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="index.php#about">About</a>
            <a href="index.php#contact">Contact</a>
            <a href="causes.php" class="active">Causes</a>
            <a href="Login.php">Login</a>
        </div>
    </div>
</div>


<div class="hero">
    <div class="hero-content">
        <h2>Make a Difference</h2>
        <p>Support causes that matter and create lasting change in communities worldwide</p>
        <a href="Login.php" class="donate-btn">Start Making Impact</a>
    </div>
</div>


<div class="impact-banner">
    <div class="impact-stats">
        <div class="stat-item">
            <span class="stat-number"><?= $total_causes ?></span>
            <div class="stat-label">Active Causes</div>
        </div>
        <div class="stat-item">
            <span class="stat-number">$<?= number_format($total_raised) ?></span>
            <div class="stat-label">Total Raised</div>
        </div>
        <div class="stat-item">
            <span class="stat-number">$<?= number_format($total_goal) ?></span>
            <div class="stat-label">Funding Goal</div>
        </div>
        <div class="stat-item">
            <span class="stat-number"><?= $total_donors + $total_receivers ?></span>
            <div class="stat-label">Lives Impacted</div>
        </div>
    </div>
</div>


<div class="progress-overview">
    <h2>Our Collective Impact</h2>
    <div class="progress-bar-container">
        <div class="progress-bar-large">
            <div class="progress-fill-large" style="width: <?= min($overall_progress, 100) ?>%"></div>
        </div>
        <div class="progress-text">
            <span>$<?= number_format($total_raised) ?> raised</span>
            <span><?= number_format($overall_progress, 1) ?>% of goal</span>
        </div>
    </div>
    <p style="color: #64748b; margin-top: 15px;">Together, we're making incredible progress towards creating positive change in communities worldwide.</p>
</div>


<div class="causes-section">
    <h2>Support Our Causes</h2>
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
        <div class="cause-card" id="cause-<?= $cause['id'] ?>">
            <div class="cause-header">
                <div class="cause-icon">
                    <i class="fas fa-<?= $icon ?>"></i>
                </div>
                <div class="cause-title">
                    <h3><?= htmlspecialchars($cause['name']) ?></h3>
                    <div class="cause-stats">
                        <span><i class="fas fa-list-alt"></i> <?= $cause['total_cases'] ?> cases</span>
                        <span><i class="fas fa-donate"></i> <?= $cause['total_donations'] ?> donations</span>
                    </div>
                </div>
            </div>
            
            <p class="cause-description">
                <?= htmlspecialchars($cause['description']) ?>
            </p>
            
            <div class="cause-progress">
                <div class="progress-info">
                    <span class="progress-amount">$<?= number_format($cause['current_amount']) ?> raised</span>
                    <span class="progress-percent"><?= number_format($progress, 1) ?>%</span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?= min($progress, 100) ?>%"></div>
                </div>
                <div class="progress-goal">Goal: $<?= number_format($cause['target_amount']) ?></div>
            </div>
            
            <div class="cause-actions">
                <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'donor'): ?>
                    <a href="donor_dashboard.php#causes" class="btn btn-primary">
                        <i class="fas fa-donate"></i> Donate
                    </a>
                <?php elseif (isset($_SESSION['user_id']) && $_SESSION['role'] === 'receiver'): ?>
                    <a href="receiver_dashboard.php#create-case" class="btn btn-primary">
                        <i class="fas fa-plus-circle"></i> Create Case
                    </a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary">
                        <i class="fas fa-donate"></i> Donate
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</div>


<div class="cta-section">
    <div class="cta-content">
        <h2>Ready to Make a Difference?</h2>
        <p>Join thousands of donors and supporters who are creating positive change in communities around the world. Your contribution, no matter the size, makes a real impact.</p>
        <a href="Login.php" class="donate-btn">Join HopeLink Today</a>
    </div>
</div>


<footer>
    <div class="footer-container">
        <div class="footer-section">
            <h3>Our Mission</h3>
            <div class="mission-content">
                <p>Connecting compassionate donors with meaningful causes to create positive change in communities worldwide.</p>
            </div>
            <div class="social-links">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-linkedin-in"></i></a>
            </div>
        </div>
        
        <div class="footer-section">
            <h3>Quick Links</h3>
            <div class="contact-info">
                <div class="contact-item">
                    <a href="index.php" style="color: white; text-decoration: none;">Home</a>
                </div>
                <div class="contact-item">
                    <a href="index.php#about" style="color: white; text-decoration: none;">About Us</a>
                </div>
                <div class="contact-item">
                    <a href="causes.php" style="color: white; text-decoration: none;">Causes</a>
                </div>
                <div class="contact-item">
                    <a href="index.php#contact" style="color: white; text-decoration: none;">Contact</a>
                </div>
            </div>
        </div>
        
        <div class="footer-section">
            <h3>Contact Info</h3>
            <div class="contact-info">
                <div class="contact-item">
                    <span class="contact-icon">📧</span>
                    <span>contact@hopelink.org</span>
                </div>
                <div class="contact-item">
                    <span class="contact-icon">📞</span>
                    <span>+1 (555) 123-4567</span>
                </div>
                <div class="contact-item">
                    <span class="contact-icon">📍</span>
                    <span>123 Hope Street, City</span>
                </div>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        &copy; <?= date('Y') ?> HopeLink. Connecting Hope, Changing Lives. All Rights Reserved.
    </div>
</footer>

<script>

const navbar = document.querySelector('.navbar');
window.addEventListener('scroll', function() {
    if (window.scrollY > 50) {
        navbar.classList.add('scrolled');
    } else {
        navbar.classList.remove('scrolled');
    }
});


const searchInput = document.getElementById('navbarSearch');
const resultsDiv = document.getElementById('searchResults');

searchInput.addEventListener('input', function() {
    const query = this.value.trim();
    if(query.length === 0) {
        resultsDiv.style.display = 'none';
        resultsDiv.innerHTML = '';
        return;
    }

    const xhr = new XMLHttpRequest();
    xhr.open('GET', '?ajax_search=' + encodeURIComponent(query), true);
    xhr.onload = function() {
        resultsDiv.innerHTML = xhr.responseText;
        resultsDiv.style.display = 'block';
    };
    xhr.send();
});

document.addEventListener('click', function(e){
    if(!searchInput.contains(e.target) && !resultsDiv.contains(e.target)){
        resultsDiv.style.display = 'none';
    }
});


function animateProgressBars() {
    const progressBars = document.querySelectorAll('.progress-fill, .progress-fill-large');
    
    progressBars.forEach(bar => {
        const rect = bar.getBoundingClientRect();
        const isVisible = (rect.top >= 0 && rect.bottom <= window.innerHeight);
        
        if (isVisible) {
            bar.style.transition = 'width 1.5s ease-in-out';
        }
    });
}


animateProgressBars();
window.addEventListener('scroll', animateProgressBars);
window.addEventListener('load', animateProgressBars);


document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});
</script>

</body>
</html>