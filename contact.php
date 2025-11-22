<?php
session_start();
include 'db_connect.php';
include 'nav_helper.php';
?>
<!DOCTYPE html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Velvet Vogue</title>
    <link rel="stylesheet" href="contact.css">
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Navigation -->
    <?php echo generateNavigation('contact', $conn, $cart_count); ?>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1 class="hero-title">
                <span class="title-line">Get In</span>
                <span class="title-line">Touch</span>
            </h1>
            <p class="hero-subtitle">We'd love to hear from you. Let's start a conversation about your fashion journey.</p>
        </div>
        <div class="hero-image">
            <img src="pictures/Happy Black Girl Using Smartphone Ho.jpg" alt="Contact Us">
        </div>
    </section>

    <!-- Contact Section -->
    <section class="contact-section">
        <div class="container">
            <div class="contact-grid">
                <!-- Contact Info -->
                <div class="contact-info">
                    <h2 class="section-title">Let's Connect</h2>
                    <p class="intro-text">
                        Thank you for choosing <strong>Velvet Vogue</strong>. We are committed to providing not only high-quality fashion but also a reliable and responsive customer experience.
                    </p>
                    
                    <div class="contact-cards">
                        <div class="contact-card">
                            <div class="contact-icon">
                                <i class="fas fa-phone"></i>
                            </div>
                            <div class="contact-details">
                                <h3>Call Us</h3>
                                <a href="tel:+94769471822">+94 76 947 1822</a>
                                <p>Available Mon-Fri, 9AM-6PM</p>
                            </div>
                        </div>
                        
                        <div class="contact-card">
                            <div class="contact-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="contact-details">
                                <h3>Email Us</h3>
                                <a href="mailto:velvetvogue@gmail.com">velvetvogue@gmail.com</a>
                                <p>We'll respond within 24 hours</p>
                            </div>
                        </div>
                        
                        <div class="contact-card">
                            <div class="contact-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div class="contact-details">
                                <h3>Visit Us</h3>
                                <a href="https://maps.google.com/?q=Velvet Vogue Headquarters, Unit 3B, Fashion Plaza, Trendy Street, Colombo 03, Sri Lanka" target="_blank">
                                    Velvet Vogue Headquarters<br>
                                    Unit 3B, Fashion Plaza<br>
                                    Trendy Street, Colombo 03
                                </a>
                                <p>Open Mon-Sat, 10AM-8PM</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contact Form -->
                <div class="contact-form-container">
                    <div class="form-card">
                        <h2 class="form-title">Send Us a Message</h2>
                        <p class="form-subtitle">We'd love to hear from you. Fill out the form below and we'll get back to you as soon as possible.</p>
                        
                        <form id="contactForm" class="contact-form" action="contact_processor.php" method="POST">
                            <div class="form-group">
                                <label for="name">Full Name</label>
                                <input type="text" id="name" name="name" placeholder="Enter your full name" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <input type="email" id="email" name="email" placeholder="Enter your email address" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="subject">Subject</label>
                                <select id="subject" name="subject" required>
                                    <option value="">Select a subject</option>
                                    <option value="general">General Inquiry</option>
                                    <option value="order">Order Status</option>
                                    <option value="returns">Returns & Exchanges</option>
                                    <option value="feedback">Feedback</option>
                                    <option value="partnership">Partnership</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="message">Message</label>
                                <textarea id="message" name="message" placeholder="Tell us how we can help you..." rows="5" required></textarea>
                            </div>
                            
                            <button type="submit" class="submit-btn">
                                <span class="btn-text">Send Message</span>
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </form>
                        
                        <div id="responseMsg" class="response-message"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="faq-section">
        <div class="container">
            <h2 class="section-title">Frequently Asked Questions</h2>
            <div class="faq-grid">
                <div class="faq-item">
                    <div class="faq-question">
                        <h3>What are your shipping options?</h3>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>We offer standard shipping (3-5 business days) and express shipping (1-2 business days). Free shipping on orders above ₹999.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        <h3>What is your return policy?</h3>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>We offer a 30-day return policy for all items in their original condition. Returns are free and easy to process.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        <h3>Do you ship internationally?</h3>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>Currently, we ship to all major cities in India. International shipping will be available soon.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        <h3>How can I track my order?</h3>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>You'll receive a tracking number via email once your order ships. You can also track it in your account dashboard.</p>
                    </div>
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
                        <li><a href="about.php">About</a></li>
                        <li><a href="product.php">Products</a></li>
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

    <script src="contact.js"></script>
</body>
</html>

<?php
// Close database connection
if (isset($conn)) {
    $conn->close();
}
?>
