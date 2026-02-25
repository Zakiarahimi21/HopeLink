<?php  
session_start();
include 'connect.php';

$msg = "";


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $subject = $_POST['subject'];
    $message_text = $_POST['message'];

    $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $subject, $message_text);

    if ($stmt->execute()) {
        $msg = "✅ Message sent successfully! We'll get back to you soon.";
    } else {
        $msg = "❌ Error: Could not send your message.";
    }

    $stmt->close();
}


if (isset($_GET['ajax_search'])) {
    $q = $conn->real_escape_string($_GET['ajax_search']);
    $resultsFound = false;


    $sql = "SELECT id, name as title, LEFT(description, 50) as snippet FROM causes WHERE name LIKE '%$q%' OR description LIKE '%$q%' LIMIT 5";
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        $resultsFound = true;
        while ($row = $result->fetch_assoc()) {
            $snippet = htmlspecialchars($row['snippet']);
            echo '<div class="search-item" onclick="window.location=\'Causes.php?id='.$row['id'].'\'"><strong>'.htmlspecialchars($row['title']).'</strong><br><small>'.$snippet.'...</small></div>';
        }
    }

    
    $aboutText = "HOPE LINK is a platform connecting donors, supporters, and people in need. We make giving simple and impactful. You can donate to causes such as Education, Healthcare, Food Assistance, Refugee Relief, Environment, and other important initiatives. You can also create campaigns to support a cause or community in need. Together, we build hope and change lives.";

    if (stripos($aboutText, $q) !== false) {
        $resultsFound = true;
        echo '<div class="search-item" onclick="window.scrollTo({top: document.getElementById(\'about\').offsetTop-80, behavior: \'smooth\'})"><strong>About Us</strong><br><small>'.substr($aboutText,0,50).'...</small></div>';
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
<title>HopeLink | Home</title>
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
    padding: 160px 20px;
    background-image: url('images/BG.jpg');
    background-size: cover;
    background-position: center;
    position: relative;
    margin-top: 80px; 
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

.hero h2 {
    font-size: 50px;
    font-weight: 700;
    text-shadow: 2px 2px 6px rgba(0,0,0,0.5);
    position: relative;
    z-index: 1;
    animation: fadeInUp 1s ease-out;
}

.donate-btn {
    display: inline-block;
    margin-top: 35px;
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
    animation: fadeInUp 1.2s ease-out;
}

.donate-btn:hover {
    background-color: #0a8f50;
    transform: translateY(-3px) scale(1.05);
    box-shadow: 0 8px 20px rgba(13, 171, 103, 0.4);
}


#about {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 60px;
    padding: 80px 40px;
    flex-wrap: wrap;
    background: linear-gradient(135deg, #e6f8ed 0%, #f0fdf4 100%);
    width: 100%;
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
    opacity: 0;
    transform: translateY(30px);
    transition: opacity 0.8s ease, transform 0.8s ease;
}

#about.visible {
    opacity: 1;
    transform: translateY(0);
}

.about-inner-container {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 60px;
    flex-wrap: wrap;
    max-width: 1200px;
    width: 100%;
}

.image-side-about {
    flex: 1;
    min-width: 400px;
    height: 380px;
    background-size: cover;
    background-position: center;
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    transition: transform 0.5s ease;
    opacity: 0;
    transform: translateX(-30px);
    transition: all 0.8s ease;
}

.image-side-about.visible {
    opacity: 1;
    transform: translateX(0);
}

.image-side-about:hover {
    transform: translateY(-5px) scale(1.02);
}

.image-side-about { 
    background-image: url('Images/about.jpg'); 
}

.text-side-about {
    flex: 1;
    min-width: 300px;
    opacity: 0;
    transform: translateX(30px);
    transition: all 0.8s ease;
}

.text-side-about.visible {
    opacity: 1;
    transform: translateX(0);
}

.about-box {
    background: #ffffff;
    padding: 35px 40px;
    border-radius: 15px;
    text-align: justify;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    border-left: 5px solid #0dab67;
    transition: transform 0.3s ease;
}

.about-box:hover {
    transform: translateY(-5px);
}

.about-box h2 {
    color: #0dab67;
    margin-bottom: 25px;
    text-align: center;
    font-size: 32px;
    font-weight: 700;
}

.about-box p {
    font-size: 17px;
    line-height: 1.8;
    color: #333;
}


