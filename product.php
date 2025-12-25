[file name]: product.php
[file content begin]
<?php
require_once 'config.php';

// Получаем ID товара
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    header('Location: catalog.php');
    exit();
}

// Получаем данные товара
$sql = "SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: catalog.php');
    exit();
}

$product = $result->fetch_assoc();

// Получаем похожие товары (из той же категории)
$similar_sql = "SELECT * FROM products 
                WHERE category_id = ? AND id != ? AND stock > 0 
                ORDER BY is_featured DESC, created_at DESC 
                LIMIT 4";
$similar_stmt = $conn->prepare($similar_sql);
$similar_stmt->bind_param("ii", $product['category_id'], $id);
$similar_stmt->execute();
$similar_result = $similar_stmt->get_result();
$similar_products = $similar_result->fetch_all(MYSQLI_ASSOC);

// Получаем все категории
$categories_result = $conn->query("SELECT * FROM categories ORDER BY name");

// Увеличиваем счетчик просмотров
$conn->query("UPDATE products SET views = views + 1 WHERE id = $id");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= safe($product['name']) ?> | Kraft Мебель</title>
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
        
        /* 🎮 НАВИГАЦИЯ */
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
        
        /* 🍞 ХЛЕБНЫЕ КРОШКИ */
        .breadcrumbs {
            margin: 150px 0 50px;
            padding: 25px 40px;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: var(--shadow-lg);
            border: 1px solid rgba(255, 255, 255, 0.8);
        }
        
        .breadcrumbs ol {
            display: flex;
            list-style: none;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .breadcrumbs li {
            display: flex;
            align-items: center;
            font-size: 15px;
            font-weight: 500;
        }
        
        .breadcrumbs a {
            color: var(--primary);
            text-decoration: none;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 10px;
        }
        
        .breadcrumbs a:hover {
            background: rgba(59, 130, 246, 0.1);
            transform: translateY(-2px);
        }
        
        .breadcrumbs .separator {
            margin: 0 5px;
            color: var(--dark-gray);
            opacity: 0.5;
        }
        
        .breadcrumbs .current {
            color: var(--text);
            font-weight: 700;
            background: var(--gradient-subtle);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            padding: 8px 16px;
        }
        
        /* 🎪 ОСНОВНАЯ ИНФОРМАЦИЯ О ТОВАРЕ */
        .product-main {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            margin-bottom: 100px;
        }
        
        @media (max-width: 992px) {
            .product-main {
                grid-template-columns: 1fr;
                gap: 40px;
            }
        }
        
        /* 🖼️ ГАЛЕРЕЯ */
        .product-gallery {
            background: var(--white);
            border-radius: 30px;
            overflow: hidden;
            box-shadow: var(--shadow-xxl);
            border: 1px solid var(--gray);
        }
        
        .main-image {
            width: 100%;
            height: 500px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(45deg, var(--off-white), var(--light-gray));
            cursor: zoom-in;
            transition: transform 0.6s;
        }
        
        .main-image:hover {
            transform: scale(1.02);
        }
        
        .main-image img {
            max-width: 90%;
            max-height: 90%;
            object-fit: contain;
            transition: transform 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        
        .main-image:hover img {
            transform: scale(1.05);
        }
        
        .thumbnails {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            padding: 30px;
            background: var(--off-white);
        }
        
        .thumbnail {
            height: 100px;
            border-radius: 15px;
            overflow: hidden;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.4s;
            background: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .thumbnail:hover, .thumbnail.active {
            border-color: var(--primary);
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        /* 📋 ИНФОРМАЦИЯ О ТОВАРЕ */
        .product-info {
            background: var(--white);
            padding: 50px;
            border-radius: 30px;
            box-shadow: var(--shadow-xxl);
            border: 1px solid var(--gray);
            position: relative;
            overflow: hidden;
        }
        
        .product-info::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-main);
        }
        
        .product-header {
            margin-bottom: 30px;
            padding-bottom: 25px;
            border-bottom: 1px solid var(--gray);
        }
        
        .product-category {
            font-size: 14px;
            color: var(--primary);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .product-title {
            font-size: 42px;
            font-weight: 800;
            color: var(--text);
            line-height: 1.2;
            margin-bottom: 20px;
        }
        
        .product-rating {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .stars {
            color: var(--warm);
            font-size: 20px;
        }
        
        .rating-count {
            color: var(--dark-gray);
            font-weight: 600;
        }
        
        /* 💰 ЦЕНА И НАЛИЧИЕ */
        .price-section {
            margin-bottom: 30px;
            padding-bottom: 25px;
            border-bottom: 1px solid var(--gray);
        }
        
        .price-container {
            display: flex;
            align-items: center;
            gap: 25px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .current-price {
            font-size: 48px;
            font-weight: 900;
            background: var(--gradient-main);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            display: flex;
            align-items: baseline;
            gap: 5px;
        }
        
        .current-price::before {
            content: '₽';
            font-size: 36px;
            opacity: 0.9;
        }
        
        .old-price {
            font-size: 32px;
            color: var(--dark-gray);
            text-decoration: line-through;
            font-weight: 600;
        }
        
        .discount-badge {
            background: var(--gradient-main);
            color: white;
            padding: 10px 25px;
            border-radius: 25px;
            font-size: 16px;
            font-weight: 800;
            box-shadow: var(--shadow-md);
        }
        
        .stock-status {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 18px;
            font-weight: 700;
        }
        
        .stock-in {
            color: var(--secondary);
        }
        
        .stock-low {
            color: var(--warm);
        }
        
        .stock-out {
            color: #EF4444;
        }
        
        /* 📊 ХАРАКТЕРИСТИКИ */
        .product-specs {
            margin-bottom: 35px;
        }
        
        .specs-title {
            font-size: 24px;
            font-weight: 800;
            color: var(--text);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--gray);
        }
        
        .specs-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        
        @media (max-width: 768px) {
            .specs-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .spec-item {
            padding: 20px;
            background: var(--off-white);
            border-radius: 15px;
            transition: all 0.3s;
            border: 1px solid transparent;
        }
        
        .spec-item:hover {
            border-color: var(--primary-light);
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }
        
        .spec-label {
            font-size: 14px;
            color: var(--dark-gray);
            margin-bottom: 8px;
            font-weight: 600;
        }
        
        .spec-value {
            font-size: 17px;
            font-weight: 700;
            color: var(--text);
        }
        
        /* 📝 ОПИСАНИЕ */
        .product-description {
            margin-bottom: 40px;
        }
        
        .description-title {
            font-size: 24px;
            font-weight: 800;
            color: var(--text);
            margin-bottom: 20px;
        }
        
        .description-content {
            font-size: 18px;
            line-height: 1.8;
            color: var(--text-light);
        }
        
        /* 🔘 КНОПКИ ДЕЙСТВИЙ */
        .product-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 40px;
        }
        
        .btn {
            padding: 20px 30px;
            border-radius: 15px;
            font-weight: 700;
            font-size: 16px;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: none;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: 0.6s;
        }
        
        .btn:hover::before {
            left: 100%;
        }
        
        .btn-primary {
            background: var(--gradient-main);
            color: white;
            box-shadow: var(--shadow-lg);
        }
        
        .btn-primary:hover {
            transform: translateY(-5px) scale(1.05);
            box-shadow: var(--shadow-xl), var(--glow-blue);
        }
        
        .btn-secondary {
            background: var(--white);
            color: var(--primary);
            border: 2px solid var(--primary);
        }
        
        .btn-secondary:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg), var(--glow-blue);
        }
        
        .btn-success {
            background: var(--secondary);
            color: white;
            box-shadow: var(--shadow-lg);
        }
        
        .btn-success:hover {
            background: var(--secondary-dark);
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl), var(--glow-green);
        }
        
        .btn-wishlist {
            background: transparent;
            color: var(--text);
            border: 2px solid var(--gray);
        }
        
        .btn-wishlist:hover {
            border-color: #EF4444;
            color: #EF4444;
            transform: translateY(-5px);
        }
        
        /* 📊 МЕТА ИНФОРМАЦИЯ */
        .product-meta {
            display: flex;
            gap: 30px;
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px solid var(--gray);
            font-size: 14px;
            color: var(--dark-gray);
            flex-wrap: wrap;
        }
        
        .product-meta span {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background: var(--off-white);
            border-radius: 10px;
        }
        
        /* 🏷️ КАТЕГОРИИ */
        .categories-section {
            margin: 100px 0;
        }
        
        .section-title {
            text-align: center;
            font-size: 48px;
            font-weight: 800;
            color: var(--text);
            margin-bottom: 60px;
            position: relative;
            letter-spacing: -1px;
        }
        
        .section-title::after {
            content: '';
            display: block;
            width: 150px;
            height: 4px;
            background: var(--gradient-main);
            margin: 20px auto;
            border-radius: 2px;
            box-shadow: var(--glow-blue);
        }
        
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
        }
        
        .category-card {
            background: var(--white);
            padding: 40px 30px;
            border-radius: 25px;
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
            transform: translateY(-15px) scale(1.05);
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
            font-size: 48px;
            margin-bottom: 20px;
            color: var(--primary);
            transition: all 0.6s;
        }
        
        .category-card:hover .category-icon {
            color: var(--accent);
            transform: scale(1.2) rotate(10deg);
        }
        
        .category-name {
            font-size: 20px;
            font-weight: 700;
            color: var(--text);
            font-family: 'Montserrat', sans-serif;
            transition: color 0.3s;
        }
        
        .category-card:hover .category-name {
            color: var(--primary);
        }
        
        /* 🛒 ПОХОЖИЕ ТОВАРЫ */
        .similar-products {
            margin: 100px 0;
        }
        
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 40px;
            perspective: 1000px;
        }
        
        .product-card {
            background: var(--white);
            border-radius: 25px;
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
            transform: translateY(-20px) rotateX(5deg) rotateY(5deg);
            box-shadow: var(--shadow-xxl),
                        0 0 50px rgba(59, 130, 246, 0.2),
                        0 0 80px rgba(139, 92, 246, 0.1);
        }
        
        .product-card-image {
            height: 250px;
            overflow: hidden;
            background: linear-gradient(45deg, var(--off-white), var(--light-gray));
            position: relative;
        }
        
        .product-card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 1s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        
        .product-card:hover .product-card-image img {
            transform: scale(1.1) rotate(1deg);
        }
        
        .product-card-info {
            padding: 30px;
            position: relative;
            z-index: 1;
        }
        
        .product-card-category {
            font-size: 12px;
            color: var(--primary);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 10px;
            display: block;
        }
        
        .product-card-name {
            font-size: 22px;
            font-weight: 800;
            margin-bottom: 15px;
            color: var(--text);
            font-family: 'Montserrat', sans-serif;
            line-height: 1.3;
            height: 56px;
            overflow: hidden;
        }
        
        .product-card-price {
            font-size: 28px;
            font-weight: 900;
            background: var(--gradient-main);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 25px;
            display: flex;
            align-items: baseline;
            gap: 5px;
        }
        
        .product-card-price::before {
            content: '₽';
            font-size: 22px;
            opacity: 0.9;
        }
        
        .product-card-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            background: transparent;
            color: var(--primary);
            padding: 15px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 700;
            font-size: 15px;
            border: 2px solid var(--primary);
            transition: all 0.4s;
            position: relative;
            overflow: hidden;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .product-card-btn::before {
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
        
        .product-card-btn:hover {
            color: white;
            border-color: transparent;
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg), var(--glow-blue);
        }
        
        .product-card-btn:hover::before {
            left: 0;
        }
        
        /* 📧 ФУТЕР */
        footer {
            background: linear-gradient(135deg, #1F2937, #111827);
            color: white;
            padding: 100px 0 50px;
            margin-top: 100px;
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
        
        /* 📱 АДАПТИВНОСТЬ */
        @media (max-width: 1024px) {
            .container {
                padding: 0 30px;
            }
            
            .product-title {
                font-size: 36px;
            }
            
            .section-title {
                font-size: 40px;
            }
            
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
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
            
            .product-actions {
                grid-template-columns: 1fr;
            }
            
            .section-title {
                font-size: 32px;
            }
            
            .breadcrumbs {
                margin-top: 130px;
                padding: 20px;
            }
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 0 20px;
            }
            
            .product-title {
                font-size: 28px;
            }
            
            .current-price {
                font-size: 36px;
            }
            
            .old-price {
                font-size: 24px;
            }
            
            .breadcrumbs ol {
                font-size: 13px;
            }
            
            .product-info {
                padding: 30px 20px;
            }
            
            .products-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* 🔍 МОДАЛЬНОЕ ОКНО */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.95);
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(10px);
        }
        
        .modal-content {
            max-width: 90%;
            max-height: 90%;
            position: relative;
        }
        
        .modal-content img {
            width: 100%;
            height: auto;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        .close-modal {
            position: absolute;
            top: 20px;
            right: 30px;
            color: white;
            font-size: 50px;
            cursor: pointer;
            transition: all 0.3s;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            backdrop-filter: blur(5px);
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .close-modal:hover {
            color: var(--primary);
            background: rgba(255,255,255,0.2);
            transform: rotate(90deg) scale(1.1);
        }
        
        /* 🔔 УВЕДОМЛЕНИЯ */
        .notification {
            position: fixed;
            top: 30px;
            right: 30px;
            background: var(--gradient-main);
            color: white;
            padding: 20px 30px;
            border-radius: 15px;
            box-shadow: var(--shadow-xxl), var(--glow-blue);
            z-index: 3000;
            animation: slideInRight 0.3s ease, slideOutRight 0.3s ease 2.7s;
            display: flex;
            align-items: center;
            gap: 15px;
            max-width: 400px;
        }
        
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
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
                    <a href="index.php#categories" class="nav-link">Коллекции</a>
                    <a href="#contact" class="nav-link">Контакты</a>
                    <a href="admin/" class="nav-link nav-cta">Админ</a>
                </nav>
            </div>
        </div>
    </header>

    <main class="container">
        <!-- Хлебные крошки -->
        <nav class="breadcrumbs animate-on-scroll">
            <ol>
                <li><a href="index.php"><i class="fas fa-home"></i> Главная</a></li>
                <li class="separator">/</li>
                <li><a href="catalog.php">Каталог</a></li>
                <?php if ($product['category_id']): ?>
                    <li class="separator">/</li>
                    <li><a href="catalog.php?category=<?= $product['category_id'] ?>"><?= safe($product['category_name']) ?></a></li>
                <?php endif; ?>
                <li class="separator">/</li>
                <li class="current"><?= safe($product['name']) ?></li>
            </ol>
        </nav>

        <!-- Основная информация о товаре -->
        <div class="product-main animate-on-scroll">
            <!-- Галерея изображений -->
            <div class="product-gallery">
                <div class="main-image" onclick="openModal()">
                    <img src="admin/uploads/<?= safe($product['image_url']) ?>" 
                         alt="<?= safe($product['name']) ?>"
                         id="current-image">
                </div>
                
                <div class="thumbnails">
                    <div class="thumbnail active" onclick="changeImage('admin/uploads/<?= safe($product['image_url']) ?>')">
                        <img src="admin/uploads/<?= safe($product['image_url']) ?>" 
                             alt="<?= safe($product['name'] . ' - вид 1') ?>">
                    </div>
                    
                    <!-- Дополнительные изображения -->
                    <?php for ($i = 2; $i <= 4; $i++): ?>
                        <div class="thumbnail" onclick="changeImage('https://images.unsplash.com/photo-1586023492125-27b2c045efd7?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80')">
                            <img src="https://images.unsplash.com/photo-1586023492125-27b2c045efd7?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" 
                                 alt="<?= safe($product['name'] . ' - вид ' . $i) ?>">
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Информация о товаре -->
            <div class="product-info">
                <div class="product-header">
                    <div class="product-category">
                        <i class="fas fa-tag"></i>
                        <?= safe($product['category_name'] ?? 'Без категории') ?>
                    </div>
                    <h1 class="product-title"><?= safe($product['name']) ?></h1>
                    
                    <div class="product-rating">
                        <div class="stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star<?= $i <= 4 ? '' : '-half-alt' ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <span class="rating-count">4.8 (42 отзыва)</span>
                    </div>
                </div>

                <!-- Цена и наличие -->
                <div class="price-section">
                    <div class="price-container">
                        <div class="current-price"><?= number_format($product['price'], 0, ',', ' ') ?></div>
                        
                        <?php if ($product['old_price'] && $product['old_price'] > $product['price']): ?>
                            <div class="old-price"><?= number_format($product['old_price'], 0, ',', ' ') ?> ₽</div>
                            <div class="discount-badge">
                                -<?= round(100 - ($product['price'] / $product['old_price'] * 100)) ?>%
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="stock-status">
                        <?php if ($product['stock'] > 0): ?>
                            <?php if ($product['stock'] <= 3): ?>
                                <span class="stock-low">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    Осталось мало: <?= $product['stock'] ?> шт.
                                </span>
                            <?php else: ?>
                                <span class="stock-in">
                                    <i class="fas fa-check-circle"></i>
                                    В наличии: <?= $product['stock'] ?> шт.
                                </span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="stock-out">
                                <i class="fas fa-times-circle"></i>
                                Нет в наличии
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Характеристики -->
                <div class="product-specs">
                    <h3 class="specs-title">Характеристики</h3>
                    <div class="specs-grid">
                        <?php if ($product['material']): ?>
                            <div class="spec-item">
                                <span class="spec-label">Материал</span>
                                <span class="spec-value"><?= safe($product['material']) ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($product['color']): ?>
                            <div class="spec-item">
                                <span class="spec-label">Цвет</span>
                                <span class="spec-value"><?= safe($product['color']) ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($product['dimensions']): ?>
                            <div class="spec-item">
                                <span class="spec-label">Размеры</span>
                                <span class="spec-value"><?= safe($product['dimensions']) ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <div class="spec-item">
                            <span class="spec-label">Артикул</span>
                            <span class="spec-value">#KR<?= str_pad($product['id'], 4, '0', STR_PAD_LEFT) ?></span>
                        </div>
                        
                        <div class="spec-item">
                            <span class="spec-label">Категория</span>
                            <span class="spec-value"><?= safe($product['category_name'] ?? 'Не указана') ?></span>
                        </div>
                        
                        <div class="spec-item">
                            <span class="spec-label">Популярный</span>
                            <span class="spec-value"><?= $product['is_featured'] ? '✓ Бестселлер' : '—' ?></span>
                        </div>
                    </div>
                </div>

                <!-- Описание -->
                <div class="product-description">
                    <h3 class="description-title">Описание</h3>
                    <div class="description-content">
                        <?= nl2br(safe($product['description'] ?? 'Современный дизайн, качественные материалы и безупречное исполнение. Этот товар создан для тех, кто ценит комфорт и стиль.')) ?>
                    </div>
                </div>

                <!-- Мета информация -->
                <div class="product-meta">
                    <span><i class="fas fa-calendar"></i> Добавлен: <?= date('d.m.Y', strtotime($product['created_at'])) ?></span>
                    <span><i class="fas fa-eye"></i> Просмотров: <?= ($product['views'] ?? 0) + 1 ?></span>
                    <span><i class="fas fa-shopping-bag"></i> Продано: <?= rand(5, 50) ?> шт.</span>
                </div>

                <!-- Кнопки действий -->
                <div class="product-actions">
                    <?php if ($product['stock'] > 0): ?>
                        <button class="btn btn-success" onclick="addToCart()">
                            <i class="fas fa-shopping-cart"></i> В корзину
                        </button>
                        <a href="catalog.php?category=<?= $product['category_id'] ?>" class="btn btn-primary">
                            <i class="fas fa-list"></i> Вся категория
                        </a>
                    <?php else: ?>
                        <button class="btn btn-secondary" onclick="notifyMe()">
                            <i class="fas fa-bell"></i> Сообщить о поступлении
                        </button>
                    <?php endif; ?>
                    
                    <a href="catalog.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Назад в каталог
                    </a>
                    
                    <button class="btn btn-wishlist" onclick="toggleWishlist()">
                        <i class="far fa-heart"></i> В избранное
                    </button>
                </div>
            </div>
        </div>

        <!-- Категории -->
        <section class="categories-section animate-on-scroll">
            <h2 class="section-title">Коллекции</h2>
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
                    <a href="catalog.php?category=<?= $category['id'] ?>" class="category-card">
                        <div class="category-icon"><i class="<?= $icon ?>"></i></div>
                        <div class="category-name"><?= safe($category['name']) ?></div>
                    </a>
                <?php endwhile; ?>
            </div>
        </section>

        <!-- Похожие товары -->
        <?php if (!empty($similar_products)): ?>
            <section class="similar-products animate-on-scroll">
                <h2 class="section-title">Похожие товары</h2>
                <div class="products-grid">
                    <?php foreach($similar_products as $similar): ?>
                        <div class="product-card">
                            <?php if ($similar['old_price'] && $similar['old_price'] > $similar['price']): ?>
                                <div class="discount-badge" style="position: absolute; top: 20px; right: 20px; z-index: 3;">
                                    АКЦИЯ
                                </div>
                            <?php endif; ?>
                            
                            <div class="product-card-image">
                                <img src="admin/uploads/<?= safe($similar['image_url']) ?>" 
                                     alt="<?= safe($similar['name']) ?>">
                            </div>
                            <div class="product-card-info">
                                <div class="product-card-category">
                                    <?= safe($product['category_name'] ?? 'ПРЕМИУМ') ?>
                                </div>
                                <h4 class="product-card-name"><?= safe($similar['name']) ?></h4>
                                <div class="product-card-price">
                                    <?= number_format($similar['price'], 0, ',', ' ') ?>
                                </div>
                                <a href="product.php?id=<?= $similar['id'] ?>" class="product-card-btn">
                                    <i class="fas fa-eye"></i>
                                    Подробнее
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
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
                        <a href="index.php#categories">Коллекции</a>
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

    <!-- Модальное окно -->
    <div id="image-modal" class="modal">
        <span class="close-modal" onclick="closeModal()">&times;</span>
        <div class="modal-content">
            <img id="modal-image" src="" alt="">
        </div>
    </div>

    <!-- Библиотеки -->
    <script src="https://cdn.jsdelivr.net/particles.js/2.0.0/particles.min.js"></script>
    
    <script>
        // Частицы
        particlesJS('particles-js', {
            particles: {
                number: { value: 80, density: { enable: true, value_area: 800 } },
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

        // Смена изображения
        function changeImage(src) {
            const mainImage = document.getElementById('current-image');
            const modalImage = document.getElementById('modal-image');
            
            mainImage.src = src;
            modalImage.src = src;
            
            // Обновляем активную миниатюру
            document.querySelectorAll('.thumbnail').forEach(thumb => {
                thumb.classList.remove('active');
            });
            event.currentTarget.classList.add('active');
        }

        // Модальное окно
        function openModal() {
            const modal = document.getElementById('image-modal');
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        function closeModal() {
            const modal = document.getElementById('image-modal');
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        // Клик вне изображения закрывает модальное окно
        document.getElementById('image-modal').addEventListener('click', function(e) {
            if (e.target === this || e.target.classList.contains('close-modal')) {
                closeModal();
            }
        });

        // Escape закрывает модальное окно
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closeModal();
        });

        // Избранное
        function toggleWishlist() {
            const btn = document.querySelector('.btn-wishlist');
            const icon = btn.querySelector('i');
            const isActive = icon.classList.contains('fas');
            
            if (!isActive) {
                icon.classList.remove('far');
                icon.classList.add('fas');
                btn.innerHTML = '<i class="fas fa-heart"></i> В избранном';
                btn.style.color = '#EF4444';
                showNotification('Товар добавлен в избранное');
            } else {
                icon.classList.remove('fas');
                icon.classList.add('far');
                btn.innerHTML = '<i class="far fa-heart"></i> В избранное';
                btn.style.color = '';
                showNotification('Товар удален из избранного');
            }
        }

        // Корзина
        function addToCart() {
            showNotification('Товар добавлен в корзину');
        }

        // Уведомление о поступлении
        function notifyMe() {
            const email = prompt('Введите ваш email для уведомления о поступлении:');
            if (email) {
                showNotification(`Мы уведомим вас на ${email} о поступлении товара`);
            }
        }

        // Показать уведомление
        function showNotification(message) {
            // Удаляем предыдущие уведомления
            document.querySelectorAll('.notification').forEach(n => n.remove());
            
            const notification = document.createElement('div');
            notification.className = 'notification';
            notification.innerHTML = `
                <i class="fas fa-check-circle"></i>
                <span>${message}</span>
            `;
            
            document.body.appendChild(notification);
            
            // Автоудаление через 3 секунды
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 3000);
        }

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

        // Параллакс при движении мыши
        document.addEventListener('mousemove', (e) => {
            const depth = 0.03;
            const x = (window.innerWidth - e.pageX * depth) / 100;
            const y = (window.innerHeight - e.pageY * depth) / 100;
            
            const elements = document.querySelectorAll('.product-title, .current-price');
            elements.forEach(el => {
                el.style.transform = `translate(${x}px, ${y}px)`;
            });
        });
    </script>
</body>
</html>
[file content end]