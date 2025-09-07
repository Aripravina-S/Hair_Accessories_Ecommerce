<!DOCTYPE html>
<html>
<head>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<style>
    /* Use more specific class names to prevent style conflicts */
    .premium_testimonial_section {
        padding: 40px 0;
        font-family: 'Arial', sans-serif; /* Using web-safe font as backup */
    }
    
    .premium_testimonial_section * {
        box-sizing: border-box; /* Contain box model to this component */
    }
    
    .premium_testimonial_heading {
        color: #5c1191;
        text-align: center;
        font-size: 36px;
        margin-bottom: 40px;
        font-weight: 700;
        position: relative;
        padding-bottom: 15px;
    }
    
    .premium_testimonial_heading::after {
        content: "";
        position: absolute;
        width: 100px;
        height: 3px;
        background: linear-gradient(90deg, transparent, #5c1191, transparent);
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
    }
    
    .premium_testimonial_wrapper {
        display: flex;
        justify-content: center;
        align-items: center;
        padding: 20px 0 50px;
    }
    
    .premium_testimonial_container {
        width: 95%;
        max-width: 850px;
        background: rgb(92, 17, 145);
        padding: 50px 40px 40px;
        border-radius: 20px;
        position: relative;
        box-shadow: 
            0 20px 40px rgba(92, 17, 145, 0.3),
            0 0 80px rgba(92, 17, 145, 0.1),
            inset 0 1px 1px rgba(255, 255, 255, 0.2);
        text-align: center;
        overflow: hidden;
        transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }
    
    .premium_testimonial_container::before {
        content: "";
        position: absolute;
        top: -10px;
        left: -10px;
        right: -10px;
        height: 10px;
        background: linear-gradient(90deg, rgba(255,255,255,0), rgba(255,255,255,0.3), rgba(255,255,255,0));
        border-radius: 50%;
        filter: blur(5px);
    }
    
    .premium_testimonial_container:hover {
        transform: translateY(-15px);
        box-shadow: 
            0 30px 60px rgba(92, 17, 145, 0.4),
            0 0 100px rgba(92, 17, 145, 0.2),
            inset 0 1px 1px rgba(255, 255, 255, 0.3);
    }
    
    .premium_testimonial_item {
        display: none;
        opacity: 0;
        transition: opacity 0.8s ease;
    }
    
    .premium_testimonial_item.active {
        display: block;
        opacity: 1;
        animation: premium_testimonial_fade 0.8s ease;
    }
    
    @keyframes premium_testimonial_fade {
        0% { transform: scale(0.96); opacity: 0; }
        100% { transform: scale(1); opacity: 1; }
    }
    
    .premium_testimonial_quote_icon {
        font-size: 32px;
        color: rgba(255, 255, 255, 0.2);
        margin-bottom: 20px;
        display: inline-block;
    }
    
    .premium_testimonial_quote {
        font-size: 20px;
        font-style: italic;
        line-height: 1.8;
        margin-bottom: 30px;
        color: #ffffff;
        font-weight: 300;
        position: relative;
        z-index: 1;
    }
    
    .premium_testimonial_quote::after {
        content: "";
        position: absolute;
        bottom: -15px;
        left: 50%;
        transform: translateX(-50%);
        width: 60px;
        height: 3px;
        background: rgba(255, 255, 255, 0.3);
        border-radius: 3px;
    }
    
    .premium_testimonial_author {
        font-weight: 600;
        color: #f3e0ff;
        font-size: 20px;
        letter-spacing: 1px;
        margin-top: 25px;
        position: relative;
    }
    
    .premium_testimonial_pagination {
        display: flex;
        justify-content: center;
        align-items: center;
        margin: 30px 0 5px;
        gap: 8px;
    }
    
    .premium_testimonial_dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.3);
        transition: all 0.3s ease;
        cursor: pointer;
    }
    
    .premium_testimonial_dot.active {
        width: 20px;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.8);
    }
    
    .premium_testimonial_controls {
        position: absolute;
        width: 100%;
        left: 0;
        top: 50%;
        transform: translateY(-50%);
        display: flex;
        justify-content: space-between;
        padding: 0 20px;
        z-index: 10;
        box-sizing: border-box;
    }
    
    .premium_testimonial_btn {
        cursor: pointer;
        background: rgba(255, 255, 255, 0.15);
        border: none;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 16px;
        transition: all 0.3s ease;
        backdrop-filter: blur(5px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    }
    
    .premium_testimonial_btn:hover {
        background: rgba(255, 255, 255, 0.25);
        transform: scale(1.1);
    }
    
    .premium_testimonial_shine {
        position: absolute;
        top: 0;
        left: -100%;
        width: 50%;
        height: 100%;
        background: linear-gradient(
            90deg,
            rgba(255, 255, 255, 0) 0%,
            rgba(255, 255, 255, 0.1) 50%,
            rgba(255, 255, 255, 0) 100%
        );
        transform: skewX(-25deg);
        animation: premium_testimonial_shine 8s infinite;
    }
    
    @keyframes premium_testimonial_shine {
        0% { left: -100%; }
        20% { left: 100%; }
        100% { left: 100%; }
    }
    
    @media (max-width: 768px) {
        .premium_testimonial_container {
            padding: 40px 30px 30px;
        }
        .premium_testimonial_quote {
            font-size: 18px;
        }
        .premium_testimonial_controls {
            padding: 0 10px;
        }
    }
    
    @media (max-width: 480px) {
        .premium_testimonial_container {
            padding: 30px 25px 25px;
        }
        .premium_testimonial_quote {
            font-size: 16px;
        }
        .premium_testimonial_author {
            font-size: 18px;
        }
        .premium_testimonial_heading {
            font-size: 28px;
        }
    }
</style>

<div class="premium_testimonial_section">
    <h1 class="premium_testimonial_heading">What People Say About Us</h1>
    <div class="premium_testimonial_wrapper">
        <div class="premium_testimonial_container">
            <div class="premium_testimonial_shine"></div>
            
            <div class="premium_testimonial_item active">
                <div class="premium_testimonial_quote_icon"><i class="fas fa-quote-left"></i></div>
                <p class="premium_testimonial_quote">"This is the best service I have ever used. Highly recommended!"</p>
                <p class="premium_testimonial_author">- John Doe</p>
            </div>
            <div class="premium_testimonial_item">
                <div class="premium_testimonial_quote_icon"><i class="fas fa-quote-left"></i></div>
                <p class="premium_testimonial_quote">"Fantastic experience! Will definitely use again."</p>
                <p class="premium_testimonial_author">- Jane Smith</p>
            </div>
            <div class="premium_testimonial_item">
                <div class="premium_testimonial_quote_icon"><i class="fas fa-quote-left"></i></div>
                <p class="premium_testimonial_quote">"Absolutely wonderful! The customer support was top-notch."</p>
                <p class="premium_testimonial_author">- Mark Wilson</p>
            </div>
            <div class="premium_testimonial_item">
                <div class="premium_testimonial_quote_icon"><i class="fas fa-quote-left"></i></div>
                <p class="premium_testimonial_quote">"Fast delivery and amazing discounts. Will be a regular customer!"</p>
                <p class="premium_testimonial_author">- Priya Verma</p>
            </div>
            <div class="premium_testimonial_item">
                <div class="premium_testimonial_quote_icon"><i class="fas fa-quote-left"></i></div>
                <p class="premium_testimonial_quote">"The website is easy to navigate, and checkout is hassle-free."</p>
                <p class="premium_testimonial_author">- Nidhi Chauhan</p>
            </div>
            <div class="premium_testimonial_item">
                <div class="premium_testimonial_quote_icon"><i class="fas fa-quote-left"></i></div>
                <p class="premium_testimonial_quote">"Customer support is very responsive. They solved my issue quickly!"</p>
                <p class="premium_testimonial_author">- Rajesh Kumar</p>
            </div>
            <div class="premium_testimonial_item">
                <div class="premium_testimonial_quote_icon"><i class="fas fa-quote-left"></i></div>
                <p class="premium_testimonial_quote">"I love the variety of products. Something for everyone!"</p>
                <p class="premium_testimonial_author">- Kavita Joshi</p>
            </div>

            <div class="premium_testimonial_pagination">
                <span class="premium_testimonial_dot active" onclick="premiumTestimonialShow(0)"></span>
                <span class="premium_testimonial_dot" onclick="premiumTestimonialShow(1)"></span>
                <span class="premium_testimonial_dot" onclick="premiumTestimonialShow(2)"></span>
                <span class="premium_testimonial_dot" onclick="premiumTestimonialShow(3)"></span>
                <span class="premium_testimonial_dot" onclick="premiumTestimonialShow(4)"></span>
                <span class="premium_testimonial_dot" onclick="premiumTestimonialShow(5)"></span>
                <span class="premium_testimonial_dot" onclick="premiumTestimonialShow(6)"></span>
            </div>

            <div class="premium_testimonial_controls">
                <button class="premium_testimonial_btn" onclick="premiumTestimonialPrev()"><i class="fas fa-chevron-left"></i></button>
                <button class="premium_testimonial_btn" onclick="premiumTestimonialNext()"><i class="fas fa-chevron-right"></i></button>
            </div>
        </div>
    </div>
</div>

<script>
    // Using unique function names to avoid conflicts
    let premiumTestimonialCurrent = 0;
    const premiumTestimonialItems = document.querySelectorAll('.premium_testimonial_item');
    const premiumTestimonialDots = document.querySelectorAll('.premium_testimonial_dot');
    
    function premiumTestimonialShow(index) {
        premiumTestimonialItems.forEach(item => {
            item.classList.remove('active');
        });
        premiumTestimonialDots.forEach(dot => {
            dot.classList.remove('active');
        });
        
        premiumTestimonialItems[index].classList.add('active');
        premiumTestimonialDots[index].classList.add('active');
        premiumTestimonialCurrent = index;
    }
    
    function premiumTestimonialNext() {
        premiumTestimonialCurrent = (premiumTestimonialCurrent + 1) % premiumTestimonialItems.length;
        premiumTestimonialShow(premiumTestimonialCurrent);
    }
    
    function premiumTestimonialPrev() {
        premiumTestimonialCurrent = (premiumTestimonialCurrent - 1 + premiumTestimonialItems.length) % premiumTestimonialItems.length;
        premiumTestimonialShow(premiumTestimonialCurrent);
    }
    
    // Auto rotate testimonials
    let premiumTestimonialInterval = setInterval(premiumTestimonialNext, 5000);
    
    // Pause rotation on hover
    document.querySelector('.premium_testimonial_container').addEventListener('mouseenter', () => {
        clearInterval(premiumTestimonialInterval);
    });
    
    document.querySelector('.premium_testimonial_container').addEventListener('mouseleave', () => {
        premiumTestimonialInterval = setInterval(premiumTestimonialNext, 5000);
    });
</script>