#contact {
    background: linear-gradient(135deg, #f0fdf4 0%, #e6f8ed 100%);
    padding: 80px 40px;
    width: 100%;
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
    opacity: 0;
    transform: translateY(30px);
    transition: opacity 0.8s ease, transform 0.8s ease;
}

#contact.visible {
    opacity: 1;
    transform: translateY(0);
}

.contact-inner-container {
    display: flex;
    align-items: stretch;
    justify-content: center;
    gap: 60px;
    flex-wrap: wrap;
    max-width: 1200px;
    margin: 0 auto;
    width: 100%;
}

.image-side-contact {
    flex: 1;
    min-width: 400px;
    background-size: cover;
    background-position: center;
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    transition: transform 0.5s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 520px;
    opacity: 0;
    transform: translateX(-30px);
    transition: all 0.8s ease;
}

.image-side-contact.visible {
    opacity: 1;
    transform: translateX(0);
}

.image-side-contact:hover {
    transform: translateY(-5px) scale(1.02);
}

.image-side-contact { 
    background-image: url('images/Contact.jpg'); 
}

.form-side-contact {
    flex: 1;
    min-width: 300px;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transform: translateX(30px);
    transition: all 0.8s ease;
}

.form-side-contact.visible {
    opacity: 1;
    transform: translateX(0);
}

form {
    background: #ffffff;
    padding: 40px;
    border-radius: 15px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    width: 100%;
    max-width: 450px;
    text-align: center;
    border-left: 5px solid #0dab67;
    min-height: 520px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    transition: transform 0.3s ease;
}

form:hover {
    transform: translateY(-5px);
}

form h2 {
    color: #0dab67;
    margin-bottom: 30px;
    font-size: 32px;
    font-weight: 700;
}

.input-group {
    margin-bottom: 20px;
    text-align: left;
}

.input-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: #333;
}

input, textarea, button {
    font-family: "Inter", sans-serif;
}

input, textarea {
    width: 100%;
    padding: 14px;
    margin: 5px 0 15px 0;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    font-size: 16px;
    transition: all 0.3s ease;
    box-sizing: border-box;
}

input:focus, textarea:focus {
    border-color: #0dab67;
    outline: none;
    box-shadow: 0 0 0 3px rgba(13, 171, 103, 0.1);
    transform: translateY(-2px);
}

textarea {
    resize: vertical;
    min-height: 120px;
}

