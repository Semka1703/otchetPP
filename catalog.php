<?php
require_once 'config.php';

// Получаем параметры фильтрации
$category_id = isset($_GET['category']) ? intval($_GET['category']) : 0;
$search = isset($_GET['search']) ? safe($_GET['search']) : '';
$min_price = isset($_GET['min_price']) ? floatval($_GET['min_price']) : 0;
$max_price = isset($_GET['max_price']) ? floatval($_GET['max_price']) : 0;
$sort = isset($_GET['sort']) ? safe($_GET['sort']) : 'newest';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 12; // Товаров на странице
$offset = ($page - 1) * $limit;

// Получаем все категории для фильтра
$categories_result = $conn->query("SELECT * FROM categories ORDER BY name");
$categories = [];
while($row = $categories_result->fetch_assoc()) {
    $categories[] = $row;
}

// Формируем SQL запрос
$sql = "SELECT SQL_CALC_FOUND_ROWS p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.stock > 0";

$conditions = [];
$params = [];

if ($category_id > 0) {
    $conditions[] = "p.category_id = ?";
    $params[] = $category_id;
}

if (!empty($search)) {
    $conditions[] = "(p.name LIKE ? OR p.description LIKE ? OR p.material LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($min_price > 0) {
    $conditions[] = "p.price >= ?";
    $params[] = $min_price;
}

if ($max_price > 0) {
    $conditions[] = "p.price <= ?";
    $params[] = $max_price;
}

if (!empty($conditions)) {
    $sql .= " AND " . implode(" AND ", $conditions);
}

// Сортировка
switch ($sort) {
    case 'price_asc':
        $sql .= " ORDER BY p.price ASC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY p.price DESC";
        break;
    case 'name':
        $sql .= " ORDER BY p.name ASC";
        break;
    case 'popular':
        $sql .= " ORDER BY p.is_featured DESC, p.created_at DESC";
        break;
    default:
        $sql .= " ORDER BY p.created_at DESC";
        break;
}

// Добавляем пагинацию
$sql .= " LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

// Подготавливаем и выполняем запрос
$stmt = $conn->prepare($sql);
if ($stmt) {
    $types = str_repeat('s', count($params));
    foreach ($params as $key => $value) {
        $params[$key] = (string)$value;
    }
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $products = $result->fetch_all(MYSQLI_ASSOC);
    
    $total_result = $conn->query("SELECT FOUND_ROWS() as total");
    $total_row = $total_result->fetch_assoc();
    $total_products = $total_row['total'];
    $total_pages = ceil($total_products / $limit);
} else {
    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.stock > 0 
            ORDER BY p.created_at DESC 
            LIMIT $limit OFFSET $offset";
    $result = $conn->query($sql);
    $products = $result->fetch_all(MYSQLI_ASSOC);
    
    $total_result = $conn->query("SELECT COUNT(*) as total FROM products WHERE stock > 0");
    $total_row = $total_result->fetch_assoc();
    $total_products = $total_row['total'];
    $total_pages = ceil($total_products / $limit);
}

