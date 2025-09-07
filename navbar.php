<?php
session_start();
$is_logged_in = isset($_SESSION['user_id']);
$username = $is_logged_in ? $_SESSION['username'] : '';
?>
<style>
body {
  font-family: 'Poppins', sans-serif;
  margin: 0;
  padding: 0;
  width: 100%;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  color: #333;
  overflow-x: hidden;
  background-color: #f9f9ff; /* Subtle background color */
}
.main-content {
  flex-grow: 1;
  margin-top: 70px; /* Space for fixed navbar */
}
/* Modern Navbar Styles */
.navbar {
  background-color: #2D0F44;
  background-image: linear-gradient(135deg, #3a1671 0%, #6a1b9a 100%);
  color: white;
  padding: 16px 30px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  max-width: 100vw;
  z-index: 1000;
  box-sizing: border-box;
  height: 70px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
  backdrop-filter: blur(10px);
  transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
}
.navbar-scrolled {
  background-color: rgba(58, 22, 113, 0.85);
  background-image: linear-gradient(135deg, rgba(58, 22, 113, 0.9) 0%, rgba(106, 27, 154, 0.85) 100%);
  backdrop-filter: blur(15px);
  -webkit-backdrop-filter: blur(15px);
  box-shadow: 0 6px 25px rgba(0, 0, 0, 0.2);
  height: 65px;
}
.navbar .logo {
  font-size: 28px;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 2px;
  position: relative;
  display: flex;
  align-items: center;
  transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
}
.navbar-scrolled .logo {
  transform: scale(0.95);
}
.navbar .logo-text {
  background: linear-gradient(135deg, #ffffff 0%, #e0e0ff 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  text-shadow: 0 2px 10px rgba(0, 0, 0, 0.15);
  position: relative;
  z-index: 1;
}
.navbar-scrolled .logo-text {
  background: linear-gradient(135deg, #ffffff 0%, #f3e5ff 90%);
  -webkit-background-clip: text;
}
.navbar .logo-text span.accent {
  color: #ff84c8;
  -webkit-text-fill-color: #ff84c8;
  font-style: italic;
}
.navbar .logo:before {
  content: "";
  position: absolute;
  width: 35px;
  height: 35px;
  background: linear-gradient(135deg, #ce93d8 0%, #ff84c8 100%);
  border-radius: 50%;
  left: -15px;
  opacity: 0.7;
  filter: blur(10px);
  z-index: 0;
  animation: pulse 4s infinite alternate;
}
@keyframes pulse {
  0% { transform: scale(1); opacity: 0.5; }
  50% { transform: scale(1.1); opacity: 0.7; }
  100% { transform: scale(1); opacity: 0.5; }
}
.navbar .logo:after {
  content: "✦";
  display: inline-block;
  margin: 0 8px;
  font-size: 20px;
  color: #ff84c8;
  animation: twinkle 3s infinite alternate;
}
.navbar .logo-icon {
  margin-right: 10px;
  font-size: 22px;
  color: #ff84c8;
  width: 50px;
  height: 50px;
  object-fit: cover;
  filter: drop-shadow(0 0 8px rgba(255, 132, 200, 0.5));
}
@keyframes twinkle {
  0% { opacity: 0.5; transform: scale(0.8) rotate(0deg); }
  50% { opacity: 0.7; transform: scale(1) rotate(5deg); }
  100% { opacity: 1; transform: scale(1.1) rotate(0deg); }
}
.navbar .logo:hover .logo-text {
  background: linear-gradient(90deg, #8f8fff, #fff, #8f8fff);
  background-size: 300px 100%;
  color: transparent;
  -webkit-background-clip: text;
  background-clip: text;
  animation: shimmer 1.5s infinite;
}
@keyframes shimmer {
  0% { background-position: -100px; }
  100% { background-position: 200px; }
}
/* Enhanced Navigation Links */
.navbar .left-links {
  display: flex;
  gap: 28px;
  align-items: center;
  margin-left: 40px;
}
.navbar .left-links a {
  text-decoration: none;
  color: white;
  padding: 8px 16px;
  border-radius: 24px;
  transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
  font-size: 16px;  
  font-weight: 600;
  position: relative;
  overflow: hidden;
  letter-spacing: 0.5px;
}
.navbar .left-links a:before {
  content: '';
  position: absolute;
  bottom: 0;
  left: 0;
  width: 0;
  height: 2px;
  background: linear-gradient(90deg, rgba(255,255,255,0), rgba(255,255,255,1), rgba(255,255,255,0));
  transition: width 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
}
.navbar .left-links a:hover:before {
  width: 100%;
}
.navbar .left-links a:hover {
  background-color: rgba(255, 255, 255, 0.15);
  transform: translateY(-3px);
  box-shadow: 0 10px 20px -10px rgba(0, 0, 0, 0.2);
}
.navbar .right-links {
  display: flex;
  gap: 24px;
  align-items: center;
  margin-left: auto;
}
.cart-icon-container, .notification-icon-container {
  position: relative;
  display: flex;
  align-items: center;
  color: white;
  text-decoration: none;
  font-size: 20px;
  padding: 12px;
  border-radius: 50%;
  transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
  background-color: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.15);
}
.cart-icon-container:hover, .notification-icon-container:hover {
  background-color: rgba(255, 255, 255, 0.2);
  transform: scale(1.05) translateY(-2px);
  box-shadow: 0 10px 20px -5px rgba(0, 0, 0, 0.2);
}
.cart-icon, .notification-icon {
  font-size: 20px;
  transition: transform 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
  color: #fff;
  cursor: pointer;
}
.cart-icon-container:hover .cart-icon,
.notification-icon-container:hover .notification-icon {
  transform: scale(1.1);
}
.cart-count, .notification-count {
  position: absolute;
  top: -8px;
  right: -8px;
  background: linear-gradient(135deg, #ff84c8 0%, #ff5ca8 100%);
  color: white;
  border-radius: 50%;
  font-size: 12px;
  width: 22px;
  height: 22px;
  text-align: center;
  line-height: 22px;
  font-weight: bold;
  display: inline-block;
  box-shadow: 0 4px 10px rgba(0, 0, 0, 0.25);
  border: 2px solid rgba(255, 255, 255, 0.8);
}
.navbar .right-links .wishlist-link {
  text-decoration: none;
  color: white;
  padding: 10px 18px;
  border-radius: 24px;
  transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
  font-size: 15px;
  display: flex;
  align-items: center;
  gap: 8px;
  background-color: rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.15);
}
.navbar .right-links .wishlist-link:hover {
  background-color: rgba(255, 255, 255, 0.2);
  transform: translateY(-3px);
  box-shadow: 0 10px 20px -5px rgba(0, 0, 0, 0.2);
}
.profile-section {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  margin-right: 50px;
}
.dropdown {
  position: relative;
  margin-left: 20px;
}
.dropdown-btn {
  background: rgba(255, 255, 255, 0.1) !important;
  color: white !important;
  border: 1px solid rgba(255, 255, 255, 0.15);
  padding: 12px 24px;
  cursor: pointer;
  border-radius: 24px;
  font-size: 16px;
  font-weight: 600;
  transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
  display: flex;
  align-items: center;
  gap: 10px;
  letter-spacing: 0.5px;
}
.dropdown-btn:hover {
  background: rgba(255, 255, 255, 0.2) !important;
  transform: translateY(-3px);
  box-shadow: 0 10px 20px -5px rgba(0, 0, 0, 0.2);
}
.dropdown-content {
  position: absolute;
  background-color: white;
  background-image: linear-gradient(135deg, #ffffff 0%, #f8f8ff 100%);
  color: #333;
  min-width: 200px;
  box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15), 0 3px 10px rgba(0, 0, 0, 0.1);
  z-index: 1;
  top: 55px;
  right: 0;
  border-radius: 16px;
  padding: 10px 0;
  opacity: 0;
  visibility: hidden;
  transform: translateY(-15px);
  transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
  border: 1px solid rgba(230, 230, 250, 0.8);
}
.dropdown-content a {
  color: #6a1b9a;
  padding: 14px 22px;
  text-decoration: none;
  display: block;
  border-radius: 10px;
  margin: 5px 10px;
  font-size: 15px;
  transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
  font-weight: 500;
  letter-spacing: 0.3px;
}
.dropdown-content a:hover {
  background: linear-gradient(135deg, #f3e5f5 0%, #ede7f6 100%) !important;
  color: #4a148c;
  transform: translateX(5px);
  box-shadow: 0 2px 10px rgba(106, 27, 154, 0.1);
}
.dropdown:hover .dropdown-content {
  opacity: 1;
  visibility: visible;
  transform: translateY(0);
}
.logouts-btn {
  background: rgba(255, 255, 255, 0.1);
  color: white;
  padding: 12px 24px;
  border-radius: 24px;
  text-decoration: none;
  font-size: 16px;
  font-weight: 600;
  transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
  margin-left: 0px;
  margin-right: 30px;
  display: flex;
  align-items: center;
  gap: 10px;
  border: 1px solid rgba(255, 255, 255, 0.2);
  letter-spacing: 0.5px;
}
.logouts-btn:hover {
  background: rgba(255, 255, 255, 0.2) !important;
  transform: translateY(-3px);
  box-shadow: 0 10px 20px -5px rgba(0, 0, 0, 0.2);
  text-decoration: none;
}
.logouts-btn i {
  margin-right: 5px;
}
.navbar .auth-links {
  display: flex;
  gap: 20px;
  align-items: center;
  margin-right: 50px;
}
.navbar .auth-links a {
  text-decoration: none;
  color: white;
  padding: 12px 24px;
  border-radius: 24px;
  transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
  font-weight: 600;
  border: 1px solid rgba(255, 255, 255, 0.2);
  letter-spacing: 0.5px;
  background: rgba(255, 255, 255, 0.1);
}
.navbar .auth-links a:hover {
  background: rgba(255, 255, 255, 0.2);
  transform: translateY(-3px);
  box-shadow: 0 10px 20px -5px rgba(0, 0, 0, 0.2);
}
.container {
  max-width: 1300px;
  margin: 30px auto;
  padding: 20px;
 background-color: rgb(252, 252, 255);
  border-radius: 20px;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
}
h1 {
  color: #6a1b9a;
  text-align: center;
  margin-top: 30px;
  font-size: 2.5rem;
  font-weight: 700;
  letter-spacing: 0.5px;
  position: relative;
  padding-bottom: 15px;
}
h1::after {
  content: '';
  position: absolute;
  bottom: 0;
  left: 50%;
  transform: translateX(-50%);
  width: 80px;
  height: 3px;
  background: linear-gradient(90deg, #6a1b9a, #a15aff);
  border-radius: 3px;
}
.product-list {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 30px;
  margin-top: 40px;
}
.product {
  position: relative;
  background: white;
  border: none;
  border-radius: 16px;
  padding: 20px;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
  text-align: center;
  transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
  overflow: hidden;
}
.product:hover {
  transform: translateY(-10px);
  box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
}
.product::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 4px;
  background: #ffffff;
  opacity: 0;
  transition: opacity 0.4s ease;
}
.product:hover::before {
  opacity: 1;
}
.product img {
  max-width: 100%;
  height: 220px;
  object-fit: cover;
  border-radius: 12px;
  transition: all 0.4s ease;
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
  z-index: 1; /* Add this line to ensure image stays below wishlist button */
}
.product:hover img {
  transform: scale(1.05);
}
.product h3 {
  margin: 20px 0 10px;
  font-size: 20px;
  font-weight: 600;
  color: #4a148c;
}
.product p {
  margin: 10px 0;
  color: #555;
  font-size: 16px;
}
.product .old-price {
  text-decoration: line-through;
  color: #999;
  font-size: 14px;
  margin-right: 10px;
}
.discount {
  color: #a15aff;
  font-weight: 700;
  font-size: 18px;
  display: inline-block;
}
.no-search-message {
  text-align: center;
  font-size: 24px;
  color: #666;
  margin-top: 40px;
  display: none;
  font-weight: 500;
}
.slider {
  position: relative;
  width: 100%;
  margin: 40px auto;
  margin-top: 10px;
  overflow: hidden;
  border-radius: 10px;
  box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1);
}
.slides {
  display: flex;
  transition: transform 0.5s cubic-bezier(0.165, 0.84, 0.44, 1);
}
.slide {
  min-width: 100%;
  box-sizing: border-box;
  position: relative;
}
.slide img {
  width: 100%;
  height: auto;
  object-fit: cover;
}
.slide::after {
  content: '';
  position: absolute;
  bottom: 0;
  left: 0;
  width: 100%;
  height: 50%;
  background: linear-gradient(to top, rgba(0,0,0,0.5), transparent);
  z-index: 1;
}
.img {
  background-image: url('uploads/b6.jpg');
  background-size: cover;
  background-position: center;
  background-attachment: fixed;
  height: 40vh;
  opacity: 1.0;
  position: relative;
  border-radius: 0;
  margin: 40px 0;
}
.img::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: linear-gradient(135deg, rgba(106, 27, 154, 0.5), rgba(161, 90, 255, 0.3));
  z-index: 1;
}
.hamburger-menu {
  display: none;
  flex-direction: column;
  justify-content: space-between;
  width: 30px;
  height: 21px;
  cursor: pointer;
  z-index: 1001;
}
.hamburger-menu .bar {
  height: 3px;
  width: 100%;
  background-color: white;
  border-radius: 3px;
  transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
}
.hamburger-menu.active .bar:nth-child(1) {
  transform: translateY(9px) rotate(45deg);
}
.hamburger-menu.active .bar:nth-child(2) {
  opacity: 0;
}
.hamburger-menu.active .bar:nth-child(3) {
  transform: translateY(-9px) rotate(-45deg);
}
.mobile-nav {
  position: fixed;
  top: 0;
  left: -100%;
  width: 300px;
  height: 100vh;
  background: linear-gradient(135deg, #4a148c 0%, #7b1fa2 100%);
  z-index: 1000;
  transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
  padding-top: 80px;
  overflow-y: auto;
  box-shadow: 5px 0 30px rgba(0, 0, 0, 0.3);
}
.mobile-nav.active {
  left: 0;
}
.mobile-nav-links {
  display: flex;
  flex-direction: column;
  width: 100%;
}
.mobile-nav-links a {
  color: white;
  padding: 18px 24px;
  text-decoration: none;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
  transition: all 0.3s ease;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 12px;
  letter-spacing: 0.5px;
}
.mobile-nav-links a:hover {
  background-color: rgba(255, 255, 255, 0.1);
  padding-left: 32px;
}
.mobile-profile {
  padding: 20px 24px;
  color: white;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}
.mobile-profile-header {
  display: flex;
  align-items: center;
  cursor: pointer;
  padding: 10px 0;
  font-weight: 600;
  letter-spacing: 0.5px;
}
.mobile-profile-header i {
  margin-right: 14px;
}
.mobile-profile-content {
  display: none;
  padding-left: 20px;
  margin-top: 10px;
}
.mobile-profile-content a {
  color: white;
  padding: 12px 14px;
  display: block;
  text-decoration: none;
  transition: all 0.3s ease;
  font-weight: 500;
  border-radius: 10px;
  margin: 8px 0;
  letter-spacing: 0.3px;
}
.mobile-profile-content a:hover {
  background-color: rgba(255, 255, 255, 0.1);
  padding-left: 20px;
  transform: translateX(5px);
}
.mobile-auth-links {
  padding: 20px 24px;
}
.mobile-auth-links a {
  display: block;
  color: white;
  padding: 14px 20px;
  text-decoration: none;
  font-weight: 600;
  margin: 12px 0;
  border-radius: 24px;
  border: 1px solid rgba(255, 255, 255, 0.2);
  text-align: center;
  transition: all 0.3s ease;
  letter-spacing: 0.5px;
  background: rgba(255, 255, 255, 0.1);
}
.mobile-auth-links a:hover {
  background-color: rgba(255, 255, 255, 0.2);
  transform: translateY(-3px);
  box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
}
.overlay {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background-color: rgba(0, 0, 0, 0.6);
  z-index: 999;
  backdrop-filter: blur(5px);
  transition: all 0.3s ease;
}
@media screen and (max-width: 992px) {
  .footer-container {
    padding: 60px 40px 40px;
  }
  .container {
    padding: 15px;
  }
  .product-list {
    gap: 20px;
  }}
@media screen and (max-width: 768px) {
  .product img {
    height: 180px;
  }
  .product h3 {
    font-size: 18px;
  }
  .product p {
    font-size: 15px;
  }
  .navbar .left-links,
  .navbar .right-links {
    display: none;
  }
  .hamburger-menu {
    display: flex;
  } 
  .navbar .logo {
    font-size: 22px;
  }
  .navbar {
    padding: 15px 20px;
    justify-content: space-between;
    height: auto;
  }
  .dropdown-content {
    width: 100%;
    left: 0;
    right: auto;
  }
  .mobile-nav.active {
    left: 0;
    display: block;
  }
  
  h1 {
    font-size: 2rem;
  }
  .product-list {
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
  }
  .slider {
    margin: 30px auto;
  }
  .img {
    height: 35vh;
  }}

  .product-list {
    grid-template-columns: 1fr;
    gap: 25px;
  }
  .product img {
    height: 200px;
  }
  .navbar .logo {
    font-size: 20px;
  }
  .navbar .logo-text span.accent {
    font-size: 20px;
  }
  h1 {
    font-size: 1.75rem;
  }
  .img {
    height: 30vh;
  }
  .mobile-nav {
    width: 280px;
  }

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(20px); }
  to { opacity: 1; transform: translateY(0); }
}
.product {
  animation: fadeIn 0.5s ease-out;
  animation-fill-mode: both;
}
.product:nth-child(1) { animation-delay: 0.1s; }
.product:nth-child(2) { animation-delay: 0.2s; }
.product:nth-child(3) { animation-delay: 0.3s; }
.product:nth-child(4) { animation-delay: 0.4s; }
.product:nth-child(5) { animation-delay: 0.5s; }
.product:nth-child(6) { animation-delay: 0.6s; }
.product:nth-child(7) { animation-delay: 0.7s; }
.product:nth-child(8) { animation-delay: 0.8s; }
.btn {
  background: linear-gradient(135deg, #7b1fa2 0%, #a15aff 100%);
  color: white;
  border: none;
  padding: 12px 24px;
  border-radius: 24px;
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
  box-shadow: 0 4px 15px rgba(123, 31, 162, 0.3);
  letter-spacing: 0.5px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}
.btn:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 20px rgba(123, 31, 162, 0.4);
  background: linear-gradient(135deg, #8e24aa 0%, #b388ff 100%);
}
.btn i {
  transition: all 0.3s ease;
}
.btn:hover i {
  transform: translateX(4px);
}
.add-to-cart {
  background: linear-gradient(135deg, #7b1fa2 0%, #a15aff 100%);
  color: white;
  border: none;
  padding: 10px 20px;
  border-radius: 24px;
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
  box-shadow: 0 4px 15px rgba(123, 31, 162, 0.3);
  letter-spacing: 0.5px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  margin-top: 15px;
  width: 80%;
}
.add-to-cart:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 20px rgba(123, 31, 162, 0.4);
  background: linear-gradient(135deg, #8e24aa 0%, #b388ff 100%);
}
.add-to-cart i {
  transition: all 0.3s ease;
}
.add-to-cart:hover i {
  transform: translateX(4px);
}
.wishlist-btn {
  position: absolute;
  top: 15px;
  right: 15px;
  background-color: rgba(255, 255, 255, 0.8);
  color: #7b1fa2;
  border: none;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.3s ease;
  z-index: 10; /* Increase this value from 5 to 10 */
  box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
}
.wishlist-btn:hover {
  background-color: #f3e5f5;
  transform: scale(1.1);
}
.wishlist-btn i {
  font-size: 18px;
  transition: all 0.3s ease;
}
.wishlist-btn:hover i {
  color: #ff4081;
  transform: scale(1.1);
}
::-webkit-scrollbar {
  width: 10px;
}
::-webkit-scrollbar-track {
  background: #f1f1f1;
}
::-webkit-scrollbar-thumb {
  background: linear-gradient(135deg, #7b1fa2 0%, #a15aff 100%);
  border-radius: 10px;
}
::-webkit-scrollbar-thumb:hover {
  background: linear-gradient(135deg, #6a1b9a 0%, #9c27b0 100%);
}
.profile-section {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  margin-right: 50px;
}
.dropdown {
  position: relative;
  margin-left: 20px;
}
.dropdown-btn {
  background-color: rgba(255, 255, 255, 0.1) !important;
  color: white;
  border: none;
  padding: 10px 20px;
  cursor: pointer;
  border-radius: 24px;
  font-size: 16px;
  font-weight: 600;
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  display: flex;
  align-items: center;
  gap: 8px;
  border: 1px solid rgba(255, 255, 255, 0.2);
  letter-spacing: 0.5px;
}
.dropdown-btn:hover {
  background-color: rgba(255, 255, 255, 0.2) !important;
  transform: translateY(-3px);
  box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15);
  border: 1px solid rgba(255, 255, 255, 0.3);
}
.dropdown-content {
  position: absolute;
  background-color: white;
  color: #333;
  min-width: 200px;
  box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
  z-index: 1;
  top: 55px;
  right: 0;
  border-radius: 16px;
  padding: 12px 6px;
  opacity: 0;
  visibility: hidden;
  transform: translateY(-10px);
  transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
  border: 1px solid rgba(0, 0, 0, 0.08);
  overflow: hidden;
}
.dropdown-content a {
  color: #7b1fa2;
  padding: 14px 20px;
  text-decoration: none;
  display: block;
  border-radius: 12px;
  margin: 5px 8px;
  font-size: 15px;
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  font-weight: 500;
  position: relative;
  overflow: hidden;
  z-index: 1;
}
.dropdown-content a:before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 0;
  height: 100%;
  background-color: #f3e5f5;
  transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
  z-index: -1;
  border-radius: 12px;
}
.dropdown-content a:hover:before {
  width: 100%;
}
.dropdown-content a:hover {
  color: #6a1b9a;
  transform: translateX(5px);
}
.dropdown:hover .dropdown-content {
  opacity: 1;
  visibility: visible;
  transform: translateY(0);
}


/* Search Container Styles */
.search-container {
    flex: 1;
    max-width: 600px;
    margin: 0 20px;
    position: relative;
}

.search-form {
    width: 100%;
}

.search-input-container {
    position: relative;
    display: flex;
    align-items: center;
}

#search-input {
    width: 100%;
    padding: 10px 15px;
    padding-right: 40px;
    border-radius: 24px;
    border: 1px solid rgba(255, 255, 255, 0.3);
    background-color: rgba(255, 255, 255, 0.15);
    color: white;
    font-size: 14px;
    transition: all 0.3s ease;
    outline: none;
}

#search-input::placeholder {
    color: rgba(255, 255, 255, 0.7);
}

#search-input:focus {
    background-color: rgba(255, 255, 255, 0.25);
    border-color: rgba(255, 255, 255, 0.5);
    box-shadow: 0 0 10px rgba(255, 255, 255, 0.2);
}

.search-button {
    position: absolute;
    right: 10px;
    background: transparent;
    border: none;
    color: white;
    cursor: pointer;
    font-size: 16px;
}

.search-results {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border-radius: 8px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    max-height: 400px;
    overflow-y: auto;
    z-index: 1000;
    display: none;
}

.search-result-item {
    padding: 12px 15px;
    border-bottom: 1px solid #eee;
    cursor: pointer;
    transition: background-color 0.2s;
    display: flex;
    align-items: center;
}

.search-result-item:hover {
    background-color: #f5f5f5;
}

.search-result-item img {
    width: 40px;
    height: 40px;
    object-fit: cover;
    border-radius: 4px;
    margin-right: 12px;
}

.search-result-item .product-info {
    flex: 1;
}

.search-result-item .product-name {
    font-weight: 500;
    color: #333;
    margin-bottom: 4px;
}

.search-result-item .product-price {
    color: #6a1b9a;
    font-weight: 600;
}

.no-results {
    padding: 15px;
    color: #666;
    text-align: center;
}

/* Mobile search styles */
@media (max-width: 768px) {
    .search-container {
        position: absolute;
        top: 70px;
        left: 20px;
        right: 20px;
        margin: 0;
        z-index: 100;
        display: none;
    }
    
    .mobile-search-container.active {
        display: block;
    }
    
    #search-input {
        background-color: white;
        color: #333;
    }
    
    #search-input::placeholder {
        color: #999;
    }
    
    .search-button {
        color: #6a1b9a;
    }
}