button {
    width: 100%;
    padding: 15px;
    background: linear-gradient(135deg, #0dab67 0%, #0a8f50 100%);
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 17px;
    font-weight: 600;
    cursor: pointer;
    margin-top: 10px;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(13, 171, 103, 0.3);
}

button:hover {
    transform: translateY(-3px) scale(1.02);
    box-shadow: 0 6px 20px rgba(13, 171, 103, 0.4);
}

.msg {
    margin-top: 15px;
    font-size: 15px;
    color: black;
    padding: 10px;
    border-radius: 8px;
    background: #f8fdfa;
    transition: all 0.3s ease;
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


@media(max-width: 900px){
    .footer-container {
        gap: 30px;
    }
}

@media(max-width: 768px){
    .footer-section {
        min-width: 100%;
    }
}


@media(max-width: 900px){
    #about, #contact {
        padding: 60px 20px;
    }
    
    .about-inner-container, .contact-inner-container {
        gap: 40px;
    }
    
    .image-side-about, .image-side-contact {
        height: 300px;
        min-width: 100%;
        min-height: auto;
    }
    
    .navbar {
        padding: 0 20px;
    }
    
    .nav-right {
        gap: 15px;
    }
    
    .nav-links {
        gap: 15px;
    }
    
    .navbar-search {
        width: 150px;
    }
    
    .navbar-search:focus {
        width: 180px;
    }
    
    .about-box, form {
        padding: 25px 30px;
        min-height: auto;
    }
    
    .contact-inner-container {
        align-items: center;
    }
    
    .form-side-contact {
        width: 100%;
    }
    
    .footer-container {
        gap: 30px;
    }
}

@media(max-width: 768px){
    .nav-links a {
        font-size: 15px;
    }
    
    .navbar-search {
        width: 120px;
        height: 35px;
    }
    
    .search-container {
        margin-right: 10px;
    }
    
    .hero h2 {
        font-size: 36px;
    }
    
    .about-box h2, form h2 {
        font-size: 28px;
    }
    
    .footer-section {
        min-width: 100%;
    }
    
    .navbar {
        padding: 0 15px;
    }
    
    .nav-links {
        gap: 10px;
    }
}
</style>
</head>
<body>


<div class="navbar">
    <div class="logo"><a href="index.php" aria-label="HopeLink Home"><img src="images/Icon1.png" alt="HopeLink Logo"></a></div>
    <div class="nav-right">
        <div class="search-container">
            <span class="search-emoji">🔍</span>
            <input type="text" class="navbar-search" id="navbarSearch" placeholder="Search...">
            <div id="searchResults"></div>
        </div>
        <div class="nav-links">
            <a href="#">Home</a>
            <a href="#about">About Us</a>
            <a href="#contact">Contact</a>
            <a href="Causes.php">Causes</a>
            <a href="Login.php">Login</a>
        </div>
    </div>
</div>


<div class="hero">
    <h2>Welcome to HopeLink</h2>
    <a href="Login.php" class="donate-btn">Donate Now</a>
</div>


<div id="about">
    <div class="about-inner-container">
        <div class="image-side-about"></div>
        <div class="text-side-about">
            <div class="about-box">
                <h2>About Us</h2>
                <p>
                    <strong>HOPE LINK</strong> is a platform connecting donors, supporters, and people in need. 
                    We make giving simple and impactful. You can donate to causes such as Education, Healthcare, 
                    Food Assistance, Refugee Relief, Environment, and other important initiatives. 
                    You can also create campaigns to support a cause or community in need. 
                    Together, we build hope and change lives.
                </p>
            </div>
        </div>
    </div>
</div>

<div id="contact">
    <div class="contact-inner-container">
        <div class="image-side-contact"></div>
        <div class="form-side-contact">
            <form method="POST">
                <h2>Contact Us</h2>
                <div class="input-group">
                    <input type="text" name="name" placeholder="Your Name" required>
                </div>
                <div class="input-group">
                    <input type="email" name="email" placeholder="Your Email" required>
                </div>
                <div class="input-group">
                    <input type="text" name="subject" placeholder="Subject" required>
                </div>
                <div class="input-group">
                    <textarea name="message" placeholder="Your Message" required></textarea>
                </div>
                <button type="submit">Send Message</button>
                <div class="msg"><?= $msg ?></div>
            </form>
        </div>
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
                    <a href="#" style="color: white; text-decoration: none;">Home</a>
                </div>
                <div class="contact-item">
                    <a href="#about" style="color: white; text-decoration: none;">About Us</a>
                </div>
                <div class="contact-item">
                    <a href="Causes.php" style="color: white; text-decoration: none;">Causes</a>
                </div>
                <div class="contact-item">
                    <a href="#contact" style="color: white; text-decoration: none;">Contact</a>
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
                    <span>123 Hope Street, New York</span>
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

    
    fetch(`?ajax_search=${encodeURIComponent(query)}`)
        .then(response => response.text())
        .then(data => {
            resultsDiv.innerHTML = data;
            resultsDiv.style.display = 'block';
        })
        .catch(error => {
            console.error('Search error:', error);
            resultsDiv.innerHTML = '<div class="search-item">Search error occurred</div>';
            resultsDiv.style.display = 'block';
        });
});


document.addEventListener('click', function(e) {
    if (!searchInput.contains(e.target) && !resultsDiv.contains(e.target)) {
        resultsDiv.style.display = 'none';
    }
});


resultsDiv.addEventListener('click', function(e) {
    if (e.target.closest('.search-item')) {
        resultsDiv.style.display = 'none';
        searchInput.value = '';
    }
});


function checkVisibility() {
    const aboutSection = document.getElementById('about');
    const contactSection = document.getElementById('contact');
    
    const aboutPosition = aboutSection.getBoundingClientRect();
    const contactPosition = contactSection.getBoundingClientRect();
    
    
    if (aboutPosition.top < window.innerHeight - 100) {
        aboutSection.classList.add('visible');
        document.querySelector('.image-side-about').classList.add('visible');
        document.querySelector('.text-side-about').classList.add('visible');
    }
    
    
    if (contactPosition.top < window.innerHeight - 100) {
        contactSection.classList.add('visible');
        document.querySelector('.image-side-contact').classList.add('visible');
        document.querySelector('.form-side-contact').classList.add('visible');
    }
}

window.addEventListener('scroll', checkVisibility);
window.addEventListener('load', checkVisibility);


searchInput.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        const query = this.value.trim();
        if (query) {
            
            window.location.href = `Causes.php?search=${encodeURIComponent(query)}`;
        }
    }
});
</script>

</body>
</html>