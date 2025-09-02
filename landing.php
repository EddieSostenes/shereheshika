<?php
require_once __DIR__ . "/includes/lang.php";
require_once __DIR__ . "/includes/db.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// If user is already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

// Fetch card designs for display
$card_designs = $conn->query("SELECT * FROM card_designs WHERE is_active = 1 ORDER BY category, price ASC LIMIT 12");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shereheshika - Professional Event Management Platform</title>
    <meta name="description" content="Create stunning digital invitations, manage RSVPs, and track attendance with Shereheshika's professional event management platform in Tanzania.">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        /* Enhanced styles for Shereheshika Landing Page */
        :root {
            --primary-gradient: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 50%, #06b6d4 100%);
            --secondary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --accent-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: var(--font-family);
            line-height: 1.6;
            color: var(--gray-700);
            overflow-x: hidden;
        }
        
        /* Navigation */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            padding: 1rem 0;
            transition: all 0.3s ease;
        }
        
        .navbar.scrolled {
            background: rgba(255, 255, 255, 0.98);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        
        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .navbar-brand {
            display: flex;
            align-items: center;
            text-decoration: none;
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--primary-color);
        }
        
        .navbar-brand img {
            height: 40px;
            margin-right: 12px;
        }
        
        .navbar-nav {
            display: flex;
            align-items: center;
            gap: 2rem;
            list-style: none;
        }
        
        .nav-link {
            color: var(--gray-600);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--primary-color);
            transition: width 0.3s ease;
        }
        
        .nav-link:hover {
            color: var(--primary-color);
        }
        
        .nav-link:hover::after {
            width: 100%;
        }
        
        .mobile-menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--gray-600);
            cursor: pointer;
        }
        
        /* Hero Section */
        .hero {
            min-height: 100vh;
            display: flex;
            align-items: center;
            background: var(--primary-gradient);
            color: var(--white);
            position: relative;
            overflow: hidden;
            padding-top: 80px;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 1000"><circle cx="200" cy="200" r="100" fill="rgba(255,255,255,0.1)"/><circle cx="800" cy="300" r="150" fill="rgba(255,255,255,0.05)"/><circle cx="400" cy="700" r="120" fill="rgba(255,255,255,0.08)"/><circle cx="600" cy="100" r="80" fill="rgba(255,255,255,0.06)"/></svg>');
            animation: float 20s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            33% { transform: translateY(-30px) rotate(120deg); }
            66% { transform: translateY(20px) rotate(240deg); }
        }
        
        .hero-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
            position: relative;
            z-index: 2;
        }
        
        .hero-content {
            text-align: center;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .hero h1 {
            font-size: 4rem;
            font-weight: 800;
            margin-bottom: 1.5rem;
            color: var(--white);
            line-height: 1.1;
            animation: fadeInUp 1s ease-out;
        }
        
        .hero p {
            font-size: 1.25rem;
            margin-bottom: 2rem;
            opacity: 0.9;
            line-height: 1.6;
            animation: fadeInUp 1s ease-out 0.2s both;
        }
        
        .hero-buttons {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 2rem;
            animation: fadeInUp 1s ease-out 0.4s both;
        }
        
        .hero-features {
            display: flex;
            justify-content: center;
            gap: 2rem;
            margin-top: 3rem;
            animation: fadeInUp 1s ease-out 0.6s both;
        }
        
        .hero-feature {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Enhanced Features Section */
        .features {
            padding: 6rem 0;
            background: var(--gray-50);
            position: relative;
        }
        
        .features::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 100px;
            background: linear-gradient(180deg, var(--white) 0%, transparent 100%);
        }
        
        .section-header {
            text-align: center;
            margin-bottom: 4rem;
        }
        
        .section-header h2 {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 1rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .section-header p {
            font-size: 1.25rem;
            color: var(--gray-600);
            max-width: 600px;
            margin: 0 auto;
        }
        
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .feature-card {
            background: var(--white);
            padding: 2.5rem;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }
        
        .feature-icon {
            width: 80px;
            height: 80px;
            background: var(--primary-gradient);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: var(--white);
            margin-bottom: 1.5rem;
        }
        
        .feature-card h4 {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--gray-900);
        }
        
        .feature-card p {
            color: var(--gray-600);
            line-height: 1.6;
        }
        
        /* Event Templates Section */
        .event-templates {
            padding: 6rem 0;
            background: var(--white);
        }
        
        /* Card Designs Section */
        .card-designs {
            padding: 6rem 0;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            position: relative;
        }
        
        .card-designs::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 100px;
            background: linear-gradient(180deg, var(--white) 0%, transparent 100%);
        }
        
        .card-designs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .card-design-item {
            background: var(--white);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            position: relative;
            group: hover;
        }
        
        .card-design-item:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.2);
        }
        
        .card-design-image {
            width: 100%;
            height: 220px;
            object-fit: cover;
            background: linear-gradient(45deg, var(--primary-color), var(--accent-color));
            position: relative;
        }
        
        .card-design-placeholder {
            width: 100%;
            height: 220px;
            background: linear-gradient(45deg, var(--primary-color), var(--accent-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            position: relative;
        }
        
        .card-design-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(0,0,0,0.3), rgba(0,0,0,0.1));
            opacity: 0;
            transition: opacity 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .card-design-item:hover .card-design-overlay {
            opacity: 1;
        }
        
        .preview-btn {
            background: rgba(255, 255, 255, 0.9);
            color: var(--primary-color);
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }
        
        .preview-btn:hover {
            background: white;
            transform: scale(1.05);
        }
        
        .card-design-content {
            padding: 1.5rem;
        }
        
        .card-design-category {
            background: var(--primary-color);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            display: inline-block;
            margin-bottom: 0.75rem;
        }
        
        .card-design-title {
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--gray-900);
            line-height: 1.3;
        }
        
        .card-design-price {
            font-size: 1.4rem;
            font-weight: 800;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.75rem;
        }
        
        .card-design-description {
            color: var(--gray-600);
            font-size: 0.85rem;
            line-height: 1.5;
            margin-bottom: 1rem;
        }
        
        .card-design-features {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .card-design-features li {
            padding: 0.2rem 0;
            font-size: 0.75rem;
            color: var(--gray-600);
            display: flex;
            align-items: center;
        }
        
        .card-design-features i {
            color: var(--success-color);
            margin-right: 0.5rem;
            width: 12px;
            font-size: 0.7rem;
        }
        
        .card-design-actions {
            margin-top: 1rem;
            display: flex;
            gap: 0.5rem;
        }
        
        .card-design-btn {
            flex: 1;
            padding: 0.75rem;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-primary-card {
            background: var(--primary-gradient);
            color: white;
        }
        
        .btn-primary-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(37, 99, 235, 0.3);
        }
        
        .btn-secondary-card {
            background: var(--gray-100);
            color: var(--gray-700);
            border: 1px solid var(--gray-200);
        }
        
        .btn-secondary-card:hover {
            background: var(--gray-200);
        }
        
        .card-designs-cta {
            text-align: center;
            margin-top: 3rem;
        }
        
        .card-designs-cta p {
            color: var(--gray-600);
            margin-bottom: 1.5rem;
        }
        
        .template-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 2rem;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .template-card {
            background: var(--white);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            position: relative;
        }
        
        .template-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }
        
        .template-image {
            height: 200px;
            background: var(--secondary-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: white;
            position: relative;
        }
        
        .template-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: rgba(255,255,255,0.9);
            color: var(--primary-color);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
        }
        
        .template-content {
            padding: 2rem;
        }
        
        .template-price {
            font-size: 2rem;
            font-weight: 800;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }
        
        .template-features {
            list-style: none;
            padding: 0;
            margin: 1.5rem 0;
        }
        
        .template-features li {
            padding: 0.5rem 0;
            color: var(--gray-600);
            display: flex;
            align-items: center;
        }
        
        .template-features i {
            color: var(--success-color);
            margin-right: 0.75rem;
            width: 16px;
        }
        

        
        /* Stats Section */
        .stats-section {
            padding: 6rem 0;
            background: var(--primary-gradient);
            color: var(--white);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .stat-card {
            text-align: center;
            padding: 2rem;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .stat-number {
            font-size: 3rem;
            font-weight: 800;
            display: block;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            font-size: 1rem;
            opacity: 0.9;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        /* Testimonials Section */
        .testimonials {
            padding: 6rem 0;
            background: var(--white);
        }
        
        .testimonial-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .testimonial-card {
            background: var(--white);
            padding: 2.5rem;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            position: relative;
        }
        
        .testimonial-card::before {
            content: '"';
            position: absolute;
            top: -10px;
            left: 2rem;
            font-size: 4rem;
            color: var(--primary-color);
            font-weight: 800;
        }
        
        .stars {
            display: flex;
            gap: 0.25rem;
            margin-bottom: 1rem;
        }
        
        .star {
            color: #fbbf24;
            font-size: 1.25rem;
        }
        
        .testimonial-text {
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 1.5rem;
            color: var(--gray-700);
        }
        
        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .author-avatar {
            width: 50px;
            height: 50px;
            background: var(--primary-gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
        }
        
        .author-info strong {
            display: block;
            color: var(--gray-900);
        }
        
        .author-info small {
            color: var(--gray-600);
        }
        
        /* Contact Section */
        .contact-section {
            padding: 6rem 0;
            background: var(--gray-900);
            color: var(--white);
        }
        
        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .contact-info {
            space-y: 2rem;
        }
        
        .contact-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .contact-icon {
            width: 50px;
            height: 50px;
            background: var(--primary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
        }
        
        .contact-item h4 {
            color: white;
            margin-bottom: 0.5rem;
        }
        
        .contact-item p {
            color: rgba(255,255,255,0.8);
            margin: 0;
        }
        
        .map-container {
            height: 400px;
            border-radius: 20px;
            overflow: hidden;
            background: var(--gray-700);
        }
        
        .map-container iframe {
            width: 100%;
            height: 100%;
            border: none;
        }
        
        /* WhatsApp Float */
        .whatsapp-float {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            background: #25d366;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            text-decoration: none;
            box-shadow: 0 4px 20px rgba(37, 211, 102, 0.4);
            z-index: 1000;
            transition: all 0.3s ease;
            animation: pulse 2s infinite;
        }
        
        .whatsapp-float:hover {
            transform: scale(1.1);
            color: white;
        }
        
        @keyframes pulse {
            0% { box-shadow: 0 4px 20px rgba(37, 211, 102, 0.4); }
            50% { box-shadow: 0 4px 30px rgba(37, 211, 102, 0.8); }
            100% { box-shadow: 0 4px 20px rgba(37, 211, 102, 0.4); }
        }
        
        /* CTA Section */
        .cta-section {
            padding: 6rem 0;
            background: var(--primary-gradient);
            color: white;
            text-align: center;
        }
        
        .cta-content {
            max-width: 800px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .cta-content h2 {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 1rem;
            color: white;
        }
        
        .cta-content p {
            font-size: 1.25rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }
        
        .cta-buttons {
            display: flex;
            justify-content: center;
            gap: 1rem;
        }
        
        /* Footer */
        .footer {
            padding: 3rem 0;
            background: var(--gray-900);
            color: var(--gray-300);
        }
        
        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .footer-brand {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .footer-brand img {
            height: 30px;
        }
        
        .footer-brand span {
            color: white;
            font-weight: 800;
            font-size: 1.25rem;
        }
        
        .footer-info p {
            margin: 0.5rem 0;
            font-size: 0.9rem;
        }
        
        .social-links {
            display: flex;
            gap: 1rem;
        }
        
        .social-links a {
            width: 40px;
            height: 40px;
            background: var(--gray-700);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gray-400);
            text-decoration: none;
            transition: all 0.3s ease;
        }
        
        .social-links a:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .mobile-menu-toggle {
                display: block;
            }
            
            .navbar-nav {
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: rgba(255, 255, 255, 0.98);
                backdrop-filter: blur(20px);
                flex-direction: column;
                padding: 2rem;
                gap: 1rem;
                transform: translateY(-100%);
                opacity: 0;
                visibility: hidden;
                transition: all 0.3s ease;
            }
            
            .navbar-nav.active {
                transform: translateY(0);
                opacity: 1;
                visibility: visible;
            }
            
            .hero h1 {
                font-size: 2.5rem;
            }
            
            .hero p {
                font-size: 1.125rem;
            }
            
            .hero-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .hero-features {
                flex-direction: column;
                gap: 1rem;
            }
            
            .section-header h2 {
                font-size: 2rem;
            }
            
            .feature-grid,
            .template-grid,
            .testimonial-grid {
                grid-template-columns: 1fr;
            }
            
            .contact-grid {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .cta-content h2 {
                font-size: 2rem;
            }
            
            .cta-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .footer-content {
                flex-direction: column;
                gap: 2rem;
                text-align: center;
            }
            
            .whatsapp-float {
                bottom: 20px;
                right: 20px;
                width: 50px;
                height: 50px;
                font-size: 1.25rem;
            }
            
            .nav-container {
                padding: 0 1rem;
            }
            
            .hero-container,
            .section-header,
            .cta-content {
                padding: 0 1rem;
            }
        }
        
        @media (max-width: 480px) {
            .hero h1 {
                font-size: 2rem;
            }
            
            .section-header h2 {
                font-size: 1.75rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .feature-card,
            .template-card,
            .testimonial-card {
                padding: 1.5rem;
            }
        }
        
        /* Scroll animations */
        .scroll-animate {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.6s ease;
        }
        
        .scroll-animate.animate {
            opacity: 1;
            transform: translateY(0);
        }
    </style>
</head>
<body>
    <!-- WhatsApp Floating Button -->
    <a href="https://wa.me/255692983278" target="_blank" class="whatsapp-float" title="Chat with us on WhatsApp">
        <i class="fab fa-whatsapp"></i>
    </a>

    <!-- Navigation -->
    <nav class="navbar" id="navbar">
        <div class="nav-container">
            <a href="#" class="navbar-brand">
                <img src="assets/images/Shereheshika_logo.png" alt="Shereheshika Logo">
                <!-- <span>Shereheshika</span> -->
            </a>
            
            <button class="mobile-menu-toggle" id="mobileMenuToggle">
                <i class="fas fa-bars"></i>
            </button>
            
            <ul class="navbar-nav" id="navbarNav">
                <li><a href="#features" class="nav-link">Features</a></li>
                <li><a href="#templates" class="nav-link">Templates</a></li>
                <li><a href="#card-designs" class="nav-link">Card Designs</a></li>
                <li><a href="#contact" class="nav-link">Contact</a></li>
                <li><a href="login.php" class="btn btn-secondary btn-sm">Login</a></li>
                <li><a href="register.php" class="btn btn-primary btn-sm">Get Started</a></li>
            </ul>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-container">
            <div class="hero-content">
                <h1>Shereheshika</h1>
                <p>Transform your events with Shereheshika's comprehensive digital platform. From stunning invitations to seamless check-ins, we handle every detail so you can focus on creating memorable experiences in Tanzania.</p>
                
                <div class="hero-buttons">
                    <a href="register.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-rocket"></i> Start Planning Now
                    </a>
                    <a href="#templates" class="btn btn-secondary btn-lg">
                        <i class="fas fa-eye"></i> View Templates
                    </a>
                </div>
                
                <div class="hero-features">
                    <div class="hero-feature">
                        <i class="fas fa-check"></i> Professional Templates
                    </div>
                    <div class="hero-feature">
                        <i class="fas fa-check"></i> Instant Setup
                    </div>
                    <div class="hero-feature">
                        <i class="fas fa-check"></i> 24/7 Support
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Enhanced Features Section -->
    <section id="features" class="features">
        <div class="section-header scroll-animate">
            <h2>Everything you need for successful events</h2>
            <p>Powerful features designed specifically for Tanzanian event organizers.</p>
        </div>
        
        <div class="feature-grid">
            <div class="feature-card scroll-animate">
                <div class="feature-icon">
                    <i class="fas fa-mobile-alt"></i>
                </div>
                <h4>Digital Invitations</h4>
                <p>Create beautiful, branded digital invitations that work perfectly on all devices. Send via SMS, WhatsApp, or email with professional templates.</p>
            </div>
            
            <div class="feature-card scroll-animate">
                <div class="feature-icon">
                    <i class="fas fa-qrcode"></i>
                </div>
                <h4>QR Code Check-in</h4>
                <p>Streamline guest entry with QR codes. Perfect for weddings, corporate events, and conferences in Dar es Salaam and beyond.</p>
            </div>
            
            <div class="feature-card scroll-animate">
                <div class="feature-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h4>Real-time Analytics</h4>
                <p>Track RSVPs, attendance, and engagement with comprehensive analytics designed for Tanzanian event needs.</p>
            </div>
            
            <div class="feature-card scroll-animate">
                <div class="feature-icon">
                    <i class="fas fa-users"></i>
                </div>
                <h4>Guest Management</h4>
                <p>Organize guest lists, track responses, send reminders in Swahili or English, and manage attendee information seamlessly.</p>
            </div>
            
            <div class="feature-card scroll-animate">
                <div class="feature-icon">
                    <i class="fas fa-sms"></i>
                </div>
                <h4>SMS & WhatsApp</h4>
                <p>Reach your guests through their preferred channels with automated SMS and WhatsApp integration for Tanzanian networks.</p>
            </div>
            
            <div class="feature-card scroll-animate">
                <div class="feature-icon">
                    <i class="fas fa-globe"></i>
                </div>
                <h4>Multi-language Support</h4>
                <p>Full support for English and Swahili, making your events accessible to all Tanzanian communities.</p>
            </div>
        </div>
    </section>

    <!-- Event Templates Section -->
    <section id="templates" class="event-templates">
        <div class="section-header scroll-animate">
            <h2>Professional Event Templates</h2>
            <p>Choose from our carefully crafted templates designed for Tanzanian events</p>
        </div>
        
        <div class="template-grid">
            <div class="template-card scroll-animate">
                <div class="template-image">
                    <i class="fas fa-heart"></i>
                    <div class="template-badge">Most Popular</div>
                </div>
                <div class="template-content">
                    <h4>Wedding Package</h4>
                    <div class="template-price">TZS 150,000</div>
                    <p>Perfect for traditional and modern Tanzanian weddings</p>
                    <ul class="template-features">
                        <li><i class="fas fa-check"></i> Up to 500 guests</li>
                        <li><i class="fas fa-check"></i> Custom wedding design</li>
                        <li><i class="fas fa-check"></i> RSVP management</li>
                        <li><i class="fas fa-check"></i> QR code check-in</li>
                        <li><i class="fas fa-check"></i> Photo gallery integration</li>
                        <li><i class="fas fa-check"></i> WhatsApp notifications</li>
                    </ul>
                    <a href="register.php" class="btn btn-primary w-100">Choose Template</a>
                </div>
            </div>
            
            <div class="template-card scroll-animate">
                <div class="template-image">
                    <i class="fas fa-briefcase"></i>
                </div>
                <div class="template-content">
                    <h4>Corporate Events</h4>
                    <div class="template-price">TZS 200,000</div>
                    <p>Professional solution for business events and conferences</p>
                    <ul class="template-features">
                        <li><i class="fas fa-check"></i> Up to 1000 guests</li>
                        <li><i class="fas fa-check"></i> Company branding</li>
                        <li><i class="fas fa-check"></i> Advanced analytics</li>
                        <li><i class="fas fa-check"></i> Badge printing integration</li>
                        <li><i class="fas fa-check"></i> Session management</li>
                        <li><i class="fas fa-check"></i> Networking features</li>
                    </ul>
                    <a href="register.php" class="btn btn-primary w-100">Choose Template</a>
                </div>
            </div>
            
            <div class="template-card scroll-animate">
                <div class="template-image">
                    <i class="fas fa-birthday-cake"></i>
                </div>
                <div class="template-content">
                    <h4>Birthday & Celebrations</h4>
                    <div class="template-price">TZS 75,000</div>
                    <p>Fun and colorful designs for personal celebrations</p>
                    <ul class="template-features">
                        <li><i class="fas fa-check"></i> Up to 200 guests</li>
                        <li><i class="fas fa-check"></i> Festive designs</li>
                        <li><i class="fas fa-check"></i> Gift registry integration</li>
                        <li><i class="fas fa-check"></i> Photo sharing</li>
                        <li><i class="fas fa-check"></i> Music playlist</li>
                        <li><i class="fas fa-check"></i> Social media sharing</li>
                    </ul>
                    <a href="register.php" class="btn btn-primary w-100">Choose Template</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Card Designs Section -->
    <section id="card-designs" class="card-designs">
        <div class="section-header scroll-animate">
            <h2>Beautiful Card Designs</h2>
            <p>Choose from our stunning collection of invitation card designs for every occasion</p>
        </div>
        
        <div class="card-designs-grid">
            <?php if ($card_designs && $card_designs->num_rows > 0): ?>
                <?php while($design = $card_designs->fetch_assoc()): ?>
                <div class="card-design-item scroll-animate">
                    <?php if ($design['image_path'] && file_exists($design['image_path'])): ?>
                        <img src="<?= htmlspecialchars($design['image_path']) ?>" alt="<?= htmlspecialchars($design['title']) ?>" class="card-design-image">
                        <div class="card-design-overlay">
                            <button class="preview-btn" onclick="previewCard('<?= htmlspecialchars($design['image_path']) ?>', '<?= htmlspecialchars($design['title']) ?>')">
                                <i class="fas fa-eye"></i> Preview
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="card-design-placeholder">
                            <?php
                            $icons = [
                                'wedding' => 'fa-heart',
                                'birthday' => 'fa-birthday-cake',
                                'corporate' => 'fa-briefcase',
                                'graduation' => 'fa-graduation-cap',
                                'sendoff' => 'fa-plane',
                                'anniversary' => 'fa-ring',
                                'baby_shower' => 'fa-baby',
                                'cultural' => 'fa-music',
                                'religious' => 'fa-pray'
                            ];
                            $icon = $icons[$design['category']] ?? 'fa-calendar';
                            ?>
                            <i class="fas <?= $icon ?>"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="card-design-content">
                        <div class="card-design-category"><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $design['category']))) ?></div>
                        <h4 class="card-design-title"><?= htmlspecialchars($design['title']) ?></h4>
                        <div class="card-design-price">TZS <?= number_format($design['price']) ?></div>
                        
                        <?php if ($design['description']): ?>
                            <p class="card-design-description"><?= htmlspecialchars(substr($design['description'], 0, 80)) ?><?= strlen($design['description']) > 80 ? '...' : '' ?></p>
                        <?php endif; ?>
                        
                        <?php if ($design['features']): ?>
                            <ul class="card-design-features">
                                <?php 
                                $features = array_slice(explode("\n", $design['features']), 0, 3);
                                foreach ($features as $feature): 
                                    if (trim($feature)): 
                                ?>
                                    <li><i class="fas fa-check"></i> <?= htmlspecialchars(trim($feature)) ?></li>
                                <?php 
                                    endif;
                                endforeach; 
                                ?>
                            </ul>
                        <?php endif; ?>
                        
                        <div class="card-design-actions">
                            <button class="card-design-btn btn-primary-card" onclick="selectCard('<?= $design['id'] ?>', '<?= htmlspecialchars($design['title']) ?>')">
                                <i class="fas fa-check"></i> Select
                            </button>
                            <button class="card-design-btn btn-secondary-card" onclick="customizeCard('<?= $design['id'] ?>')">
                                <i class="fas fa-edit"></i> Customize
                            </button>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <!-- Default card designs when database is empty -->
                <div class="card-design-item scroll-animate">
                    <div class="card-design-placeholder">
                        <i class="fas fa-heart"></i>
                    </div>
                    <div class="card-design-content">
                        <div class="card-design-category">Wedding</div>
                        <h4 class="card-design-title">Elegant Wedding Invitation</h4>
                        <div class="card-design-price">TZS 75,000</div>
                        <p class="card-design-description">Beautiful traditional wedding invitation with gold accents and elegant typography.</p>
                        <ul class="card-design-features">
                            <li><i class="fas fa-check"></i> Customizable text</li>
                            <li><i class="fas fa-check"></i> High-quality print</li>
                            <li><i class="fas fa-check"></i> Gold foil details</li>
                        </ul>
                        <div class="card-design-actions">
                            <button class="card-design-btn btn-primary-card" onclick="selectCard('1', 'Elegant Wedding Invitation')">
                                <i class="fas fa-check"></i> Select
                            </button>
                            <button class="card-design-btn btn-secondary-card" onclick="customizeCard('1')">
                                <i class="fas fa-edit"></i> Customize
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="card-design-item scroll-animate">
                    <div class="card-design-placeholder">
                        <i class="fas fa-birthday-cake"></i>
                    </div>
                    <div class="card-design-content">
                        <div class="card-design-category">Birthday</div>
                        <h4 class="card-design-title">Modern Birthday Card</h4>
                        <div class="card-design-price">TZS 25,000</div>
                        <p class="card-design-description">Contemporary birthday invitation with vibrant colors and fun elements.</p>
                        <ul class="card-design-features">
                            <li><i class="fas fa-check"></i> Colorful design</li>
                            <li><i class="fas fa-check"></i> Age customization</li>
                            <li><i class="fas fa-check"></i> Photo integration</li>
                        </ul>
                        <div class="card-design-actions">
                            <button class="card-design-btn btn-primary-card" onclick="selectCard('2', 'Modern Birthday Card')">
                                <i class="fas fa-check"></i> Select
                            </button>
                            <button class="card-design-btn btn-secondary-card" onclick="customizeCard('2')">
                                <i class="fas fa-edit"></i> Customize
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="card-design-item scroll-animate">
                    <div class="card-design-placeholder">
                        <i class="fas fa-briefcase"></i>
                    </div>
                    <div class="card-design-content">
                        <div class="card-design-category">Corporate</div>
                        <h4 class="card-design-title">Corporate Event Invitation</h4>
                        <div class="card-design-price">TZS 50,000</div>
                        <p class="card-design-description">Professional corporate event invitation with clean, business-appropriate design.</p>
                        <ul class="card-design-features">
                            <li><i class="fas fa-check"></i> Company branding</li>
                            <li><i class="fas fa-check"></i> Formal design</li>
                            <li><i class="fas fa-check"></i> Contact details</li>
                        </ul>
                        <div class="card-design-actions">
                            <button class="card-design-btn btn-primary-card" onclick="selectCard('3', 'Corporate Event Invitation')">
                                <i class="fas fa-check"></i> Select
                            </button>
                            <button class="card-design-btn btn-secondary-card" onclick="customizeCard('3')">
                                <i class="fas fa-edit"></i> Customize
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="card-design-item scroll-animate">
                    <div class="card-design-placeholder">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <div class="card-design-content">
                        <div class="card-design-category">Graduation</div>
                        <h4 class="card-design-title">Graduation Ceremony Card</h4>
                        <div class="card-design-price">TZS 40,000</div>
                        <p class="card-design-description">Celebratory graduation invitation design with academic themes.</p>
                        <ul class="card-design-features">
                            <li><i class="fas fa-check"></i> Academic theme</li>
                            <li><i class="fas fa-check"></i> Photo placement</li>
                            <li><i class="fas fa-check"></i> Achievement highlights</li>
                        </ul>
                        <div class="card-design-actions">
                            <button class="card-design-btn btn-primary-card" onclick="selectCard('4', 'Graduation Ceremony Card')">
                                <i class="fas fa-check"></i> Select
                            </button>
                            <button class="card-design-btn btn-secondary-card" onclick="customizeCard('4')">
                                <i class="fas fa-edit"></i> Customize
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="card-design-item scroll-animate">
                    <div class="card-design-placeholder">
                        <i class="fas fa-plane"></i>
                    </div>
                    <div class="card-design-content">
                        <div class="card-design-category">Send-off</div>
                        <h4 class="card-design-title">Farewell Send-off Card</h4>
                        <div class="card-design-price">TZS 30,000</div>
                        <p class="card-design-description">Heartfelt send-off invitation design for farewell gatherings.</p>
                        <ul class="card-design-features">
                            <li><i class="fas fa-check"></i> Emotional design</li>
                            <li><i class="fas fa-check"></i> Memory highlights</li>
                            <li><i class="fas fa-check"></i> Group photo space</li>
                        </ul>
                        <div class="card-design-actions">
                            <button class="card-design-btn btn-primary-card" onclick="selectCard('5', 'Farewell Send-off Card')">
                                <i class="fas fa-check"></i> Select
                            </button>
                            <button class="card-design-btn btn-secondary-card" onclick="customizeCard('5')">
                                <i class="fas fa-edit"></i> Customize
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="card-design-item scroll-animate">
                    <div class="card-design-placeholder">
                        <i class="fas fa-ring"></i>
                    </div>
                    <div class="card-design-content">
                        <div class="card-design-category">Anniversary</div>
                        <h4 class="card-design-title">Anniversary Celebration</h4>
                        <div class="card-design-price">TZS 45,000</div>
                        <p class="card-design-description">Romantic anniversary invitation with elegant couple themes.</p>
                        <ul class="card-design-features">
                            <li><i class="fas fa-check"></i> Romantic theme</li>
                            <li><i class="fas fa-check"></i> Couple photo space</li>
                            <li><i class="fas fa-check"></i> Timeline integration</li>
                        </ul>
                        <div class="card-design-actions">
                            <button class="card-design-btn btn-primary-card" onclick="selectCard('6', 'Anniversary Celebration')">
                                <i class="fas fa-check"></i> Select
                            </button>
                            <button class="card-design-btn btn-secondary-card" onclick="customizeCard('6')">
                                <i class="fas fa-edit"></i> Customize
                            </button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="card-designs-cta scroll-animate">
            <p>Can't find the perfect design? We create custom cards tailored to your specific needs.</p>
            <a href="register.php" class="btn btn-primary btn-lg">
                <i class="fas fa-palette"></i> Request Custom Design
            </a>
        </div>
    </section>



    <!-- Stats Section -->
    <section class="stats-section">
        <div class="section-header scroll-animate">
            <h2 style="color: white;">Trusted across Tanzania</h2>
        </div>
        <div class="stats-grid">
            <div class="stat-card scroll-animate">
                <span class="stat-number">2,500+</span>
                <span class="stat-label">Events Managed</span>
            </div>
            <div class="stat-card scroll-animate">
                <span class="stat-number">150K+</span>
                <span class="stat-label">Happy Guests</span>
            </div>
            <div class="stat-card scroll-animate">
                <span class="stat-number">99%</span>
                <span class="stat-label">Client Satisfaction</span>
            </div>
            <div class="stat-card scroll-animate">
                <span class="stat-number">25+</span>
                <span class="stat-label">Regions Covered</span>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="testimonials">
        <div class="section-header scroll-animate">
            <h2>What our clients say</h2>
        </div>
        <div class="testimonial-grid">
            <div class="testimonial-card scroll-animate">
                <div class="stars">
                    <i class="fas fa-star star"></i>
                    <i class="fas fa-star star"></i>
                    <i class="fas fa-star star"></i>
                    <i class="fas fa-star star"></i>
                    <i class="fas fa-star star"></i>
                </div>
                <p class="testimonial-text">"Shereheshika made our wedding planning so easy! The digital invitations were beautiful and the QR check-in saved us so much time. Highly recommended!"</p>
                <div class="testimonial-author">
                    <div class="author-avatar">AH</div>
                    <div class="author-info">
                        <strong>Amina Hassan</strong>
                        <small>Bride, Dar es Salaam</small>
                    </div>
                </div>
            </div>
            
            <div class="testimonial-card scroll-animate">
                <div class="stars">
                    <i class="fas fa-star star"></i>
                    <i class="fas fa-star star"></i>
                    <i class="fas fa-star star"></i>
                    <i class="fas fa-star star"></i>
                    <i class="fas fa-star star"></i>
                </div>
                <p class="testimonial-text">"Professional service for our corporate conference. The analytics helped us understand our attendees better. Shereheshika is the best in Tanzania!"</p>
                <div class="testimonial-author">
                    <div class="author-avatar">JM</div>
                    <div class="author-info">
                        <strong>John Mwalimu</strong>
                        <small>Event Manager, Arusha</small>
                    </div>
                </div>
            </div>
            
            <div class="testimonial-card scroll-animate">
                <div class="stars">
                    <i class="fas fa-star star"></i>
                    <i class="fas fa-star star"></i>
                    <i class="fas fa-star star"></i>
                    <i class="fas fa-star star"></i>
                    <i class="fas fa-star star"></i>
                </div>
                <p class="testimonial-text">"Excellent support in both English and Swahili. They understood our cultural needs perfectly. Our traditional ceremony was flawlessly managed."</p>
                <div class="testimonial-author">
                    <div class="author-avatar">GK</div>
                    <div class="author-info">
                        <strong>Grace Kimaro</strong>
                        <small>Cultural Event Organizer, Mwanza</small>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="contact-section">
        <div class="section-header scroll-animate">
            <h2 style="color: white;">Get in Touch</h2>
            <p style="color: rgba(255,255,255,0.9);">Ready to plan your next event? Contact Shereheshika today!</p>
        </div>
        
        <div class="contact-grid">
            <div class="contact-info scroll-animate">
                <div class="contact-item">
                    <div class="contact-icon">
                        <i class="fas fa-phone"></i>
                    </div>
                    <div>
                        <h4>Phone</h4>
                        <p>+255 692 983 278</p>
                        <p style="font-size: 0.875rem;">Available 24/7 for urgent inquiries</p>
                    </div>
                </div>
                
                <div class="contact-item">
                    <div class="contact-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div>
                        <h4>Email</h4>
                        <p>info@shereheshika.co.tz</p>
                        <p style="font-size: 0.875rem;">We respond within 2 hours</p>
                    </div>
                </div>
                
                <div class="contact-item">
                    <div class="contact-icon">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div>
                        <h4>Address</h4>
                        <p>Msimbazi Street, Kariakoo<br>Dar es Salaam, Tanzania</p>
                        <p style="font-size: 0.875rem;">Visit us Monday - Saturday, 8AM - 6PM</p>
                    </div>
                </div>
                
                <div class="contact-item">
                    <div class="contact-icon">
                        <i class="fab fa-whatsapp"></i>
                    </div>
                    <div>
                        <h4>WhatsApp</h4>
                        <p>+255 692 983 278</p>
                        <p style="font-size: 0.875rem;">Quick support and consultations</p>
                    </div>
                </div>
            </div>
            
            <div class="map-container scroll-animate">
                <iframe 
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3961.6956!2d39.2695!3d-6.8162!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x185c4b8b8b8b8b8b%3A0x8b8b8b8b8b8b8b8b!2sKariakoo%2C%20Dar%20es%20Salaam%2C%20Tanzania!5e0!3m2!1sen!2sus!4v1234567890"
                    allowfullscreen="" 
                    loading="lazy">
                </iframe>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="cta-content scroll-animate">
            <h2>Ready to create unforgettable events?</h2>
            <p>Join hundreds of satisfied clients across Tanzania who trust Shereheshika for their events.</p>
            <div class="cta-buttons">
                <a href="register.php" class="btn btn-secondary btn-lg">
                    <i class="fas fa-rocket"></i> Start Planning Today
                </a>
                <a href="https://wa.me/255692983278" class="btn btn-lg" style="background: rgba(255,255,255,0.2); color: white; border: 2px solid white;">
                    <i class="fab fa-whatsapp"></i> Chat on WhatsApp
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-brand">
                <img src="assets/images/Shereheshika_logo.png" alt="Shereheshika Logo">
                <div class="footer-info">
                    <span>Shereheshika</span>
                    <p>&copy; 2024 Shereheshika. All rights reserved.</p>
                    <p>Professional Event Management Services in Tanzania</p>
                </div>
            </div>
            <div class="social-links">
                <a href="#"><i class="fab fa-facebook"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="https://wa.me/255692983278"><i class="fab fa-whatsapp"></i></a>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script>
        // Mobile menu toggle
        const mobileMenuToggle = document.getElementById('mobileMenuToggle');
        const navbarNav = document.getElementById('navbarNav');
        
        mobileMenuToggle.addEventListener('click', function() {
            navbarNav.classList.toggle('active');
            const icon = this.querySelector('i');
            icon.classList.toggle('fa-bars');
            icon.classList.toggle('fa-times');
        });
        
        // Card design functions
        function previewCard(imagePath, title) {
            // Create modal for card preview
            const modal = document.createElement('div');
            modal.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.8);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 10000;
                backdrop-filter: blur(10px);
            `;
            
            modal.innerHTML = `
                <div style="
                    background: white;
                    border-radius: 20px;
                    padding: 2rem;
                    max-width: 90vw;
                    max-height: 90vh;
                    overflow: auto;
                    position: relative;
                ">
                    <button onclick="this.closest('div').remove()" style="
                        position: absolute;
                        top: 1rem;
                        right: 1rem;
                        background: none;
                        border: none;
                        font-size: 1.5rem;
                        cursor: pointer;
                        color: #666;
                    ">&times;</button>
                    <h3 style="margin-bottom: 1rem; color: var(--gray-900);">${title}</h3>
                    <img src="${imagePath}" alt="${title}" style="
                        width: 100%;
                        max-width: 500px;
                        height: auto;
                        border-radius: 10px;
                        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
                    ">
                    <div style="margin-top: 1rem; text-align: center;">
                        <button onclick="selectCard('preview', '${title}')" style="
                            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
                            color: white;
                            border: none;
                            padding: 0.75rem 2rem;
                            border-radius: 10px;
                            font-weight: 600;
                            cursor: pointer;
                            margin-right: 1rem;
                        ">Select This Design</button>
                        <button onclick="customizeCard('preview')" style="
                            background: var(--gray-100);
                            color: var(--gray-700);
                            border: 1px solid var(--gray-200);
                            padding: 0.75rem 2rem;
                            border-radius: 10px;
                            font-weight: 600;
                            cursor: pointer;
                        ">Customize</button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
            
            // Close on background click
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.remove();
                }
            });
        }
        
        function selectCard(cardId, cardTitle) {
            // Store selected card in session storage
            sessionStorage.setItem('selectedCard', JSON.stringify({
                id: cardId,
                title: cardTitle
            }));
            
            // Redirect to registration with card selection
            window.location.href = 'register.php?card=' + cardId;
        }
        
        function customizeCard(cardId) {
            // Store card for customization
            sessionStorage.setItem('customizeCard', cardId);
            
            // Redirect to registration with customization flag
            window.location.href = 'register.php?customize=' + cardId;
        }
        
        // Close mobile menu when clicking on links
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', () => {
                navbarNav.classList.remove('active');
                const icon = mobileMenuToggle.querySelector('i');
                icon.classList.add('fa-bars');
                icon.classList.remove('fa-times');
            });
        });

        // Smooth scrolling for navigation links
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

        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.getElementById('navbar');
            if (window.scrollY > 100) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // Scroll animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate');
                }
            });
        }, observerOptions);

        document.querySelectorAll('.scroll-animate').forEach(el => {
            observer.observe(el);
        });



        // Counter animation for stats
        function animateCounters() {
            const counters = document.querySelectorAll('.stat-number');
            counters.forEach(counter => {
                const target = parseInt(counter.textContent.replace(/[^\d]/g, ''));
                const increment = target / 100;
                let current = 0;
                
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= target) {
                        counter.textContent = counter.textContent.replace(/[\d,]+/, target.toLocaleString());
                        clearInterval(timer);
                    } else {
                        counter.textContent = counter.textContent.replace(/[\d,]+/, Math.floor(current).toLocaleString());
                    }
                }, 20);
            });
        }

        // Trigger counter animation when stats section is visible
        const statsSection = document.querySelector('.stats-section');
        const statsObserver = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    animateCounters();
                    statsObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });

        if (statsSection) {
            statsObserver.observe(statsSection);
        }

        // Parallax effect for hero section
        window.addEventListener('scroll', function() {
            const scrolled = window.pageYOffset;
            const hero = document.querySelector('.hero');
            if (hero) {
                hero.style.transform = `translateY(${scrolled * 0.5}px)`;
            }
        });
    </script>
</body>
</html>