.search-toggle {
    display: none;
    color: white;
    text-decoration: none;
    padding: 10px;
    border-radius: 50%;
    transition: all 0.3s ease;
}

@media (max-width: 768px) {
    .search-toggle {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .search-container {
        display: none;
    }
    
    .search-container.active {
        display: block;
    }
}

</style>
<div class="navbar">
<a href="index.php" style="text-decoration: none">
  <div class="logo">
  <img src="img/women.png"  class="logo-icon">  <!-- Using a gem/accessory-related icon instead of scissors -->
    <div class="logo-text">Sleek<span class="accent">Strands</span></div></div></a>
    <div class="hamburger-menu" id="hamburger-menu">
    <div class="bar"></div>
    <div class="bar"></div>
    <div class="bar"></div>
  </div>
  <div class="left-links">
    <a href="index.php#product-list">Products</a>
    <a href="index.php#contact-footer">Contact Us</a></div>

    <div class="search-container">
    <form action="search-results.php" method="get" class="search-form">
        <div class="search-input-container">
            <input type="text" name="q" id="search-input" placeholder="Search for products..." autocomplete="off">
            <button type="submit" class="search-button">
                <i class="fas fa-search"></i>
            </button>
        </div>
        <div class="search-results" id="search-results"></div>
    </form>
</div>
  <div class="right-links">
    <?php if ($is_logged_in): ?>
      <a href="cart.php" class="cart-icon-container">
        <i class="fas fa-shopping-cart"></i>
        <?php if ($is_logged_in): ?>
          <span class="cart-count">
            <?php
            $user_id = $_SESSION['user_id'];
            $cart_sql = "SELECT COUNT(*) AS cart_count FROM cart WHERE user_id = ?";
            $stmt = $conn->prepare($cart_sql);
            $stmt->bind_param("s", $user_id);
            $stmt->execute();
            $cart_result = $stmt->get_result();
            $cart_count = $cart_result->fetch_assoc()['cart_count'];
            echo $cart_count > 0 ? $cart_count : '0';?>
          </span>
        <?php endif; ?></a>

      <!-- Modify this section in navbar.php -->
      <a href="notifications.php" class="notification-icon-container">
    <i class="fas fa-bell notification-icon"></i>
    <?php 
    if ($is_logged_in) {
        // Count unread price drop notifications
        $unread_price_query = $conn->prepare("SELECT COUNT(*) as unread_count 
                                           FROM price_drop_notifications 
                                           WHERE user_id = ? AND is_read = 0");
        $unread_price_query->bind_param("i", $_SESSION['user_id']);
        $unread_price_query->execute();
        $unread_price_result = $unread_price_query->get_result();
        $unread_price_count = $unread_price_result->fetch_assoc()['unread_count'];
        
        // Count unread stock notifications - updated query to match what's actually displayed
       // In navbar.php, replace the stock notification count query with:
$unread_stock_query = $conn->prepare("SELECT COUNT(*) as unread_count 
FROM product_notifications 
WHERE user_id = ? AND is_read = 0");
$unread_stock_query->bind_param("i", $_SESSION['user_id']);
$unread_stock_query->execute();
$unread_stock_result = $unread_stock_query->get_result();
$unread_stock_count = $unread_stock_result->fetch_assoc()['unread_count'];
        
        // Calculate total unread notifications
        $total_unread = $unread_price_count + $unread_stock_count;
        
        // Display counter only if there are unread notifications
        if ($total_unread > 0): ?>
            <span class="notification-count"><?= $total_unread ?></span>
        <?php endif;
    }?>
</a>
      <a href="wishlist.php" class="wishlist-link">
        <i class="fas fa-heart"></i> </a>
      <div class="dropdown">
        <button class="dropdown-btn" id="profile-btn">
          <i class="fas fa-user"></i> <?php echo htmlspecialchars($username); ?>
        </button>
        <div class="dropdown-content" id="dropdown-content">
          <a href="your_profile.php"><i class="fas fa-user-circle"></i> Your Profile</a>
          <a href="editpro.php"><i class="fas fa-user-edit"></i> Edit Profile</a>
          <a href="orders.php"><i class="fas fa-box"></i> Orders</a>
          <a href="logout.php" class="logouts-btn">
        <i class="fas fa-sign-out-alt"></i> Sign Out</a>
        </div></div>  
    <?php else: ?>
      <div class="auth-links">
        <a href="login.php">Login</a>
        <a href="register.php">Register</a>
      </div>
    <?php endif; ?>
  </div></div>
<div class="mobile-nav" id="mobile-nav">
  <div class="mobile-nav-links">
    <a href="index.php">Home</a>
    <a href="index.php#product-list">Products</a>
    <a href="index.php#contact-footer">Contact Us</a>
    <a href="#" class="search-toggle" id="desktop-search-toggle">
    <i class="fas fa-search"></i>
</a>

<!-- Add this to mobile navbar (mobile-nav-links) -->
<a href="#" class="search-toggle" id="mobile-search-toggle">
    <i class="fas fa-search"></i> Search
</a>
    <?php if ($is_logged_in): ?>
      <a href="cart.php">
        <i class="fas fa-shopping-cart"></i> Cart
        <span class="mobile-cart-count">
          <?php echo $cart_count > 0 ? $cart_count : '0'; ?>
        </span></a>
        <a href="notifications.php">
    <i class="fas fa-bell"></i> Notifications
    <?php 
    if ($is_logged_in) {
        // Always display the counter, but control visibility with CSS
        echo '<span class="mobile-notification-count" style="' . ($total_unread > 0 ? 'display:inline-block;' : 'display:none;') . '">' . $total_unread . '</span>';
    }
    ?>
</a>

      <a href="wishlist.php">
        <i class="fas fa-heart"></i> Wishlist  </a>
      <div class="mobile-profile">
        <div class="mobile-profile-header" id="mobile-profile-header">
          <i class="fas fa-user"></i>
          <span><?php echo htmlspecialchars($username); ?></span></div>
        <div class="mobile-profile-content" id="mobile-profile-content">
          <a href="your_profile.php"><i class="fas fa-user-circle"></i> Your Profile</a>
          <a href="editpro.php"><i class="fas fa-user-edit"></i> Edit Profile</a>
          <a href="orders.php"><i class="fas fa-box"></i> Orders</a>
        </div></div>
      <a href="logout.php">
        <i class="fas fa-sign-out-alt"></i> Logout </a>
    <?php else: ?>
      <div class="mobile-auth-links">
        <a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
        <a href="register.php"><i class="fas fa-user-plus"></i> Register</a></div>
    <?php endif; ?>
  </div></div>
<div class="overlay" id="overlay"></div>
<script>
function addToCart(buttonElement) {
    var productId = buttonElement.getAttribute('data-product-id');
    var productName = buttonElement.getAttribute('data-product-name');
    var price = buttonElement.getAttribute('data-price');
    var xhr = new XMLHttpRequest();
    xhr.open('POST', 'add_to_cart.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onload = function() {
        if (xhr.status == 200) {
            // Update the cart count in the UI without showing an alert
            updateCartCount();
        } };
    xhr.send('product_id=' + productId + '&product_name=' + productName + '&price=' + price);}
function updateCartCount() {
    var cartIcon = document.querySelector('.cart-icon-container .cart-count');
    var xhr = new XMLHttpRequest();
    xhr.open('GET', 'get_cart_count.php', true);
    xhr.onload = function() {
        if (xhr.status == 200) {
            var count = xhr.responseText;
            if (count > 0) {
                cartIcon.innerHTML = count; // Update the cart count
                cartIcon.style.display = 'inline-block'; // Show cart count bubble
            } else {
                cartIcon.style.display = 'none'; // Hide cart count bubble
            }}};
    xhr.send();}
function toggleDropdown() {
    var dropdownContent = document.getElementById("dropdown-content");
    if (dropdownContent.style.display === "block") {
        return; }
    dropdownContent.style.display = "block";}
window.onclick = function(event) {
    var dropdown = document.querySelector(".dropdown");
    var dropdownContent = document.getElementById("dropdown-content");
    if (dropdown && dropdownContent && !dropdown.contains(event.target)) {
        dropdownContent.style.display = "none"; // Close dropdown
}};
document.addEventListener('DOMContentLoaded', function() {
    if (document.getElementById("profile-btn")) {
        document.getElementById("profile-btn").addEventListener("click", function(event) {
            event.stopPropagation(); // Prevent event from propagating and triggering window.onclick
            toggleDropdown(); // Toggle dropdown visibility
        });}
    if (document.getElementById("contact-us-btn")) {
        document.getElementById("contact-us-btn").addEventListener("click", function() {
            const contactUsSection = document.getElementById("contact-us-section");
            if (contactUsSection) {
                window.scrollTo({
                    top: contactUsSection.offsetTop,
                    behavior: "smooth"
                });}});}});
document.addEventListener('DOMContentLoaded', function() {
    const hamburger = document.getElementById('hamburger-menu');
    const mobileNav = document.getElementById('mobile-nav');
    const overlay = document.getElementById('overlay');
    const mobileProfileHeader = document.getElementById('mobile-profile-header');
    const mobileProfileContent = document.getElementById('mobile-profile-content');
        if (hamburger) {
        hamburger.addEventListener('click', function() {
            hamburger.classList.toggle('active');
            mobileNav.classList.toggle('active');
              if (mobileNav.classList.contains('active')) {
                overlay.style.display = 'block';
                document.body.style.overflow = 'hidden'; // Prevent scrolling
            } else {
                overlay.style.display = 'none';
                document.body.style.overflow = 'auto'; // Allow scrolling
            }
            console.log('Hamburger clicked, mobile-nav active: ' + mobileNav.classList.contains('active'));
        });}
        if (overlay) {
        overlay.addEventListener('click', function() {
            hamburger.classList.remove('active');
            mobileNav.classList.remove('active');
            overlay.style.display = 'none';
            document.body.style.overflow = 'auto';
        });  }
        if (mobileProfileHeader && mobileProfileContent) {
        mobileProfileHeader.addEventListener('click', function() {
            if (mobileProfileContent.style.display === 'block') {
                mobileProfileContent.style.display = 'none';
            } else {
                mobileProfileContent.style.display = 'block';
            }}); }
        window.addEventListener('resize', function() {
        if (window.innerWidth > 768 && mobileNav && hamburger) {
            hamburger.classList.remove('active');
            mobileNav.classList.remove('active');
            if (overlay) overlay.style.display = 'none';
            document.body.style.overflow = 'auto';
        } });
        const mobileNavLinks = document.querySelectorAll('.mobile-nav-links a');
    mobileNavLinks.forEach(function(link) {
        link.addEventListener('click', function() {
            if (hamburger && mobileNav && overlay) {
                hamburger.classList.remove('active');
                mobileNav.classList.remove('active');
                overlay.style.display = 'none';
                document.body.style.overflow = 'auto';
            }});});});
// Add this JavaScript at the end of your HTML file, just before the closing </body> tag
document.addEventListener('DOMContentLoaded', function() {
  const navbar = document.querySelector('.navbar');
  window.addEventListener('scroll', function() {
    if (window.scrollY > 50) {
      navbar.classList.add('navbar-scrolled');
    } else {
      navbar.classList.remove('navbar-scrolled');
    }});});
   // Search functionality
document.addEventListener('DOMContentLoaded', function() {
    const searchForm = document.querySelector('.search-form');
    const searchInput = document.getElementById('search-input');
    const searchResults = document.getElementById('search-results');
    
    // Live search functionality
    if (searchInput) {
        let searchTimeout;
        
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            
            const query = this.value.trim();
            
            if (query.length < 2) {
                searchResults.style.display = 'none';
                return;
            }
            
            searchTimeout = setTimeout(() => {
                fetchSearchResults(query);
            }, 300);
        });
        
        // Hide results when clicking outside
        document.addEventListener('click', function(e) {
            if (!searchForm.contains(e.target)) {
                searchResults.style.display = 'none';
            }
        });
        
        // Show results when input is focused and has value
        searchInput.addEventListener('focus', function() {
            if (this.value.trim().length >= 2) {
                fetchSearchResults(this.value.trim());
            }
        });
    }
    
    function fetchSearchResults(query) {
        fetch(`search.php?q=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.results.length > 0) {
                    displaySearchResults(data.results);
                } else {
                    displayNoResults();
                }
            })
            .catch(error => {
                console.error('Search error:', error);
                displayNoResults();
            });
    }
    
    function displaySearchResults(results) {
        searchResults.innerHTML = '';
        
        results.forEach(result => {
            const resultItem = document.createElement('div');
            resultItem.className = 'search-result-item';
            resultItem.innerHTML = `
                <img src="${result.image}" alt="${result.name}">
                <div class="product-info">
                    <div class="product-name">${result.name}</div>
                    <div class="product-price">₹${result.price}</div>
                </div>
            `;
            
            // When clicking a search result, go to the full search results page
            resultItem.addEventListener('click', function() {
                window.location.href = `search-results.php?q=${encodeURIComponent(result.name)}`;
            });
            
            searchResults.appendChild(resultItem);
        });
        
        searchResults.style.display = 'block';
    }
    
    function displayNoResults() {
        searchResults.innerHTML = '<div class="no-results">No products found</div>';
        searchResults.style.display = 'block';
    }
});
</script>