// Получаем минимальную и максимальную цены для фильтра
$price_range = $conn->query("SELECT MIN(price) as min_price, MAX(price) as max_price FROM products WHERE stock > 0");
$price_data = $price_range->fetch_assoc();
$min_price_all = $price_data['min_price'] ?? 0;
$max_price_all = $price_data['max_price'] ?? 100000;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Каталог | Kraft Мебель будущего</title>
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
        
        /* 🌟 КАТАЛОГ С ФИЛЬТРАМИ */
        .catalog-header {
            min-height: 60vh;
            display: flex;
            align-items: center;
            position: relative;
            padding-top: 120px;
            overflow: hidden;
            margin-bottom: 50px;
        }
        
        .catalog-bg {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, 
                rgba(59, 130, 246, 0.08) 0%,
                rgba(139, 92, 246, 0.04) 100%);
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
        
        .catalog-title {
            font-size: 84px;
            font-weight: 900;
            margin-bottom: 20px;
            line-height: 1.1;
            letter-spacing: -1.5px;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            text-shadow: 0 10px 30px rgba(59, 130, 246, 0.1);
        }
        
        .catalog-subtitle {
            font-size: 22px;
            color: var(--text-light);
            margin-bottom: 50px;
            max-width: 700px;
            line-height: 1.7;
            font-weight: 400;
        }
        
        /* 🎪 ФИЛЬТРЫ В СТИЛЕ СТЕКЛА */
        .filters-sidebar {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(20px) saturate(180%);
            border-radius: 28px;
            padding: 40px;
            box-shadow: var(--shadow-xl);
            border: 1px solid rgba(255, 255, 255, 0.8);
            position: sticky;
            top: 150px;
            margin-right: 40px;
            height: fit-content;
        }
        
        .filter-section {
            margin-bottom: 35px;
            padding-bottom: 30px;
            border-bottom: 1px solid rgba(0,0,0,0.08);
        }
        
        .filter-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .filter-title {
            font-size: 22px;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .filter-title i {
            font-size: 20px;
            background: var(--gradient-main);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .category-list {
            list-style: none;
        }
        
        .category-item {
            margin-bottom: 12px;
        }
        
        .category-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px 20px;
            border-radius: 16px;
            text-decoration: none;
            color: var(--text);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: 2px solid transparent;
            background: rgba(255, 255, 255, 0.5);
        }
        
        .category-link:hover {
            background: white;
            border-color: var(--primary-light);
            transform: translateX(10px) translateY(-3px);
            box-shadow: var(--shadow-lg), var(--glow-blue);
        }
        
        .category-link.active {
            background: var(--gradient-main);
            color: white;
            border-color: var(--primary);
            box-shadow: var(--shadow-md);
        }
        
        .category-count {
            background: rgba(255, 255, 255, 0.2);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 700;
        }
        
        .category-link.active .category-count {
            background: rgba(255, 255, 255, 0.3);
            color: white;
        }
        
        .search-box {
            position: relative;
        }
        
        .search-input {
            width: 100%;
            padding: 18px 25px 18px 60px;
            border: 2px solid var(--gray);
            border-radius: 16px;
            font-size: 16px;
            background: white;
            transition: all 0.4s;
            font-family: 'Manrope', sans-serif;
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: var(--glow-blue);
        }
        
        .search-icon {
            position: absolute;
            left: 25px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary);
            font-size: 20px;
        }
        
        .price-inputs {
            display: flex;
            gap: 15px;
            margin-top: 15px;
        }
        
        .price-input {
            flex: 1;
            padding: 15px 20px;
            border: 2px solid var(--gray);
            border-radius: 12px;
            font-size: 16px;
            background: white;
            font-family: 'Manrope', sans-serif;
            transition: all 0.3s;
        }
        
        .price-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: var(--glow-blue);
        }
        
        .sort-select {
            width: 100%;
            padding: 18px 25px;
            border: 2px solid var(--gray);
            border-radius: 16px;
            font-size: 16px;
            background: white;
            cursor: pointer;
            font-family: 'Manrope', sans-serif;
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%233B82F6' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 25px center;
            background-size: 20px;
            transition: all 0.3s;
        }
        
        .sort-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: var(--glow-blue);
        }
        
        .filter-btn {
            width: 100%;
            padding: 20px;
            background: var(--gradient-main);
            color: white;
            border: none;
            border-radius: 16px;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin-top: 20px;
            letter-spacing: 0.5px;
            box-shadow: var(--shadow-lg);
        }
        
        .filter-btn:hover {
            transform: translateY(-5px) scale(1.02);
            box-shadow: var(--shadow-xl), var(--glow-purple);
        }
        
        .reset-btn {
            width: 100%;
            padding: 16px;
            background: transparent;
            color: var(--text-light);
            border: 2px solid var(--gray);
            border-radius: 12px;
            font-size: 16px;
            margin-top: 15px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .reset-btn:hover {
            background: var(--light-gray);
            border-color: var(--medium-gray);
            transform: translateY(-2px);
        }
        
        /* 🛒 СЕТКА ТОВАРОВ */
        .products-header {
            background: white;
            padding: 30px 40px;
            border-radius: 24px;
            margin-bottom: 50px;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--gray);
        }
        
        .products-title {
            font-size: 48px;
            font-weight: 800;
            margin-bottom: 15px;
            color: var(--text);
        }
        
        .products-count {
            font-size: 18px;
            color: var(--text-light);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .products-count i {
            color: var(--primary);
        }
        
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 40px;
        }
        
        .product-card {
            background: var(--white);
            border-radius: 28px;
            overflow: hidden;
            box-shadow: var(--shadow-xl);
            transition: all 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            border: 1px solid var(--gray);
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
            transform: translateY(-15px);
            box-shadow: var(--shadow-xxl),
                        0 0 40px rgba(59, 130, 246, 0.15),
                        0 0 60px rgba(139, 92, 246, 0.08);
        }
        
        .product-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            background: var(--gradient-main);
            color: white;
            padding: 10px 24px;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 700;
            z-index: 3;
            box-shadow: var(--shadow-lg);
            letter-spacing: 0.5px;
        }
        
        .product-badge.featured {
            background: linear-gradient(135deg, var(--warm), #F97316);
        }
        
        .product-badge.sale {
            background: linear-gradient(135deg, #EF4444, #DC2626);
        }
        
        .product-image {
            height: 280px;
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
            opacity: 0.15;
        }
        
        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 1s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            filter: brightness(0.95);
            transform-origin: center;
        }
        
        .product-card:hover .product-image img {
            transform: scale(1.08);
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
            font-size: 24px;
            font-weight: 800;
            margin-bottom: 15px;
            color: var(--text);
            font-family: 'Montserrat', sans-serif;
            line-height: 1.3;
            min-height: 60px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .product-description {
            font-size: 15px;
            color: var(--text-light);
            margin-bottom: 20px;
            line-height: 1.6;
            min-height: 48px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .product-specs {
            display: flex;
            gap: 20px;
            margin-bottom: 25px;
            font-size: 14px;
            color: var(--dark-gray);
        }
        
        .product-spec {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .product-price {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .current-price {
            font-size: 32px;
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
            font-size: 24px;
            opacity: 0.9;
        }
        
        .old-price {
            font-size: 20px;
            color: var(--dark-gray);
            text-decoration: line-through;
        }
        
        .product-stock {
            font-size: 14px;
            margin-bottom: 25px;
            padding: 12px 20px;
            border-radius: 12px;
            background: var(--off-white);
            display: inline-flex;
            align-items: center;
            gap: 10px;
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
        
        .product-btn {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            background: transparent;
            color: var(--primary);
            padding: 18px 36px;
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
        
        /* 📄 ПАГИНАЦИЯ */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 15px;
            margin: 80px 0 40px;
            flex-wrap: wrap;
        }
        
        .pagination a, .pagination span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 60px;
            height: 60px;
            padding: 0 20px;
            border-radius: 16px;
            text-decoration: none;
            font-weight: 700;
            font-size: 16px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            background: white;
            color: var(--text);
            border: 2px solid var(--gray);
            box-shadow: var(--shadow-sm);
        }
        
        .pagination a:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg), var(--glow-blue);
        }
        
        .pagination .active {
            background: var(--gradient-main);
            color: white;
            border-color: var(--primary);
            box-shadow: var(--shadow-md);
        }
        
        .pagination .disabled {
            background: var(--light-gray);
            color: var(--medium-gray);
            cursor: not-allowed;
            transform: none !important;
        }
        
        /* 🎪 СООБЩЕНИЕ "ТОВАРЫ НЕ НАЙДЕНЫ" */
        .empty-catalog {
            grid-column: 1 / -1;
            text-align: center;
            padding: 100px 40px;
            background: white;
            border-radius: 28px;
            box-shadow: var(--shadow-xl);
            border: 1px solid var(--gray);
        }
        
        .empty-catalog i {
            font-size: 80px;
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 30px;
        }
        
        .empty-catalog h3 {
            color: var(--text);
            margin-bottom: 20px;
            font-size: 36px;
            font-weight: 800;
        }
        
        .empty-catalog p {
            color: var(--text-light);
            margin-bottom: 40px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            font-size: 18px;
            line-height: 1.7;
        }
        
        .hero-cta {
            display: inline-flex;
            align-items: center;
            gap: 15px;
            background: var(--gradient-main);
            color: white;
            padding: 20px 45px;
            border-radius: 16px;
            text-decoration: none;
            font-weight: 700;
            font-size: 18px;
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
        @media (max-width: 1200px) {
            .container {
                padding: 0 30px;
            }
            
            .catalog-title {
                font-size: 64px;
            }
            
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
                gap: 30px;
            }
            
            .catalog-container {
                flex-direction: column;
            }
            
            .filters-sidebar {
                position: static;
                margin-right: 0;
                margin-bottom: 40px;
            }
        }
        
        @media (max-width: 992px) {
            .catalog-container {
                flex-direction: column;
            }
            
            .filters-sidebar {
                position: static;
                margin-right: 0;
                margin-bottom: 40px;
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
            
            .catalog-title {
                font-size: 48px;
            }
            
            .catalog-subtitle {
                font-size: 18px;
            }
            
            .products-title {
                font-size: 36px;
            }
            
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            }
            
            .filter-title {
                font-size: 20px;
            }
            
            .price-inputs {
                flex-direction: column;
            }
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 0 20px;
            }
            
            .catalog-title {
                font-size: 36px;
            }
            
            .hero-cta {
                padding: 18px 36px;
                font-size: 16px;
            }
            
            .products-grid {
                grid-template-columns: 1fr;
            }
            
            .filters-sidebar {
                padding: 25px;
            }
            
            .filter-title {
                font-size: 18px;
            }
            
            .product-card {
                max-width: 350px;
                margin: 0 auto;
            }
        }
        
        /* 📋 ОСНОВНОЙ МАКЕТ КАТАЛОГА */
        .catalog-container {
            display: flex;
            gap: 40px;
            margin-bottom: 100px;
        }
        
        .filters-column {
            flex: 0 0 320px;
        }
        
        .products-column {
            flex: 1;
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
                    <a href="catalog.php" class="nav-link active">Каталог</a>
                    <a href="#categories" class="nav-link">Коллекции</a>
                    <a href="#contact" class="nav-link">Контакты</a>
                    <a href="admin/" class="nav-link nav-cta">Админ</a>
                </nav>
            </div>
        </div>
    </header>

    <main>
        <!-- Заголовок каталога -->
        <section class="catalog-header">
            <div class="catalog-bg"></div>
            <div class="grid-bg"></div>
            <div class="container">
                <div class="hero-content animate-on-scroll">
                    <h1 class="catalog-title">ИССЛЕДУЙТЕ<br>НАШ КАТАЛОГ</h1>
                    <p class="catalog-subtitle">
                        Более 1000+ предметов мебели от ведущих дизайнеров. 
                        Найдите идеальное сочетание стиля, комфорта и функциональности для вашего пространства.
                    </p>
                </div>
            </div>
        </section>

        <!-- Каталог с фильтрами -->
        <div class="container catalog-container">
            <!-- Фильтры -->
            <aside class="filters-column">
                <div class="filters-sidebar animate-on-scroll">
                    <form method="GET" action="catalog.php" id="filter-form">
                        <!-- Поиск -->
                        <div class="filter-section">
                            <h3 class="filter-title">
                                <i class="fas fa-search"></i> Поиск
                            </h3>
                            <div class="search-box">
                                <i class="fas fa-search search-icon"></i>
                                <input type="text" 
                                       name="search" 
                                       class="search-input" 
                                       placeholder="Название, материал, цвет..." 
                                       value="<?= $search ?>">
                            </div>
                        </div>
                        
                        <!-- Категории -->
                        <div class="filter-section">
                            <h3 class="filter-title">
                                <i class="fas fa-layer-group"></i> Категории
                            </h3>
                            <ul class="category-list">
                                <li class="category-item">
                                    <a href="catalog.php<?= $search ? '?search=' . urlencode($search) : '' ?>" 
                                       class="category-link <?= $category_id == 0 ? 'active' : '' ?>">
                                        <span>Все категории</span>
                                        <span class="category-count"><?= $total_products ?></span>
                                    </a>
                                </li>
                                <?php foreach($categories as $cat): 
                                    $count_sql = "SELECT COUNT(*) as count FROM products WHERE category_id = " . $cat['id'] . " AND stock > 0";
                                    $count_result = $conn->query($count_sql);
                                    $count = $count_result->fetch_assoc()['count'];
                                    
                                    if ($count > 0): ?>
                                        <li class="category-item">
                                            <a href="catalog.php?category=<?= $cat['id'] ?><?= $search ? '&search=' . urlencode($search) : '' ?>" 
                                               class="category-link <?= $category_id == $cat['id'] ? 'active' : '' ?>">
                                                <span><?= safe($cat['name']) ?></span>
                                                <span class="category-count"><?= $count ?></span>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        
                        <!-- Цена -->
                        <div class="filter-section">
                            <h3 class="filter-title">
                                <i class="fas fa-tags"></i> Цена
                            </h3>
                            <div class="price-inputs">
                                <input type="number" 
                                       name="min_price" 
                                       class="price-input" 
                                       placeholder="От ₽" 
                                       min="0"
                                       value="<?= $min_price ?>">
                                <input type="number" 
                                       name="max_price" 
                                       class="price-input" 
                                       placeholder="До ₽" 
                                       min="0"
                                       value="<?= $max_price ?>">
                            </div>
                        </div>
                        
                        <!-- Сортировка -->
                        <div class="filter-section">
                            <h3 class="filter-title">
                                <i class="fas fa-sort-amount-down"></i> Сортировка
                            </h3>
                            <select name="sort" class="sort-select">
                                <option value="newest" <?= $sort == 'newest' ? 'selected' : '' ?>>Сначала новые</option>
                                <option value="price_asc" <?= $sort == 'price_asc' ? 'selected' : '' ?>>Цена по возрастанию</option>
                                <option value="price_desc" <?= $sort == 'price_desc' ? 'selected' : '' ?>>Цена по убыванию</option>
                                <option value="name" <?= $sort == 'name' ? 'selected' : '' ?>>По названию (А-Я)</option>
                                <option value="popular" <?= $sort == 'popular' ? 'selected' : '' ?>>Популярные</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="filter-btn">
                            <i class="fas fa-filter"></i> Применить фильтры
                        </button>
                        
                        <?php if ($category_id > 0 || $search || $min_price > 0 || $max_price > 0): ?>
                            <button type="button" onclick="window.location.href='catalog.php'" class="reset-btn">
                                <i class="fas fa-redo"></i> Сбросить все фильтры
                            </button>
                        <?php endif; ?>
                    </form>
                </div>
            </aside>
            
            <!-- Товары -->
            <section class="products-column">
                <div class="products-header animate-on-scroll">
                    <div>
                        <h2 class="products-title">
                            <?php if ($category_id > 0 && isset($categories[$category_id-1])): ?>
                                <?= safe($categories[$category_id-1]['name']) ?>
                            <?php elseif ($search): ?>
                                Результаты поиска: "<?= safe($search) ?>"
                            <?php else: ?>
                                Коллекция мебели
                            <?php endif; ?>
                        </h2>
                        <p class="products-count">
                            <i class="fas fa-box"></i> Найдено товаров: <strong><?= $total_products ?></strong>
                            <?php if ($total_pages > 1): ?>
                                • Страница <?= $page ?> из <?= $total_pages ?>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                
                <?php if (empty($products)): ?>
                    <div class="empty-catalog animate-on-scroll">
                        <i class="fas fa-search"></i>
                        <h3>Товары не найдены</h3>
                        <p>
                            <?php if ($search || $category_id > 0 || $min_price > 0 || $max_price > 0): ?>
                                Попробуйте изменить параметры поиска или сбросить фильтры. 
                                Возможно, вы найдете что-то похожее в других категориях.
                            <?php else: ?>
                                В каталоге пока нет товаров. Загляните сюда позже!
                            <?php endif; ?>
                        </p>
                        <a href="catalog.php" class="hero-cta">
                            <i class="fas fa-redo"></i>
                            <span>Сбросить фильтры</span>
                        </a>
                    </div>
                <?php else: ?>
                    <div class="products-grid">
                        <?php $delay = 0; foreach($products as $product): ?>
                            <div class="product-card animate-on-scroll" style="transition-delay: <?= $delay ?>ms;">
                                <!-- Бейдж -->
                                <?php if ($product['old_price'] && $product['old_price'] > $product['price']): ?>
                                    <span class="product-badge sale">-<?= round(100 - ($product['price'] / $product['old_price'] * 100)) ?>%</span>
                                <?php elseif ($product['is_featured']): ?>
                                    <span class="product-badge featured">Популярный</span>
                                <?php endif; ?>
                                
                                <!-- Изображение -->
                                <div class="product-image">
                                    <img src="admin/uploads/<?= safe($product['image_url']) ?>" 
                                         alt="<?= safe($product['name']) ?>">
                                </div>
                                
                                <!-- Информация -->
                                <div class="product-info">
                                    <div class="product-category"><?= safe($product['category_name'] ?? 'ПРЕМИУМ') ?></div>
                                    <h3 class="product-name"><?= safe($product['name']) ?></h3>
                                    
                                    <p class="product-description"><?= safe($product['description'] ?? 'Элегантный дизайн и безупречное качество.') ?></p>
                                    
                                    <div class="product-specs">
                                        <?php if ($product['material']): ?>
                                            <div class="product-spec">
                                                <i class="fas fa-cube"></i>
                                                <span><?= safe($product['material']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <?php if ($product['color']): ?>
                                            <div class="product-spec">
                                                <i class="fas fa-palette"></i>
                                                <span><?= safe($product['color']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="product-price">
                                        <div class="current-price"><?= number_format($product['price'], 0, ',', ' ') ?></div>
                                        <?php if ($product['old_price'] && $product['old_price'] > $product['price']): ?>
                                            <div class="old-price"><?= number_format($product['old_price'], 0, ',', ' ') ?> ₽</div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="product-stock <?= $product['stock'] > 3 ? 'stock-in' : ($product['stock'] > 0 ? 'stock-low' : 'stock-out') ?>">
                                        <?php if ($product['stock'] > 0): ?>
                                            <?php if ($product['stock'] <= 3): ?>
                                                <i class="fas fa-exclamation-triangle"></i>
                                                <span>Осталось мало: <?= $product['stock'] ?> шт.</span>
                                            <?php else: ?>
                                                <i class="fas fa-check-circle"></i>
                                                <span>В наличии: <?= $product['stock'] ?> шт.</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <i class="fas fa-times-circle"></i>
                                            <span>Нет в наличии</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <a href="product.php?id=<?= $product['id'] ?>" class="product-btn">
                                        <i class="fas fa-eye"></i>
                                        <span>Подробнее</span>
                                    </a>
                                </div>
                            </div>
                            <?php $delay += 50; ?>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Пагинация -->
                    <?php if ($total_pages > 1): ?>
                        <div class="pagination animate-on-scroll">
                            <?php if ($page > 1): ?>
                                <a href="catalog.php?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>">
                                    <i class="fas fa-angle-double-left"></i>
                                </a>
                                <a href="catalog.php?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                                    <i class="fas fa-angle-left"></i>
                                </a>
                            <?php else: ?>
                                <span class="disabled"><i class="fas fa-angle-double-left"></i></span>
                                <span class="disabled"><i class="fas fa-angle-left"></i></span>
                            <?php endif; ?>
                            
                            <?php
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $page + 2);
                            
                            for ($i = $start_page; $i <= $end_page; $i++):
                            ?>
                                <a href="catalog.php?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" 
                                   class="<?= $i == $page ? 'active' : '' ?>">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <a href="catalog.php?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                                    <i class="fas fa-angle-right"></i>
                                </a>
                                <a href="catalog.php?<?= http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>">
                                    <i class="fas fa-angle-double-right"></i>
                                </a>
                            <?php else: ?>
                                <span class="disabled"><i class="fas fa-angle-right"></i></span>
                                <span class="disabled"><i class="fas fa-angle-double-right"></i></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        </div>

        <!-- Параллакс секция -->
        <section class="parallax-section animate-on-scroll">
            <div class="parallax-bg"></div>
            <div class="container" style="position: relative; z-index: 2; text-align: center;">
                <h2 style="font-size: 56px; margin-bottom: 40px; background: linear-gradient(135deg, var(--primary), var(--accent)); -webkit-background-clip: text; background-clip: text; color: transparent;">
                    НАЙДИТЕ СВОЙ СТИЛЬ
                </h2>
                <p style="font-size: 22px; max-width: 800px; margin: 0 auto 60px; color: var(--text);">
                    Индивидуальный подбор мебели, консультация дизайнера и 3D-визуализация вашего интерьера
                </p>
                <a href="#contact" class="hero-cta" style="background: transparent; border: 3px solid var(--primary); color: var(--primary);">
                    <i class="fas fa-palette"></i>
                    <span>Бесплатная консультация</span>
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
                number: { value: 80, density: { enable: true, value_area: 800 } },
                color: { value: ["#3B82F6", "#8B5CF6", "#10B981"] },
                shape: { type: "circle" },
                opacity: { value: 0.3, random: true },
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

        // Автоматическая отправка формы при изменении сортировки
        document.querySelector('select[name="sort"]')?.addEventListener('change', function() {
            document.getElementById('filter-form').submit();
        });

        // Валидация цены
        document.querySelectorAll('.price-input').forEach(input => {
            input.addEventListener('change', function() {
                const minInput = document.querySelector('input[name="min_price"]');
                const maxInput = document.querySelector('input[name="max_price"]');
                
                if (minInput?.value && maxInput?.value && parseFloat(minInput.value) > parseFloat(maxInput.value)) {
                    alert('Минимальная цена не может быть больше максимальной!');
                    minInput.value = '';
                    maxInput.value = '';
                }
            });
        });

        // Быстрый поиск при нажатии Enter
        document.querySelector('input[name="search"]')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                document.getElementById('filter-form').submit();
            }
        });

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

        // Все остальные эффекты остались без изменений
    </script>
</body>
</html>