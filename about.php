<?php
session_start();
include 'db_connect.php';
include 'nav_helper.php';

// Initialize cart count
$cart_count = getCartCount($conn);
?>
<!DOCTYPE html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us | Velvet Vogue</title>
    <link rel="stylesheet" href="about.css">
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Navigation -->
    <?php echo generateNavigation('about', $conn, $cart_count); ?>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-overlay">
            <h1 class="hero-title">
                <span class="title-line">Why Choose</span>
                <span class="title-line">Velvet Vogue?</span>
            </h1>
            <p class="hero-subtitle">Velvet Vogue isn't just fashion — it's how you express yourself.</p>
            <div class="hero-stats">
                <div class="stat">
                    <span class="stat-number">2+</span>
                    <span class="stat-label">Years of Excellence</span>
                </div>
                <div class="stat">
                    <span class="stat-number">1000+</span>
                    <span class="stat-label">Happy Customers</span>
                </div>
                <div class="stat">
                    <span class="stat-number">50+</span>
                    <span class="stat-label">Unique Collections</span>
                </div>
            </div>
        </div>
    </section>

    <!-- Main Content -->
    <main class="content">
        <!-- Story Block -->
        <section class="block fade-in">
            <div class="container">
                <div class="story-content">
                    <h2 class="section-title">Our Journey</h2>
                    <div class="story-text">
                        <p>Since 2022, Velvet Vogue has been committed to crafting fashion that not only inspires confidence but also empowers individuality. We believe that clothing is more than mere fabric — it is a powerful medium through which stories are told and identities are expressed.</p>
                        <p>Every collection we create is thoughtfully designed to reflect your journey, your style, and your unique voice. At Velvet Vogue, we don't just make clothes — we help you wear your story with elegance and pride.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Values Grid -->
        <section class="block values fade-in">
            <div class="container">
                <h2 class="section-title">Our Values</h2>
                <div class="values-grid">
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="fas fa-leaf"></i>
                        </div>
                        <h3>Sustainability</h3>
                        <p>Curated collections crafted with care using ethical materials and mindful processes. We believe fashion should be kind to both people and the planet.</p>
                    </div>
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="fas fa-cut"></i>
                        </div>
                        <h3>Tailored Quality</h3>
                        <p>From premium fabrics to finer cuts, every piece is designed with attention to detail to ensure elegance, comfort, and lasting quality.</p>
                    </div>
                    <div class="value-card">
                        <div class="value-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h3>Community First</h3>
                        <p>We listen. We learn. We grow with you. Your feedback shapes Velvet Vogue because fashion is better when it's created with you, not just for you.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Founder Story -->
        <section class="block founder fade-in">
            <div class="container">
                <div class="founder-content">
                    <div class="founder-image">
                        <img src="pictures/download (4).jpg" alt="Founder John Finlo">
                        <div class="founder-overlay">
                            <div class="founder-info">
                                <h3>John Finlo</h3>
                                <p>Founder & Creative Director</p>
                            </div>
                        </div>
                    </div>
                    <div class="founder-text">
                        <h2 class="section-title">Meet Our Founder</h2>
                        <p><strong>John Finlo</strong> is a passionate and ambitious entrepreneur with a vision to create a fashion brand that resonates with young adults. With a strong interest in style and trends, he launched Velvet Vogue to offer a wide range of trendy casualwear and elegant formal wear.</p>
                        <p>His mission is to provide customers with quality clothing that allows them to express their individuality, while also delivering a seamless and enjoyable shopping experience both in-store and online.</p>
                        <div class="founder-quote">
                            <blockquote>
                                "Fashion is not just about looking good, it's about feeling confident and expressing who you truly are."
                            </blockquote>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Contact CTA -->
        <section class="block contact-cta fade-in">
            <div class="container">
                <h2 class="section-title">Stay Connected</h2>
                <p class="cta-text">Ready to start your fashion journey with us? Get in touch!</p>
                <div class="contact-info-grid">
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div class="contact-details">
                            <h4>Call Us</h4>
                            <a href="tel:+94769471822">+94 76 947 1822</a>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="contact-details">
                            <h4>Email Us</h4>
                            <a href="mailto:velvetvogue@gmail.com">velvetvogue@gmail.com</a>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div class="contact-details">
                            <h4>Visit Us</h4>
                            <a href="https://maps.google.com/?q=Velvet Vogue Headquarters, Unit 3B, Fashion Plaza, Trendy Street, Colombo 03, Sri Lanka" target="_blank">
                                Velvet Vogue HQ, Unit 3B<br>Fashion Plaza, Colombo 03
                            </a>
                        </div>
                    </div>
                </div>
                <div class="cta-buttons">
                    <a href="contact.php" class="btn btn-primary">Get In Touch</a>
                    <a href="product.php" class="btn btn-secondary">Explore Collections</a>
                </div>
            </div>
        </section>
    </main>

    <!-- Partners Section -->
    <section class="partners-section">
        <div class="container">
            <h2 class="section-title">Our Global Partners</h2>
            <p class="partners-subtitle">Trusted by leading brands worldwide</p>
            <div class="partners-grid">
                <div class="partner-card">
                    <img src="logo/logo/logo-google.png" alt="Google Logo">
                    <h4>Google</h4>
                </div>
                <div class="partner-card">
                    <img src="logo/logo/logo-samsung.png" alt="Samsung Logo">
                    <h4>Samsung</h4>
                </div>
                <div class="partner-card">
                    <img src="logo/logo/logo-amazon.png" alt="Amazon Logo">
                    <h4>Amazon</h4>
                </div>
                <div class="partner-card">
                    <img src="logo/logo/logo-myntra.png" alt="Myntra Logo">
                    <h4>Myntra</h4>
                </div>
                <div class="partner-card">
                    <img src="logo/logo/logo-daraz.png" alt="Daraz Logo">
                    <h4>Daraz</h4>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>Velvet Vogue</h3>
                    <p>Your premier destination for elegant fashion and timeless style.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="home.php">Home</a></li>
                        <li><a href="product.php">Products</a></li>
                        <li><a href="contact.php">Contact</a></li>
                        <li><a href="login.html">Login</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Customer Service</h4>
                    <ul>
                        <li><a href="#">Shipping Info</a></li>
                        <li><a href="#">Returns</a></li>
                        <li><a href="#">Size Guide</a></li>
                        <li><a href="#">FAQ</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Contact Info</h4>
                    <div class="contact-info">
                        <p><i class="fas fa-phone"></i> +94 76 947 1822</p>
                        <p><i class="fas fa-envelope"></i> velvetvogue@gmail.com</p>
                        <p><i class="fas fa-map-marker-alt"></i> Colombo, Sri Lanka</p>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 Velvet Vogue. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="about.js"></script>
</body>
</html>

<?php
// Close database connection
if (isset($conn)) {
    $conn->close();
}
?>
