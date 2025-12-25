<?php 
require_once 'config.php';

$sql = "SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.is_featured = 1 
        ORDER BY p.created_at DESC 
        LIMIT 6";
$featured_result = $conn->query($sql);

$categories_result = $conn->query("SELECT DISTINCT id, name FROM categories ORDER BY name");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kraft | Мебель будущего</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@300;400;500;600;700;800&family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* 🎨 СОВРЕМЕННАЯ ЦВЕТОВАЯ ПАЛИТРА */
        :root {
            --white: #FFFFFF;
            --off-white: #F9FAFB;
            --light-gray: #F0F2F5;
            --gray: #E5E7EB;
            --medium-gray: #D1D5DB;
            --dark-gray: #6B7280;
            --text: #1F2937;
            --text-light: #4B5563;
            
            /* Акцентные цвета */
            --primary: #3B82F6;
            --primary-dark: #2563EB;
            --primary-light: #60A5FA;
            --secondary: #10B981;
            --secondary-dark: #059669;
            --accent: #8B5CF6;
            --accent-dark: #7C3AED;
            --warm: #F59E0B;
            
            /* Эффекты */
            --gradient-main: linear-gradient(135deg, var(--primary), var(--accent));
            --gradient-subtle: linear-gradient(135deg, var(--primary-light), var(--accent));
            --glow-blue: 0 0 30px rgba(59, 130, 246, 0.3);
            --glow-green: 0 0 30px rgba(16, 185, 129, 0.3);
            --glow-purple: 0 0 30px rgba(139, 92, 246, 0.3);
            
            /* Тени */
            --shadow-sm: 0 2px 4px rgba(0,0,0,0.05);
            --shadow-md: 0 4px 12px rgba(0,0,0,0.08);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.1);
            --shadow-xl: 0 20px 40px rgba(0,0,0,0.12);
            --shadow-xxl: 0 30px 60px rgba(0,0,0,0.15);
        }

        /* 🎯 БАЗОВЫЕ СТИЛИ */
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
            font-family: 'Manrope', sans-serif;
        }
        
        body { 
            background-color: var(--off-white); 
            color: var(--text); 
            line-height: 1.6;
            overflow-x: hidden;
            font-weight: 400;
            position: relative;
            min-height: 100vh;
        }
        
        h1, h2, h3, h4 {
            font-family: 'Montserrat', sans-serif;
            font-weight: 700;
            line-height: 1.2;
        }
        
        .container { 
            max-width: 1400px; 
            margin: 0 auto; 
            padding: 0 40px; 
        }
        
        /* 🌌 ЧАСТИЦЫ И ПАРАЛЛАКС */
        #particles-js {
            position: fixed;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            z-index: -1;
            pointer-events: none;
        }
        
        /* ✨ ПЛАВАЮЩИЕ ЭЛЕМЕНТЫ */
        .floating-element {
            position: fixed;
            border-radius: 50%;
            background: var(--gradient-main);
            opacity: 0.03;
            filter: blur(40px);
            animation: floatAround 25s infinite linear;
            z-index: -1;
            pointer-events: none;
        }
        
        @keyframes floatAround {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            25% { transform: translate(100px, -100px) rotate(90deg); }
            50% { transform: translate(0, -200px) rotate(180deg); }
            75% { transform: translate(-100px, -100px) rotate(270deg); }
        }
        
        /* 🚀 ХЕДЕР С ЭФФЕКТОМ СТЕКЛА */
        header {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(15px) saturate(180%);
            padding: 30px 0;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            box-shadow: var(--shadow-md);
            border-bottom: 1px solid rgba(255, 255, 255, 0.8);
        }
        
        .header-inner {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .logo-icon {
            width: 50px;
            height: 50px;
            background: var(--gradient-main);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            animation: logoPulse 3s infinite alternate;
            box-shadow: var(--glow-blue);
        }
        
        @keyframes logoPulse {
            0% { transform: scale(1); box-shadow: var(--glow-blue); }
            100% { transform: scale(1.1); box-shadow: var(--glow-purple); }
        }
        
        .logo-text {
            font-family: 'Montserrat', sans-serif;
            font-size: 28px;
            font-weight: 800;
            background: var(--gradient-main);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            letter-spacing: -0.5px;
        }
        
        .logo-tagline {
            font-size: 14px;
            color: var(--dark-gray);
            letter-spacing: 1.5px;
            font-weight: 500;
        }
        
        /* 🎮 НАВИГАЦИЯ С ЭФФЕКТАМИ */
        .nav-main {
            display: flex;
            gap: 25px;
            align-items: center;
        }
        
        .nav-link {
            font-family: 'Manrope', sans-serif;
            font-weight: 600;
            color: var(--text);
            text-decoration: none;
            font-size: 16px;
            padding: 12px 24px;
            border-radius: 12px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
            border: 2px solid transparent;
        }
        
        .nav-link::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(59, 130, 246, 0.1), transparent);
            transition: 0.6s;
        }
        
        .nav-link:hover {
            color: var(--primary);
            border-color: var(--primary-light);
            background: rgba(59, 130, 246, 0.05);
            transform: translateY(-3px);
            box-shadow: var(--glow-blue);
        }
        
        .nav-link:hover::before {
            left: 100%;
        }
        
        .nav-cta {
            background: var(--gradient-main);
            color: white !important;
            padding: 14px 32px !important;
            font-weight: 700;
            box-shadow: var(--shadow-md);
        }
        
        .nav-cta:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: var(--shadow-lg), var(--glow-blue);
        }
        
        /* 🌟 ГЕРОЙ СЕКЦИЯ С ПАРАЛЛАКСОМ */
        .hero {
            min-height: 100vh;
            display: flex;
            align-items: center;
            position: relative;
            padding-top: 120px;
            overflow: hidden;
        }
        
        .hero-bg {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, 
                rgba(59, 130, 246, 0.05) 0%,
                rgba(139, 92, 246, 0.03) 100%);
            z-index: -1;
        }
        
        /* СЕТКА НА ФОНЕ */
        .grid-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                linear-gradient(rgba(59, 130, 246, 0.05) 1px, transparent 1px),
                linear-gradient(90deg, rgba(59, 130, 246, 0.05) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: gridMove 20s linear infinite;
            opacity: 0.3;
        }
        
        @keyframes gridMove {
            0% { transform: translate(0, 0); }
            100% { transform: translate(50px, 50px); }
        }
        
        .hero-content {
            max-width: 900px;
            margin: 0 auto;
            text-align: center;
            position: relative;
            z-index: 2;
        }
        
        .hero-title {
            font-size: 84px;
            font-weight: 900;
            margin-bottom: 30px;
            line-height: 1.1;
            letter-spacing: -1.5px;
            background: linear-gradient(135deg, var(--primary), var(--accent), var(--secondary));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            animation: float 6s ease-in-out infinite;
            text-shadow: 0 10px 30px rgba(59, 130, 246, 0.1);
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        
        .hero-subtitle {
            font-size: 22px;
            color: var(--text-light);
            margin-bottom: 50px;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.7;
            font-weight: 400;
        }
        
        .hero-cta {
            display: inline-flex;
            align-items: center;
            gap: 15px;
            background: var(--gradient-main);
            color: white;
            padding: 22px 50px;
            border-radius: 16px;
            text-decoration: none;
            font-weight: 700;
            font-size: 20px;
            transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: var(--shadow-xl);
            position: relative;
            overflow: hidden;
            animation: pulse 2s infinite;
            border: none;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        @keyframes pulse {
            0% { box-shadow: var(--shadow-xl), var(--glow-blue); }
            50% { box-shadow: 0 15px 50px rgba(59, 130, 246, 0.4), var(--glow-purple); }
            100% { box-shadow: var(--shadow-xl), var(--glow-blue); }
        }
        
        .hero-cta::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: 0.7s;
        }
        
        .hero-cta:hover {
            transform: translateY(-8px) scale(1.05);
            animation: none;
            box-shadow: 0 25px 60px rgba(59, 130, 246, 0.3), var(--glow-purple);
        }
        
        .hero-cta:hover::before {
            left: 100%;
        }
        
        /* 🎪 КАТЕГОРИИ - ИСПРАВЛЯЕМ ПРОБЛЕМУ СО ШКАФАМИ */
        .categories {
            padding: 150px 0;
            position: relative;
        }
        
        .section-title {
            text-align: center;
            font-size: 56px;
            font-weight: 800;
            color: var(--text);
            margin-bottom: 100px;
            position: relative;
            letter-spacing: -1px;
        }
        
        .section-title::after {
            content: '';
            display: block;
            width: 200px;
            height: 4px;
            background: var(--gradient-main);
            margin: 25px auto;
            border-radius: 2px;
            box-shadow: var(--glow-blue);
        }
        
        /* ИСПРАВЛЕНИЕ: используем flex вместо grid для контроля переносов */
        .categories-grid {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 30px;
            margin: 0 auto;
            max-width: 1200px;
        }
        
        .category-card {
            flex: 0 1 calc(20% - 30px); /* 5 карточек в ряд */
            min-width: 220px; /* Минимальная ширина */
            background: var(--white);
            padding: 60px 30px;
            border-radius: 24px;
            text-align: center;
            text-decoration: none;
            color: var(--text);
            transition: all 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: 1px solid var(--gray);
            box-shadow: var(--shadow-lg);
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        /* Для мобильных делаем адаптацию */
        @media (max-width: 1200px) {
            .category-card {
                flex: 0 1 calc(33.333% - 30px); /* 3 в ряд */
            }
        }
        
        @media (max-width: 768px) {
            .category-card {
                flex: 0 1 calc(50% - 30px); /* 2 в ряд */
            }
        }
        
        @media (max-width: 480px) {
            .category-card {
                flex: 0 1 100%; /* 1 в ряд */
            }
        }
        
        .category-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--gradient-main);
            opacity: 0;
            transition: opacity 0.6s;
            z-index: 1;
        }
        
        .category-card:hover {
            transform: translateY(-20px) scale(1.05);
            border-color: var(--primary-light);
            box-shadow: var(--shadow-xxl), var(--glow-blue);
        }
        
        .category-card:hover::before {
            opacity: 0.05;
        }
        
        .category-card > * {
            position: relative;
            z-index: 2;
        }
        
        .category-icon {
            font-size: 64px;
            margin-bottom: 25px;
            color: var(--primary);
            transition: all 0.6s;
        }
        
        .category-card:hover .category-icon {
            color: var(--accent);
            transform: scale(1.2) rotate(10deg);
        }
        
        .category-name {
            font-size: 22px;
            font-weight: 700;
            color: var(--text);
            font-family: 'Montserrat', sans-serif;
            transition: color 0.3s;
        }
        
        .category-card:hover .category-name {
            color: var(--primary);
        }
        
        /* 🛒 ТОВАРЫ С 3D ЭФФЕКТОМ */
        .featured-products {
            padding: 150px 0;
            position: relative;
        }
        
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 50px;
            perspective: 1000px;
        }
        
        .product-card {
            background: var(--white);
            border-radius: 28px;
            overflow: hidden;
            box-shadow: var(--shadow-xl);
            transition: all 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            border: 1px solid var(--gray);
            transform-style: preserve-3d;
            transform: translateZ(0);
        }
        
        .product-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-main);
            z-index: 2;
        }
        
        .product-card:hover {
            transform: translateY(-30px) rotateX(5deg) rotateY(5deg);
            box-shadow: var(--shadow-xxl),
                        0 0 60px rgba(59, 130, 246, 0.2),
                        0 0 100px rgba(139, 92, 246, 0.1);
        }
        
        .product-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background: var(--gradient-main);
            color: white;
            padding: 8px 20px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 700;
            z-index: 3;
            box-shadow: var(--shadow-md);
        }
        
        .product-image {
            height: 300px;
            overflow: hidden;
            background: linear-gradient(45deg, var(--off-white), var(--light-gray));
            position: relative;
        }
        
        .product-image::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--gradient-main);
            opacity: 0;
            transition: opacity 0.6s;
            mix-blend-mode: overlay;
        }
        
        .product-card:hover .product-image::after {
            opacity: 0.2;
        }
        
        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            transition: transform 1s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            filter: brightness(0.95);
        }
        
        .product-card:hover .product-image img {
            transform: scale(1.15) rotate(1deg);
            filter: brightness(1.05);
        }
        
        .product-info {
            padding: 40px;
            position: relative;
            z-index: 1;
        }
        
        .product-category {
            font-size: 12px;
            color: var(--primary);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 15px;
            display: block;
        }
        
        .product-name {
            font-size: 26px;
            font-weight: 800;
            margin-bottom: 20px;
            color: var(--text);
            font-family: 'Montserrat', sans-serif;
        }
        
        .product-price {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 40px;
        }
        
        .current-price {
            font-size: 36px;
            font-weight: 900;
            background: var(--gradient-main);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .current-price::before {
            content: '₽';
            font-size: 28px;
            opacity: 0.9;
        }
        
        .old-price {
            font-size: 24px;
            color: var(--dark-gray);
            text-decoration: line-through;
        }
        
        .product-btn {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            background: transparent;
            color: var(--primary);
            padding: 16px 36px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 700;
            font-size: 16px;
            border: 2px solid var(--primary);
            transition: all 0.4s;
            position: relative;
            overflow: hidden;
            text-transform: uppercase;
            letter-spacing: 1px;
            width: 100%;
            justify-content: center;
        }
        
        .product-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: var(--gradient-main);
            transition: 0.6s;
            z-index: -1;
        }
        
        .product-btn:hover {
            color: white;
            border-color: transparent;
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg), var(--glow-blue);
        }
        
        .product-btn:hover::before {
            left: 0;
        }
        
        /* 🔥 АНИМАЦИИ ПОЯВЛЕНИЯ */
        .animate-on-scroll {
            opacity: 0;
            transform: translateY(80px) scale(0.95);
            transition: all 1s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        
        .animate-on-scroll.animated {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
        
        /* 🌈 ПАРАЛЛАКС СЕКЦИЯ */
        .parallax-section {
            position: relative;
            padding: 200px 0;
            margin: 150px 0;
            overflow: hidden;
            border-radius: 40px;
            background: linear-gradient(135deg, 
                rgba(59, 130, 246, 0.03) 0%,
                rgba(139, 92, 246, 0.02) 100%);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.8);
        }
        
        .parallax-bg {
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, 
                var(--primary) 0%, 
                transparent 20%,
                transparent 80%,
                var(--accent) 100%);
            opacity: 0.05;
            transform: rotate(15deg);
            animation: parallaxMove 25s linear infinite;
        }
        
        @keyframes parallaxMove {
            0% { transform: rotate(15deg) translate(0, 0); }
            100% { transform: rotate(15deg) translate(-50%, -50%); }
        }
        
        /* 📧 ФУТЕР */
        footer {
            background: linear-gradient(135deg, #1F2937, #111827);
            color: white;
            padding: 100px 0 50px;
            margin-top: 150px;
            position: relative;
        }
        
        footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-main);
        }
        
        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 60px;
        }
        
        .footer-col h3 {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 30px;
            color: white;
            font-family: 'Montserrat', sans-serif;
        }
        
        .footer-col p {
            color: rgba(255, 255, 255, 0.8);
            line-height: 1.7;
            margin-bottom: 20px;
        }
        
        .social-links {
            display: flex;
            gap: 20px;
            margin-top: 30px;
        }
        
        .social-link {
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .social-link:hover {
            background: var(--primary);
            transform: translateY(-5px) scale(1.1);
            box-shadow: var(--glow-blue);
        }
        
        .footer-links a {
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px solid transparent;
        }
        
        .footer-links a:hover {
            color: white;
            border-bottom: 1px solid var(--primary);
            transform: translateX(10px);
        }
        
        .footer-bottom {
            text-align: center;
            margin-top: 80px;
            padding-top: 40px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: rgba(255, 255, 255, 0.6);
            font-size: 14px;
        }
        
        /* 📱 АДАПТИВНОСТЬ */
        @media (max-width: 1024px) {
            .container {
                padding: 0 30px;
            }
            
            .hero-title {
                font-size: 64px;
            }
            
            .section-title {
                font-size: 48px;
            }
            
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            }
        }
        
        @media (max-width: 768px) {
            .header-inner {
                flex-direction: column;
                gap: 20px;
            }
            
            .nav-main {
                width: 100%;
                justify-content: center;
                flex-wrap: wrap;
            }
            
            .hero-title {
                font-size: 48px;
            }
            
            .hero-subtitle {
                font-size: 18px;
            }
            
            .section-title {
                font-size: 36px;
            }
        }
        
        @media (max-width: 480px) {
            .hero-title {
                font-size: 36px;
            }
            
            .hero-cta {
                padding: 18px 36px;
                font-size: 16px;
            }
            
            .container {
                padding: 0 20px;
            }
            
            .products-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* ✨ СЛАЙДЕР */
        .inspiration-slider {
            margin: 150px 0;
            border-radius: 30px;
            overflow: hidden;
            box-shadow: var(--shadow-xxl);
            position: relative;
        }
        
        .slider-container {
            display: flex;
            transition: transform 0.8s cubic-bezier(0.4, 0, 0.2, 1);
            width: 100%;
        }
        
        .slider-slide {
            min-width: 100%;
            aspect-ratio: 16/9;
            position: relative;
            overflow: hidden;
        }
        
        .slider-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 10s ease;
        }
        
        .slider-slide:hover img {
            transform: scale(1.05);
        }
        
        .slider-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(transparent, rgba(0,0,0,0.8));
            padding: 80px 60px 60px;
            color: white;
        }
        
        .slider-overlay h3 {
            font-size: 48px;
            font-weight: 800;
            margin-bottom: 15px;
        }
        
        .slider-overlay p {
            font-size: 20px;
            opacity: 0.9;
            max-width: 600px;
        }
        
        .slider-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(15px);
            color: white;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 28px;
            transition: all 0.4s;
            z-index: 10;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .slider-nav:hover {
            background: var(--primary);
            transform: translateY(-50%) scale(1.15);
        }
        
        .slider-prev { left: 30px; }
        .slider-next { right: 30px; }
        
        .slider-dots {
            position: absolute;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 12px;
            z-index: 10;
        }
        
        .dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: rgba(255,255,255,0.5);
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .dot.active {
            background: white;
            transform: scale(1.4);
            box-shadow: 0 0 10px rgba(255,255,255,0.5);
        }
    </style>
