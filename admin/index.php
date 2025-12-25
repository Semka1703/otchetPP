<?php
// Подключаем конфиг
require_once '../config.php';

// Проверка авторизации
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

// Получаем товары с поиском
$search = isset($_GET['search']) ? safe($_GET['search']) : '';
$sql = "SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE 1=1";

if ($search) {
    $sql .= " AND (p.name LIKE '%$search%' OR p.description LIKE '%$search%')";
}

$sql .= " ORDER BY p.created_at DESC";
$result = $conn->query($sql);

// Получаем статистику
$stats_sql = "SELECT 
    COUNT(*) as total_products,
    SUM(CASE WHEN stock > 0 THEN 1 ELSE 0 END) as in_stock,
    SUM(CASE WHEN is_featured = 1 THEN 1 ELSE 0 END) as featured,
    AVG(price) as avg_price
    FROM products";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();

// Создаем токен для предотвращения CSRF
$_SESSION['admin_token'] = bin2hex(random_bytes(32));
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель | Kraft Мебель</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@300;400;500;600;700;800&family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* 🎨 СОВРЕМЕННАЯ ЦВЕТОВАЯ ПАЛИТРА АДМИНКИ */
        :root {
            --admin-bg: #0F172A;
            --admin-card: #1E293B;
            --admin-text: #E2E8F0;
            --admin-text-light: #94A3B8;
            --admin-border: #334155;
            --admin-hover: #2D3748;
            
            /* Акцентные цвета админки */
            --admin-primary: #3B82F6;
            --admin-primary-dark: #2563EB;
            --admin-success: #10B981;
            --admin-danger: #EF4444;
            --admin-warning: #F59E0B;
            --admin-purple: #8B5CF6;
            
            /* Градиенты */
            --admin-gradient: linear-gradient(135deg, var(--admin-primary), var(--admin-purple));
            --admin-gradient-success: linear-gradient(135deg, var(--admin-success), #34D399);
            --admin-gradient-danger: linear-gradient(135deg, var(--admin-danger), #F87171);
            --admin-gradient-warning: linear-gradient(135deg, var(--admin-warning), #FBBF24);
            
            /* Эффекты */
            --admin-glow: 0 0 30px rgba(59, 130, 246, 0.3);
            --admin-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            --admin-shadow-lg: 0 10px 40px rgba(0, 0, 0, 0.4);
        }

        /* 🎯 БАЗОВЫЕ СТИЛИ */
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
            font-family: 'Manrope', sans-serif;
        }
        
        body { 
            background: var(--admin-bg); 
            color: var(--admin-text); 
            line-height: 1.6;
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        .container { 
            max-width: 1600px; 
            margin: 0 auto; 
            padding: 0 30px; 
        }
        
        /* 🌟 ПРЕЛОАДЕР */
        #preloader {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: var(--admin-bg);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            transition: opacity 0.5s ease-out;
        }
        
        .preloader-logo {
            width: 80px;
            height: 80px;
            background: var(--admin-gradient);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 30px;
            animation: logoSpin 1.5s ease-in-out infinite, logoPulse 2s infinite alternate;
        }
        
        @keyframes logoSpin {
            0% { transform: rotate(0deg); }
            50% { transform: rotate(180deg); }
            100% { transform: rotate(360deg); }
        }
        
        @keyframes logoPulse {
            0% { 
                transform: scale(1) rotate(0deg);
                box-shadow: 0 0 20px rgba(59, 130, 246, 0.3);
            }
            100% { 
                transform: scale(1.1) rotate(360deg);
                box-shadow: 0 0 40px rgba(59, 130, 246, 0.6);
            }
        }
        
        .loading-text {
            font-size: 18px;
            color: var(--admin-text-light);
            font-weight: 500;
            margin-top: 20px;
            letter-spacing: 2px;
        }
        
        .loading-dots {
            display: inline-flex;
            gap: 5px;
        }
        
        .loading-dots span {
            width: 8px;
            height: 8px;
            background: var(--admin-primary);
            border-radius: 50%;
            animation: loadingDots 1.5s infinite ease-in-out;
        }
        
        .loading-dots span:nth-child(1) { animation-delay: 0s; }
        .loading-dots span:nth-child(2) { animation-delay: 0.2s; }
        .loading-dots span:nth-child(3) { animation-delay: 0.4s; }
        
        @keyframes loadingDots {
            0%, 80%, 100% { transform: scale(0); opacity: 0; }
            40% { transform: scale(1); opacity: 1; }
        }
        
        /* 🚀 ХЕДЕР АДМИНКИ */
        .admin-header {
            background: rgba(30, 41, 59, 0.9);
            backdrop-filter: blur(15px);
            padding: 25px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: var(--admin-shadow);
            border-bottom: 1px solid var(--admin-border);
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .logo-icon {
            width: 60px;
            height: 60px;
            background: var(--admin-gradient);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            color: white;
            animation: adminLogoPulse 3s infinite alternate;
        }
        
        @keyframes adminLogoPulse {
            0% { 
                transform: scale(1) rotate(0deg);
                box-shadow: 0 0 30px rgba(59, 130, 246, 0.3);
            }
            50% { 
                transform: scale(1.05) rotate(5deg);
                box-shadow: 0 0 40px rgba(139, 92, 246, 0.4);
            }
            100% { 
                transform: scale(1) rotate(0deg);
                box-shadow: 0 0 30px rgba(59, 130, 246, 0.3);
            }
        }
        
        .logo-text {
            font-family: 'Montserrat', sans-serif;
            font-size: 32px;
            font-weight: 800;
            background: var(--admin-gradient);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            letter-spacing: -1px;
        }
        
        .admin-nav {
            display: flex;
            gap: 20px;
            align-items: center;
        }
        
        /* Кнопки админки */
        .btn {
            padding: 14px 28px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            font-size: 16px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: 2px solid transparent;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }
        
        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transition: 0.6s;
        }
        
        .btn:hover::before {
            left: 100%;
        }
        
        .btn-primary {
            background: var(--admin-gradient);
            color: white;
        }
        
        .btn-success {
            background: var(--admin-gradient-success);
            color: white;
        }
        
        .btn-danger {
            background: var(--admin-gradient-danger);
            color: white;
        }
        
        .btn-warning {
            background: var(--admin-gradient-warning);
            color: white;
        }
        
        .btn-outline {
            background: transparent;
            border-color: var(--admin-primary);
            color: var(--admin-primary);
        }
        
        .btn:hover {
            transform: translateY(-3px);
            box-shadow: var(--admin-glow);
        }
        
        .btn-sm {
            padding: 10px 20px;
            font-size: 14px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 20px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            border: 1px solid var(--admin-border);
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            background: var(--admin-gradient);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            color: white;
        }
        
        /* 📊 СТАТИСТИКА */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin: 40px 0;
        }
        
        .stat-card {
            background: var(--admin-card);
            padding: 35px 30px;
            border-radius: 24px;
            border: 1px solid var(--admin-border);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--admin-gradient);
        }
        
        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--admin-shadow-lg);
        }
        
        .stat-icon {
            width: 70px;
            height: 70px;
            background: rgba(59, 130, 246, 0.1);
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 25px;
            font-size: 32px;
            color: var(--admin-primary);
        }
        
        .stat-value {
            font-size: 42px;
            font-weight: 800;
            font-family: 'Montserrat', sans-serif;
            margin-bottom: 10px;
            background: var(--admin-gradient);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .stat-label {
            font-size: 16px;
            color: var(--admin-text-light);
            font-weight: 500;
        }
        
        /* 🎪 КАРТОЧКА УПРАВЛЕНИЯ */
        .admin-card {
            background: var(--admin-card);
            border-radius: 28px;
            padding: 40px;
            margin-bottom: 40px;
            border: 1px solid var(--admin-border);
            box-shadow: var(--admin-shadow);
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .card-title {
            font-size: 32px;
            font-weight: 700;
            font-family: 'Montserrat', sans-serif;
            background: linear-gradient(135deg, var(--admin-text), var(--admin-primary));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        /* ПОИСК */
        .search-box {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .search-input {
            padding: 16px 25px;
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--admin-border);
            border-radius: 12px;
            width: 350px;
            font-size: 16px;
            color: var(--admin-text);
            transition: all 0.3s;
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--admin-primary);
            background: rgba(59, 130, 246, 0.05);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        /* 📋 ТАБЛИЦА С АНИМАЦИЯМИ */
        .table-container {
            overflow-x: auto;
            border-radius: 20px;
            border: 1px solid var(--admin-border);
            background: rgba(255, 255, 255, 0.02);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }
        
        thead {
            background: rgba(30, 41, 59, 0.8);
            backdrop-filter: blur(10px);
        }
        
        th {
            padding: 25px 30px;
            text-align: left;
            font-weight: 600;
            color: var(--admin-text-light);
            border-bottom: 2px solid var(--admin-border);
            font-size: 15px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-family: 'Montserrat', sans-serif;
        }
        
        tbody tr {
            transition: all 0.3s ease;
            border-bottom: 1px solid var(--admin-border);
        }
        
        tbody tr:hover {
            background: rgba(59, 130, 246, 0.05);
        }
        
        td {
            padding: 25px 30px;
            vertical-align: middle;
        }
        
        /* Двойной клик для редактирования */
        .editable-row {
            cursor: pointer;
            transition: transform 0.2s ease;
        }
        
        .editable-row:active {
            transform: scale(0.99);
        }
        
        .product-image-cell {
            width: 100px;
        }
        
        .product-image {
            width: 80px;
            height: 80px;
            border-radius: 16px;
            overflow: hidden;
            background: rgba(255, 255, 255, 0.05);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .product-image:hover img {
            transform: scale(1.1);
        }
        
        .product-info h4 {
            font-size: 18px;
            font-weight: 700;
            color: var(--admin-text);
            margin-bottom: 8px;
            font-family: 'Montserrat', sans-serif;
        }
        
        .product-info .category {
            font-size: 13px;
            color: var(--admin-primary);
            background: rgba(59, 130, 246, 0.1);
            padding: 6px 15px;
            border-radius: 20px;
            display: inline-block;
            font-weight: 600;
        }
        
        .price {
            font-size: 20px;
            font-weight: 700;
            color: var(--admin-text);
        }
        
        /* Статусы наличия */
        .status-badge {
            padding: 8px 20px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            display: inline-block;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-in {
            background: rgba(16, 185, 129, 0.2);
            color: #10B981;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        
        .status-out {
            background: rgba(239, 68, 68, 0.2);
            color: #EF4444;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        
        .status-low {
            background: rgba(245, 158, 11, 0.2);
            color: #F59E0B;
            border: 1px solid rgba(245, 158, 11, 0.3);
        }
        
        .status-featured {
            background: rgba(139, 92, 246, 0.2);
            color: #8B5CF6;
            border: 1px solid rgba(139, 92, 246, 0.3);
        }
        
        /* Кнопки действий */
        .actions {
            display: flex;
            gap: 10px;
        }
        
        .action-btn {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }
        
        .action-edit {
            background: rgba(59, 130, 246, 0.1);
            color: var(--admin-primary);
            border-color: rgba(59, 130, 246, 0.3);
        }
        
        .action-delete {
            background: rgba(239, 68, 68, 0.1);
            color: var(--admin-danger);
            border-color: rgba(239, 68, 68, 0.3);
        }
        
        .action-view {
            background: rgba(148, 163, 184, 0.1);
            color: var(--admin-text-light);
            border-color: rgba(148, 163, 184, 0.3);
        }
        
        .action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        
        /* 📢 УВЕДОМЛЕНИЯ */
        #notification-container {
            position: fixed;
            top: 30px;
            right: 30px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 15px;
            max-width: 400px;
        }
        
        .notification {
            background: var(--admin-card);
            border-left: 4px solid var(--admin-primary);
            padding: 25px;
            border-radius: 16px;
            box-shadow: var(--admin-shadow-lg);
            animation: slideInRight 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
            transform: translateX(120%);
            opacity: 0;
            display: flex;
            align-items: center;
            gap: 20px;
            border: 1px solid var(--admin-border);
        }
        
        .notification.success {
            border-left-color: var(--admin-success);
        }
        
        .notification.error {
            border-left-color: var(--admin-danger);
        }
        
        .notification.warning {
            border-left-color: var(--admin-warning);
        }
        
        .notification-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }
        
        .notification.success .notification-icon {
            background: rgba(16, 185, 129, 0.2);
            color: var(--admin-success);
        }
        
        .notification.error .notification-icon {
            background: rgba(239, 68, 68, 0.2);
            color: var(--admin-danger);
        }
        
        .notification.warning .notification-icon {
            background: rgba(245, 158, 11, 0.2);
            color: var(--admin-warning);
        }
        
        .notification.default .notification-icon {
            background: rgba(59, 130, 246, 0.2);
            color: var(--admin-primary);
        }
        
        .notification-content h4 {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--admin-text);
        }
        
        .notification-content p {
            font-size: 14px;
            color: var(--admin-text-light);
            line-height: 1.5;
        }
        
        .notification-close {
            margin-left: auto;
            cursor: pointer;
            color: var(--admin-text-light);
            opacity: 0.7;
            transition: opacity 0.3s;
        }
        
        .notification-close:hover {
            opacity: 1;
        }
        
        @keyframes slideInRight {
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes slideOutRight {
            to {
                transform: translateX(120%);
                opacity: 0;
            }
        }
        
        /* 🎨 ПУСТОЕ СОСТОЯНИЕ */
        .empty-state {
            text-align: center;
            padding: 80px 40px;
        }
        
        .empty-state-icon {
            font-size: 80px;
            color: var(--admin-text-light);
            opacity: 0.3;
            margin-bottom: 30px;
        }
        
        .empty-state h3 {
            font-size: 28px;
            color: var(--admin-text);
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .empty-state p {
            font-size: 18px;
            color: var(--admin-text-light);
            max-width: 500px;
            margin: 0 auto 40px;
            line-height: 1.6;
        }
        
        /* 📱 АДАПТИВНОСТЬ */
        @media (max-width: 1200px) {
            .container {
                padding: 0 20px;
            }
            
            .search-input {
                width: 300px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .admin-nav {
                width: 100%;
                justify-content: space-between;
            }
            
            .search-input {
                width: 100%;
            }
            
            .search-box {
                flex-direction: column;
                width: 100%;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .card-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            th, td {
                padding: 15px;
            }
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 0 15px;
            }
            
            .admin-card {
                padding: 25px;
            }
            
            .actions {
                flex-direction: column;
            }
            
            .action-btn {
                width: 100%;
            }
        }
        
        /* ✨ ДОПОЛНИТЕЛЬНЫЕ ЭФФЕКТЫ */
        .glass-effect {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .hover-lift {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .hover-lift:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
        }
        
        /* 🎭 ФУТЕР АДМИНКИ */
        .admin-footer {
            text-align: center;
            padding: 40px 20px;
            margin-top: 60px;
            border-top: 1px solid var(--admin-border);
            color: var(--admin-text-light);
            font-size: 14px;
        }
        
        .admin-footer a {
            color: var(--admin-primary);
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .admin-footer a:hover {
            color: var(--admin-text);
        }
    </style>
</head>
<body>
    <!-- Прелоадер -->
    <div id="preloader">
        <div class="preloader-logo">
            <i class="fas fa-cog"></i>
        </div>
        <div class="loading-text">
            Загрузка панели управления
            <div class="loading-dots">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </div>

    <!-- Контейнер для уведомлений -->
    <div id="notification-container"></div>

    <!-- Шапка админки -->
    <header class="admin-header glass-effect">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <div class="logo-icon">
                        <i class="fas fa-cog"></i>
                    </div>
                    <div>
                        <div class="logo-text">Админ-панель</div>
                        <div style="font-size: 14px; color: var(--admin-text-light); margin-top: 5px;">
                            Kraft Мебель | Премиум управление
                        </div>
                    </div>
                </div>
                
                <nav class="admin-nav">
                    <div class="user-info">
                        <div class="user-avatar">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <div>
                            <div style="font-weight: 600; color: var(--admin-text);">
                                <?= safe($_SESSION['admin_username'] ?? 'Администратор') ?>
                            </div>
                            <div style="font-size: 12px; color: var(--admin-text-light);">
                                <?= date('d.m.Y H:i') ?>
                            </div>
                        </div>
                    </div>
                    
                    <a href="../index.php" target="_blank" class="btn btn-outline">
                        <i class="fas fa-external-link-alt"></i>
                        <span>На сайт</span>
                    </a>
                    <a href="logout.php" class="btn btn-danger">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Выйти</span>
                    </a>
                </nav>
            </div>
        </div>
    </header>

    <!-- Основной контент -->
    <main class="admin-content">
        <div class="container">
            <!-- Быстрая статистика -->
            <div class="stats-grid">
                <div class="stat-card hover-lift">
                    <div class="stat-icon">
                        <i class="fas fa-boxes"></i>
                    </div>
                    <div class="stat-value"><?= $stats['total_products'] ?? 0 ?></div>
                    <div class="stat-label">Всего товаров</div>
                </div>
                
                <div class="stat-card hover-lift">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-value"><?= $stats['in_stock'] ?? 0 ?></div>
                    <div class="stat-label">В наличии</div>
                </div>
                
                <div class="stat-card hover-lift">
                    <div class="stat-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-value"><?= $stats['featured'] ?? 0 ?></div>
                    <div class="stat-label">Популярные товары</div>
                </div>
                
                <div class="stat-card hover-lift">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-value"><?= number_format($stats['avg_price'] ?? 0, 0, ',', ' ') ?> ₽</div>
                    <div class="stat-label">Средняя цена</div>
                </div>
            </div>

            <!-- Быстрые действия -->
            <div class="admin-card glass-effect">
                <div class="card-header">
                    <h2 class="card-title">Быстрые действия</h2>
                </div>
                <div style="display: flex; gap: 20px; flex-wrap: wrap;">
                    <a href="edit.php" class="btn btn-success">
                        <i class="fas fa-plus-circle"></i>
                        <span>Добавить товар</span>
                    </a>
                    <a href="categories.php" class="btn btn-primary">
                        <i class="fas fa-tags"></i>
                        <span>Управление категориями</span>
                    </a>
                    <a href="orders.php" class="btn btn-warning">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Заказы</span>
                    </a>
                    <button onclick="showNotification('Информация', 'Система работает стабильно', 'success')" 
                            class="btn btn-outline">
                        <i class="fas fa-bell"></i>
                        <span>Тест уведомлений</span>
                    </button>
                </div>
            </div>

            <!-- Панель управления товарами -->
            <div class="admin-card glass-effect">
                <div class="card-header">
                    <h2 class="card-title">Управление товарами</h2>
                    <form method="GET" class="search-box">
                        <input type="text" 
                               name="search" 
                               class="search-input" 
                               placeholder="Поиск по названию или описанию..."
                               value="<?= $search ?>"
                               autocomplete="off">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Найти
                        </button>
                        <?php if($search): ?>
                            <a href="index.php" class="btn btn-outline">
                                <i class="fas fa-times"></i> Сбросить
                            </a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="table-container">
                    <?php if ($result->num_rows > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th width="50">ID</th>
                                    <th width="100">Фото</th>
                                    <th>Товар</th>
                                    <th width="120">Категория</th>
                                    <th width="120">Цена</th>
                                    <th width="140">Статус</th>
                                    <th width="180">Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $rowIndex = 0;
                                while($product = $result->fetch_assoc()): 
                                    $rowIndex++;
                                    // Определяем статус наличия
                                    $status_class = 'status-out';
                                    $status_text = 'Нет в наличии';
                                    
                                    if ($product['stock'] > 0) {
                                        if ($product['stock'] <= 3) {
                                            $status_class = 'status-low';
                                            $status_text = 'Мало (' . $product['stock'] . ')';
                                        } else {
                                            $status_class = 'status-in';
                                            $status_text = 'В наличии (' . $product['stock'] . ')';
                                        }
                                    }
                                    
                                    if ($product['is_featured'] == 1) {
                                        $status_class = 'status-featured';
                                        $status_text = 'Популярный';
                                    }
                                ?>
                                    <tr class="editable-row" 
                                        data-id="<?= $product['id'] ?>" 
                                        ondblclick="window.location.href='edit.php?id=<?= $product['id'] ?>'"
                                        style="animation-delay: <?= $rowIndex * 50 ?>ms;">
                                        <td style="font-weight: 700; color: var(--admin-primary);">
                                            #<?= $product['id'] ?>
                                        </td>
                                        <td class="product-image-cell">
                                            <div class="product-image">
                                                <?php if($product['image_url']): ?>
                                                    <img src="uploads/<?= safe($product['image_url']) ?>" 
                                                         alt="<?= safe($product['name']) ?>">
                                                <?php else: ?>
                                                    <i class="fas fa-image" style="font-size: 30px; color: var(--admin-text-light);"></i>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="product-info">
                                                <h4><?= safe($product['name']) ?></h4>
                                                <span class="category"><?= safe($product['category_name'] ?? 'Без категории') ?></span>
                                                <p style="font-size: 14px; color: var(--admin-text-light); margin-top: 8px; max-width: 500px;">
                                                    <?= substr(safe($product['description']), 0, 100) ?>...
                                                </p>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="category"><?= safe($product['category_name'] ?? '-') ?></span>
                                        </td>
                                        <td>
                                            <div class="price"><?= number_format($product['price'], 0, ',', ' ') ?> ₽</div>
                                        </td>
                                        <td>
                                            <span class="status-badge <?= $status_class ?>"><?= $status_text ?></span>
                                        </td>
                                        <td>
                                            <div class="actions">
                                                <a href="edit.php?id=<?= $product['id'] ?>" 
                                                   class="action-btn action-edit"
                                                   title="Редактировать">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="delete.php?id=<?= $product['id'] ?>" 
                                                   class="action-btn action-delete"
                                                   title="Удалить"
                                                   onclick="return confirmDelete('<?= safe(addslashes($product['name'])) ?>', <?= $product['id'] ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                                <a href="../product.php?id=<?= $product['id'] ?>" 
                                                   target="_blank"
                                                   class="action-btn action-view"
                                                   title="Просмотр на сайте">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <i class="fas fa-box-open"></i>
                            </div>
                            <h3>Товары не найдены</h3>
                            <p>
                                <?= $search ? 'Попробуйте изменить поисковый запрос' : 'В каталоге пока нет товаров. Добавьте первый товар!' ?>
                            </p>
                            <a href="edit.php" class="btn btn-success" style="margin-top: 20px;">
                                <i class="fas fa-plus"></i> Добавить первый товар
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Футер админки -->
    <footer class="admin-footer">
        <div class="container">
            <p>© <?= date('Y') ?> Админ-панель Kraft Мебель | Версия 2.0</p>
            <p style="margin-top: 10px; font-size: 13px; opacity: 0.7;">
                Вы вошли как: <strong><?= safe($_SESSION['admin_username'] ?? 'Администратор') ?></strong> | 
                <span id="current-time"></span>
            </p>
        </div>
    </footer>

    <script>
        // Удаление прелоадера
        window.addEventListener('load', function() {
            const preloader = document.getElementById('preloader');
            setTimeout(() => {
                preloader.style.opacity = '0';
                setTimeout(() => {
                    preloader.style.display = 'none';
                    // Показываем приветственное уведомление
                    setTimeout(() => {
                        showNotification('Добро пожаловать!', 'Панель управления успешно загружена', 'success');
                    }, 300);
                }, 500);
            }, 1000);
        });

        // Функция для уведомлений
        let notificationCounter = 0;
        
        function showNotification(title, message, type = 'default') {
            const container = document.getElementById('notification-container');
            const id = 'notification-' + Date.now() + '-' + (notificationCounter++);
            
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.id = id;
            
            const icons = {
                'success': 'fas fa-check-circle',
                'error': 'fas fa-exclamation-circle',
                'warning': 'fas fa-exclamation-triangle',
                'default': 'fas fa-info-circle'
            };
            
            notification.innerHTML = `
                <div class="notification-icon">
                    <i class="${icons[type]}"></i>
                </div>
                <div class="notification-content">
                    <h4>${title}</h4>
                    <p>${message}</p>
                </div>
                <div class="notification-close" onclick="closeNotification('${id}')">
                    <i class="fas fa-times"></i>
                </div>
            `;
            
            container.appendChild(notification);
            
            // Автоматическое закрытие через 5 секунд
            setTimeout(() => {
                closeNotification(id);
            }, 5000);
            
            return id;
        }
        
        function closeNotification(id) {
            const notification = document.getElementById(id);
            if (notification) {
                notification.style.animation = 'slideOutRight 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards';
                setTimeout(() => {
                    notification.remove();
                }, 500);
            }
        }

        // Подтверждение удаления
        function confirmDelete(productName, productId) {
            const result = confirm(`Вы уверены, что хотите удалить товар "${productName}"?`);
            if (result) {
                showNotification('Удаление', `Товар "${productName}" удаляется...`, 'warning');
                return true;
            }
            return false;
        }

        // Анимация строк при загрузке
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('.editable-row');
            rows.forEach((row, index) => {
                row.style.animation = 'none';
                setTimeout(() => {
                    row.style.animation = `fadeInUp 0.5s ease forwards`;
                    row.style.animationDelay = `${index * 50}ms`;
                }, 100);
            });
        });

        // Обновление времени в реальном времени
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('ru-RU', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
            document.getElementById('current-time').textContent = timeString;
        }
        
        setInterval(updateTime, 1000);
        updateTime();

        // Эффекты при наведении на кнопки
        document.querySelectorAll('.btn').forEach(button => {
            button.addEventListener('mouseenter', function(e) {
                const rect = this.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                
                const ripple = document.createElement('span');
                ripple.style.position = 'absolute';
                ripple.style.background = 'rgba(255, 255, 255, 0.2)';
                ripple.style.borderRadius = '50%';
                ripple.style.transform = 'scale(0)';
                ripple.style.animation = 'ripple 0.6s linear';
                ripple.style.left = x + 'px';
                ripple.style.top = y + 'px';
                
                this.appendChild(ripple);
                
                setTimeout(() => {
                    ripple.remove();
                }, 600);
            });
        });

        // Добавляем стили для анимации рядов
        const style = document.createElement('style');
        style.textContent = `
            @keyframes fadeInUp {
                from {
                    opacity: 0;
                    transform: translateY(20px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            
            @keyframes ripple {
                to {
                    transform: scale(4);
                    opacity: 0;
                }
            }
            
            .editable-row {
                opacity: 0;
                animation: fadeInUp 0.5s ease forwards;
            }
        `;
        document.head.appendChild(style);

        // Быстрые клавиши
        document.addEventListener('keydown', function(e) {
            // Ctrl + N - новый товар
            if (e.ctrlKey && e.key === 'n') {
                e.preventDefault();
                window.location.href = 'edit.php';
            }
            
            // Ctrl + F - поиск
            if (e.ctrlKey && e.key === 'f') {
                e.preventDefault();
                document.querySelector('.search-input').focus();
            }
            
            // Ctrl + Q - выход
            if (e.ctrlKey && e.key === 'q') {
                e.preventDefault();
                window.location.href = 'logout.php';
            }
        });

        // Информация о горячих клавишах
        setTimeout(() => {
            showNotification('Горячие клавиши', 'Ctrl+N: Новый товар | Ctrl+F: Поиск | Ctrl+Q: Выход', 'default');
        }, 3000);
    </script>
</body>
</html>