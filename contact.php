<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="main-header">
        <nav class="navbar">
            <div class="logo"><a href="index.php">Ethiopia Digital ID</a></div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="apply.php">Apply ID Card</a></li>
                <li><a href="renew.php">Renew ID Card</a></li>
                <li><a href="vital_events.php">Vital Events</a></li>
                <li><a href="track.php">Track Application</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="contact.php">Contact</a></li>
            </ul>
            <div class="nav-extra">
                <div class="search-box">
                    <input type="text" placeholder="Search...">
                    <button class="search-btn">Search</button>
                </div>
                <div class="nav-actions">
                    <div class="language-switch">English | አማርኛ</div>
                    <button class="mode-toggle" id="mode-toggle">🌙 Dark Mode</button>
                </div>
            </div>
            <ul class="nav-links auth-links">
                <li><a href="login.php" class="login-btn">Login</a></li>
                <li><a href="register.php" class="register-btn">Register</a></li>
            </ul>
        </nav>
    </header>
    <main class="container">
        <section class="hero-section">
            <h2>Contact Us</h2>
            <p>For support, please contact the digital ID office.</p>
        </section>
        <section class="contact-page">
            <div class="contact-content">
                <div class="contact-form">
                    <h2>Send a Message</h2>
                    <form action="contact.php" method="post">
                        <label for="name">Full Name</label>
                        <input type="text" id="name" name="name" placeholder="Your full name" required>

                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" placeholder="you@example.com" required>

                        <label for="subject">Subject</label>
                        <input type="text" id="subject" name="subject" placeholder="Subject" required>

                        <label for="message">Message</label>
                        <textarea id="message" name="message" rows="6" placeholder="Write your message here" required></textarea>

                        <input type="submit" value="Send Message">
                    </form>
                </div>
            </div>
        </section>
    </main>
    <footer class="main-footer">
        <p>&copy; 2026 Ethiopia Digital ID System</p>
    </footer>
    <button id="back-to-top" class="back-to-top" title="Back to top">↑</button>
    <script src="js/script.js"></script>
</body>
</html>
