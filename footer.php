<!-- Enhanced Footer with Indian Terrain-inspired Structure -->
<style>
/* Footer Styles - Enhanced with Indian Terrain Layout */
@import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600&display=swap');

body {
    font-family: 'Montserrat', sans-serif;
    margin: 0;
    padding: 0;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    color: #fff;
}

.main-content {
    flex-grow: 1;
}

#contact-footer {
    background-color: #2D0F44;
    background-image: linear-gradient(135deg, #3a1671 0%, #6a1b9a 100%);
    color: #fff;
    padding: 40px 0 0;
    font-family: 'Montserrat', sans-serif;
    flex-shrink: 0;
    width: 100%;
    box-shadow: 0 -10px 25px rgba(0, 0, 0, 0.1);
}

.newsletter-container {
    max-width: 1300px;
    margin: 0 auto;
    text-align: center;
    padding: 0 20px 40px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.newsletter-container h2 {
    font-size: 32px;
    margin-bottom: 15px;
    font-weight: 600;
    color: white !important;
}

.newsletter-container p {
    font-size: 16px;
    margin-bottom: 25px;
}

.newsletter-form {
    display: flex;
    max-width: 600px;
    margin: 0 auto;
}

.newsletter-form input {
    flex: 1;
    padding: 12px 15px;
    border: none;
    background-color: white;
    font-family: 'Montserrat', sans-serif;
    font-size: 14px;
}

.newsletter-form button {
    padding: 12px 25px;
    background-color: #000;
    color: white;
    border: none;
    cursor: pointer;
    font-family: 'Montserrat', sans-serif;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.newsletter-form button:hover {
    background-color: #333;
}

.footer-links-container {
    max-width: 1300px;
    margin: 0 auto;
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    padding: 40px 40px 20px;
}

.footer-column {
    flex: 1;
    min-width: 200px;
    margin-bottom: 20px;
    padding-right: 20px;
}

.footer-column h3 {
    font-size: 18px;
    margin-bottom: 20px;
    font-weight: 500;
    position: relative;
    padding-bottom: 10px;
    color: #ffff !important;
}

.footer-column h3:after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 40px;
    height: 2px;
    background-color: rgba(255, 255, 255, 0.4);
}

.footer-column ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.footer-column ul li {
    margin-bottom: 10px;
}

.footer-column a {
    color: white;
    text-decoration: none;
    font-size: 14px;
    transition: all 0.3s ease;
    display: block;
}

.footer-column a:hover {
    color: white;
    transform: translateX(5px);
}

.footer-column p {
    color: white !important;
    font-size: 14px;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
}

.footer-column p i {
    margin-right: 10px;
    width: 16px;
    text-align: center;
}

.benefits-container {
    max-width: 1300px;
    margin: 0 auto;
    display: flex;
    justify-content: space-between;
    padding: 20px 40px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.benefit-item {
    display: flex;
    align-items: center;
    color: rgba(255, 255, 255, 0.9);
    font-size: 14px;
}

.benefit-item i {
    margin-right: 10px;
    font-size: 24px;
}

.footer-bottom {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 40px;
    background-color: rgba(0, 0, 0, 0.2);
    font-size: 14px;
}

.footer-bottom p {
    margin: 0;
    color: #ffff !important;
}

.social-links {
    display: flex;
}

.social-links a {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    margin-left: 10px;
    background-color: rgba(255, 255, 255, 0.1);
    border-radius: 3px;
    color: #fff;
    transition: all 0.3s ease;
}

.social-links a:hover {
    background-color: rgba(255, 255, 255, 0.2);
    transform: translateY(-3px);
}

/* Responsive Styles */
@media screen and (max-width: 768px) {
    .footer-links-container {
        flex-direction: column;
        padding: 30px 20px;
    }
    
    .footer-column {
        margin-bottom: 30px;
        padding-right: 0;
    }
    
    .benefits-container {
        flex-direction: column;
        gap: 15px;
    }
    
    .newsletter-form {
        flex-direction: column;
    }
    
    .newsletter-form input {
        margin-bottom: 10px;
    }
    
    .footer-bottom {
        flex-direction: column;
        text-align: center;
    }
    
    .social-links {
        margin-top: 15px;
    }
}
</style>

<!-- Font Awesome CDN Link -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

<div class="main-content">
    <!-- Your page content here -->
</div>

<footer id="contact-footer">
    <!-- Newsletter Section -->
    <div class="newsletter-container">
        <h2>Join Hair Accessories Shop Club</h2>
        <p style="color: #ffff;">Sign up to receive our newsletter and exclusive offers.</p>
        <form class="newsletter-form">
            <input type="email" placeholder="Your email address" required>
            <button type="submit">Subscribe</button>
        </form>
    </div>

    <!-- Footer Links -->
    <div class="footer-links-container">
        <div class="footer-column">
            <h3>Contact Us</h3>
            <p><i class="fas fa-phone"></i> +1234567890</p>
            <p><i class="fas fa-envelope"></i> contact@hairaccessoriesshop.com</p>
        </div>

        <div class="footer-column">
            <h3>About Us</h3>
            <ul>
                <li><a href="#">About Us</a></li>
                <li><a href="#">Investor Information</a></li>
                <li><a href="#">Store Locator</a></li>
                <li><a href="#">In the News</a></li>
                <li><a href="#">Blog</a></li>
                <li><a href="#">Site Map</a></li>
            </ul>
        </div>

        <div class="footer-column">
            <h3>My Account</h3>
            <ul>
                <li><a href="#">My Profile</a></li>
                <li><a href="#">Order</a></li>
                <li><a href="#">Wishlist</a></li>
                <li><a href="#">Track Your Order</a></li>
            </ul>
        </div>

        <div class="footer-column">
            <h3>Customer Support</h3>
            <ul>
                <li><a href="#">FAQs</a></li>
                <li><a href="#">Contact</a></li>
                <li><a href="#">Cancellation, Returns and Refunds</a></li>
                <li><a href="#">Terms and Conditions</a></li>
            </ul>
        </div>
    </div>

    <!-- Benefits Section -->
    <div class="benefits-container">
        <div class="benefit-item">
            <i class="fas fa-truck"></i>
            <span>Free Delivery and Returns</span>
        </div>
        <div class="benefit-item">
            <i class="fas fa-undo"></i>
            <span>Full Refunds</span>
        </div>
        <div class="benefit-item">
            <i class="fas fa-lock"></i>
            <span>Secure Payment</span>
        </div>
    </div>

    <!-- Footer Bottom -->
    <div class="footer-bottom">
        <p>&copy; 2025 Professional Hair Accessories Shop. All rights reserved.</p>
        <div class="social-links">
            <a href="#"><i class="fab fa-facebook-f"></i></a>
            <a href="#"><i class="fab fa-twitter"></i></a>
            <a href="#"><i class="fab fa-instagram"></i></a>
        </div>
    </div>
</footer>