</head>
<body>
    <!-- Частицы -->
    <div id="particles-js"></div>
    
    <!-- Плавающие элементы -->
    <div class="floating-element" style="top: 10%; left: 5%; width: 200px; height: 200px; animation-delay: 0s;"></div>
    <div class="floating-element" style="top: 20%; right: 10%; width: 300px; height: 300px; animation-delay: 5s;"></div>
    <div class="floating-element" style="bottom: 30%; left: 15%; width: 150px; height: 150px; animation-delay: 10s;"></div>

    <!-- Хедер -->
    <header>
        <div class="container">
            <div class="header-inner">
                <div class="logo">
                    <div class="logo-icon">
                        <i class="fas fa-couch"></i>
                    </div>
                    <div>
                        <div class="logo-text">Kraft</div>
                        <div class="logo-tagline">Мебель премиум-класса</div>
                    </div>
                </div>
                
                <nav class="nav-main">
                    <a href="index.php" class="nav-link">Главная</a>
                    <a href="catalog.php" class="nav-link">Каталог</a>
                    <a href="#categories" class="nav-link">Коллекции</a>
                    <a href="#contact" class="nav-link">Контакты</a>
                    <a href="admin/" class="nav-link nav-cta">Админ</a>
                </nav>
            </div>
        </div>
    </header>

    <main>
        <!-- Герой -->
        <section class="hero">
            <div class="hero-bg"></div>
            <div class="grid-bg"></div>
            <div class="container">
                <div class="hero-content animate-on-scroll">
                    <h1 class="hero-title">СОВРЕМЕННАЯ МЕБЕЛЬ ДЛЯ ВАШЕГО БУДУЩЕГО</h1>
                    <p class="hero-subtitle">
                        Инновационные дизайны, премиальные материалы и безупречное качество. 
                        Создаем мебель, которая не просто заполняет пространство, а меняет его.
                    </p>
                    <a href="catalog.php" class="hero-cta">
                        <span>Исследовать коллекцию</span>
                        <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </section>

        <!-- Слайдер -->
        <section class="inspiration-slider animate-on-scroll">
            <div class="slider-container" id="slider">
                <div class="slider-slide">
                    <img src="https://images.unsplash.com/photo-1615529182904-14819c35db37?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80" alt="Современная гостиная">
                    <div class="slider-overlay">
                        <h3>Современная гостиная</h3>
                        <p>Минимализм, комфорт и идеальные пропорции</p>
                    </div>
                </div>
                
                <div class="slider-slide">
                    <img src="https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80" alt="Уютная спальня">
                    <div class="slider-overlay">
                        <h3>Идеальная спальня</h3>
                        <p>Место для отдыха и восстановления сил</p>
                    </div>
                </div>
                
                <div class="slider-slide">
                    <img src="https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80" alt="Стильная кухня">
                    <div class="slider-overlay">
                        <h3>Кухня мечты</h3>
                        <p>Функциональность и эстетика в одном пространстве</p>
                    </div>
                </div>
            </div>
            <div class="slider-nav slider-prev" onclick="changeSlide(-1)"><i class="fas fa-chevron-left"></i></div>
            <div class="slider-nav slider-next" onclick="changeSlide(1)"><i class="fas fa-chevron-right"></i></div>
            <div class="slider-dots" id="dots"></div>
        </section>

        <!-- Категории -->
        <section class="categories" id="categories">
            <div class="container">
                <h2 class="section-title animate-on-scroll">Коллекции</h2>
                <div class="categories-grid">
                    <?php while($category = $categories_result->fetch_assoc()): ?>
                        <?php
                        $icons = [
                            'Диваны' => 'fas fa-couch',
                            'Кровати' => 'fas fa-bed',
                            'Столы' => 'fas fa-table',
                            'Стулья' => 'fas fa-chair',
                            'Шкафы' => 'fas fa-archive',
                            'default' => 'fas fa-box'
                        ];
                        $icon = $icons[$category['name']] ?? $icons['default'];
                        ?>
                        <a href="catalog.php?category=<?= $category['id'] ?>" class="category-card animate-on-scroll">
                            <div class="category-icon"><i class="<?= $icon ?>"></i></div>
                            <div class="category-name"><?= safe($category['name']) ?></div>
                        </a>
                    <?php endwhile; ?>
                </div>
            </div>
        </section>

        <!-- Популярные товары -->
        <section class="featured-products">
            <div class="container">
                <h2 class="section-title animate-on-scroll">Бестселлеры</h2>
                <div class="products-grid">
                    <?php if ($featured_result->num_rows > 0): ?>
                        <?php $delay = 0; while($product = $featured_result->fetch_assoc()): ?>
                            <div class="product-card animate-on-scroll" style="transition-delay: <?= $delay ?>ms;">
                                <?php if ($product['old_price']): ?>
                                    <div class="product-badge">АКЦИЯ</div>
                                <?php endif; ?>
                                
                                <div class="product-image">
                                    <img src="admin/uploads/<?= safe($product['image_url']) ?>" alt="<?= safe($product['name']) ?>">
                                </div>
                                
                                <div class="product-info">
                                    <div class="product-category"><?= safe($product['category_name'] ?? 'ПРЕМИУМ') ?></div>
                                    <h3 class="product-name"><?= safe($product['name']) ?></h3>
                                    
                                    <div class="product-price">
                                        <div class="current-price"><?= number_format($product['price'], 0, ',', ' ') ?></div>
                                        <?php if ($product['old_price']): ?>
                                            <div class="old-price"><?= number_format($product['old_price'], 0, ',', ' ') ?> ₽</div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <a href="product.php?id=<?= $product['id'] ?>" class="product-btn">
                                        <i class="fas fa-eye"></i>
                                        <span>Смотреть</span>
                                    </a>
                                </div>
                            </div>
                            <?php $delay += 100; ?>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div style="grid-column: 1/-1; text-align:center; padding:80px;">
                            <div style="font-size: 48px; color: var(--primary); margin-bottom: 20px;">
                                <i class="fas fa-star"></i>
                            </div>
                            <p style="font-size: 22px; color: var(--text-light);">
                                Лучшие товары скоро появятся!
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- Параллакс секция -->
        <section class="parallax-section animate-on-scroll">
            <div class="parallax-bg"></div>
            <div class="container" style="position: relative; z-index: 2; text-align: center;">
                <h2 style="font-size: 56px; margin-bottom: 40px; background: linear-gradient(135deg, var(--primary), var(--accent)); -webkit-background-clip: text; background-clip: text; color: transparent;">
                    СОЗДАЙТЕ СВОЙ ШЕДЕВР
                </h2>
                <p style="font-size: 22px; max-width: 800px; margin: 0 auto 60px; color: var(--text);">
                    Индивидуальный дизайн, эксклюзивные материалы и безупречное исполнение под ключ
                </p>
                <a href="catalog.php" class="hero-cta" style="background: transparent; border: 3px solid var(--primary); color: var(--primary);">
                    <i class="fas fa-palette"></i>
                    <span>Заказать дизайн</span>
                </a>
            </div>
        </section>
    </main>

    <!-- Футер -->
    <footer id="contact">
        <div class="container">
            <div class="footer-content">
                <div class="footer-col">
                    <h3>Kraft Мебель</h3>
                    <p>Современная мебель для жизни с комфортом и стилем. Создаем пространства, которые вдохновляют.</p>
                    <div class="social-links">
                        <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-telegram"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-vk"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                
                <div class="footer-col">
                    <h3>Контакты</h3>
                    <div class="footer-links">
                        <a href="tel:+79991234567">
                            <i class="fas fa-phone"></i>
                            <span>+7 (999) 123-45-67</span>
                        </a>
                        <a href="mailto:info@kraft-mebel.ru">
                            <i class="fas fa-envelope"></i>
                            <span>info@kraft-mebel.ru</span>
                        </a>
                        <a href="#">
                            <i class="fas fa-map-marker-alt"></i>
                            <span>пгт Краснобродский Ул Новая 35</span>
                        </a>
                        <a href="#">
                            <i class="fas fa-clock"></i>
                            <span>Ежедневно 9:00-21:00</span>
                        </a>
                    </div>
                </div>
                
                <div class="footer-col">
                    <h3>Навигация</h3>
                    <div class="footer-links">
                        <a href="index.php">Главная</a>
                        <a href="catalog.php">Каталог</a>
                        <a href="#categories">Коллекции</a>
                        <a href="admin/">Админ-панель</a>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>© <?= date('Y') ?> Kraft Мебель. Все права защищены.</p>
                <p style="margin-top: 10px; font-size: 12px; opacity: 0.5;">Дизайн с любовью для вашего комфорта</p>
            </div>
        </div>
    </footer>

    <!-- Библиотеки -->
    <script src="https://cdn.jsdelivr.net/particles.js/2.0.0/particles.min.js"></script>
    
    <script>
        // Частицы
        particlesJS('particles-js', {
            particles: {
                number: { value: 100, density: { enable: true, value_area: 800 } },
                color: { value: ["#3B82F6", "#8B5CF6", "#10B981"] },
                shape: { type: "circle" },
                opacity: { value: 0.4, random: true },
                size: { value: 3, random: true },
                line_linked: {
                    enable: true,
                    distance: 150,
                    color: "#3B82F6",
                    opacity: 0.2,
                    width: 1
                },
                move: {
                    enable: true,
                    speed: 2,
                    direction: "none",
                    random: true,
                    straight: false,
                    out_mode: "out",
                    bounce: false
                }
            },
            interactivity: {
                detect_on: "canvas",
                events: {
                    onhover: { enable: true, mode: "repulse" },
                    onclick: { enable: true, mode: "push" }
                }
            }
        });

        // Анимация при скролле
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animated');
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -100px 0px' });

        document.querySelectorAll('.animate-on-scroll').forEach(el => {
            observer.observe(el);
        });

        // Параллакс эффект для мыши
        document.addEventListener('mousemove', (e) => {
            const depthElements = document.querySelectorAll('.hero-title, .hero-subtitle, .hero-cta');
            depthElements.forEach(el => {
                const depth = el.classList.contains('hero-title') ? 0.05 : 
                             el.classList.contains('hero-subtitle') ? 0.03 : 0.02;
                const x = (window.innerWidth - e.pageX * depth) / 100;
                const y = (window.innerHeight - e.pageY * depth) / 100;
                el.style.transform = `translate(${x}px, ${y}px)`;
            });
        });

        // Слайдер
        let currentSlide = 0;
        const slides = document.querySelectorAll('.slider-slide');
        const dotsContainer = document.getElementById('dots');
        const totalSlides = slides.length;

        for (let i = 0; i < totalSlides; i++) {
            const dot = document.createElement('div');
            dot.classList.add('dot');
            if (i === 0) dot.classList.add('active');
            dot.onclick = () => goToSlide(i);
            dotsContainer.appendChild(dot);
        }

        function updateSlider() {
            document.getElementById('slider').style.transform = `translateX(-${currentSlide * 100}%)`;
            document.querySelectorAll('.dot').forEach((dot, i) => {
                dot.classList.toggle('active', i === currentSlide);
            });
        }

        function changeSlide(dir) {
            currentSlide = (currentSlide + dir + totalSlides) % totalSlides;
            updateSlider();
        }

        function goToSlide(i) {
            currentSlide = i;
            updateSlider();
        }

        // Автопрокрутка слайдера
        setInterval(() => changeSlide(1), 6000);

        // Эффект печатающегося текста
        const heroTitle = document.querySelector('.hero-title');
        const originalText = heroTitle.textContent;
        heroTitle.textContent = '';
        let i = 0;
        
        function typeWriter() {
            if (i < originalText.length) {
                heroTitle.textContent += originalText.charAt(i);
                i++;
                setTimeout(typeWriter, 50);
            }
        }
        
        setTimeout(typeWriter, 1000);

        // Плавный скролл
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                if (targetId === '#') return;
                
                const targetElement = document.querySelector(targetId);
                if (targetElement) {
                    window.scrollTo({
                        top: targetElement.offsetTop - 80,
                        behavior: 'smooth'
                    });
                }
            });
        });
    </script>
</body>
</html>