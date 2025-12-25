<?php
// Подключаем конфиг
require_once '../config.php';

// Проверка авторизации
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

// Обработка добавления категории
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $name = safe(trim($_POST['name']));
    $description = safe(trim($_POST['description']));
    
    if (!empty($name)) {
        $sql = "INSERT INTO categories (name, description) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $name, $description);
        
        if ($stmt->execute()) {
            $success_message = "Категория успешно добавлена!";
        } else {
            $error_message = "Ошибка при добавлении категории: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error_message = "Название категории не может быть пустым";
    }
}

// Обработка удаления категории
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Проверяем, есть ли товары в этой категории
    $check_sql = "SELECT COUNT(*) as count FROM products WHERE category_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result()->fetch_assoc();
    $check_stmt->close();
    
    if ($check_result['count'] > 0) {
        $error_message = "Нельзя удалить категорию, в которой есть товары!";
    } else {
        $sql = "DELETE FROM categories WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $success_message = "Категория успешно удалена!";
        } else {
            $error_message = "Ошибка при удалении категории: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Обработка редактирования категории
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_category'])) {
    $id = intval($_POST['id']);
    $name = safe(trim($_POST['name']));
    $description = safe(trim($_POST['description']));
    
    if (!empty($name)) {
        $sql = "UPDATE categories SET name = ?, description = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssi", $name, $description, $id);
        
        if ($stmt->execute()) {
            $success_message = "Категория успешно обновлена!";
        } else {
            $error_message = "Ошибка при обновлении категории: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error_message = "Название категории не может быть пустым";
    }
}

// Получаем все категории с количеством товаров
$sql = "SELECT c.*, 
               COUNT(p.id) as product_count
        FROM categories c
        LEFT JOIN products p ON c.id = p.category_id
        GROUP BY c.id
        ORDER BY c.name";
$result = $conn->query($sql);

// Для модального окна редактирования
$edit_category = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $edit_sql = "SELECT * FROM categories WHERE id = ?";
    $edit_stmt = $conn->prepare($edit_sql);
    $edit_stmt->bind_param("i", $id);
    $edit_stmt->execute();
    $edit_result = $edit_stmt->get_result();
    $edit_category = $edit_result->fetch_assoc();
    $edit_stmt->close();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление категориями | Kraft Мебель</title>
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
            
            /* Акцентные цвета */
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
            max-width: 1400px; 
            margin: 0 auto; 
            padding: 0 30px; 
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
            animation: logoPulse 3s infinite alternate;
        }
        
        @keyframes logoPulse {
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
        
        /* Кнопки */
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
        
        /* 📊 ОСНОВНОЙ КОНТЕНТ */
        .admin-content {
            padding: 40px 0;
        }
        
        /* 📦 КАРТОЧКИ */
        .admin-card {
            background: var(--admin-card);
            border-radius: 28px;
            padding: 40px;
            margin-bottom: 40px;
            border: 1px solid var(--admin-border);
            box-shadow: var(--admin-shadow);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .admin-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--admin-shadow-lg);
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
        
        /* 📋 ФОРМЫ */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-label {
            display: block;
            font-size: 16px;
            font-weight: 600;
            color: var(--admin-text);
            margin-bottom: 10px;
            font-family: 'Montserrat', sans-serif;
        }
        
        .form-control {
            width: 100%;
            padding: 16px 25px;
            background: rgba(255, 255, 255, 0.05);
            border: 2px solid var(--admin-border);
            border-radius: 12px;
            font-size: 16px;
            color: var(--admin-text);
            transition: all 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--admin-primary);
            background: rgba(59, 130, 246, 0.05);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }
        
        /* 🏷️ СЕТКА КАТЕГОРИЙ */
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }
        
        .category-card {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--admin-border);
            border-radius: 20px;
            padding: 30px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            position: relative;
            overflow: hidden;
        }
        
        .category-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--admin-gradient);
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .category-card:hover {
            transform: translateY(-10px);
            border-color: var(--admin-primary);
            box-shadow: var(--admin-shadow-lg);
        }
        
        .category-card:hover::before {
            opacity: 1;
        }
        
        .category-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
        }
        
        .category-name {
            font-size: 24px;
            font-weight: 700;
            color: var(--admin-text);
            font-family: 'Montserrat', sans-serif;
        }
        
        .category-count {
            background: var(--admin-primary);
            color: white;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 700;
            min-width: 50px;
            text-align: center;
        }
        
        .category-description {
            color: var(--admin-text-light);
            margin-bottom: 25px;
            line-height: 1.6;
        }
        
        .category-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        /* 📊 ТАБЛИЦА ДЛЯ МОБИЛЬНЫХ */
        .categories-table {
            display: none;
            width: 100%;
            border-collapse: collapse;
            margin-top: 30px;
        }
        
        .categories-table th {
            background: rgba(255, 255, 255, 0.05);
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: var(--admin-text-light);
            border-bottom: 2px solid var(--admin-border);
        }
        
        .categories-table td {
            padding: 15px;
            border-bottom: 1px solid var(--admin-border);
            vertical-align: middle;
        }
        
        /* 🎭 МОДАЛЬНОЕ ОКНО */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(10px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        
        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }
        
        .modal {
            background: var(--admin-card);
            border-radius: 28px;
            padding: 40px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            transform: translateY(30px);
            opacity: 0;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            border: 1px solid var(--admin-border);
            box-shadow: var(--admin-shadow-lg);
        }
        
        .modal-overlay.active .modal {
            transform: translateY(0);
            opacity: 1;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .modal-title {
            font-size: 28px;
            font-weight: 700;
            color: var(--admin-text);
            font-family: 'Montserrat', sans-serif;
        }
        
        .modal-close {
            background: none;
            border: none;
            color: var(--admin-text-light);
            font-size: 24px;
            cursor: pointer;
            transition: color 0.3s;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal-close:hover {
            color: var(--admin-primary);
            background: rgba(255, 255, 255, 0.05);
        }
        
        /* 📱 УВЕДОМЛЕНИЯ */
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
        
        /* 🎨 ДОПОЛНИТЕЛЬНЫЕ ЭЛЕМЕНТЫ */
        .empty-state {
            text-align: center;
            padding: 80px 40px;
            grid-column: 1 / -1;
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
        
        .action-buttons {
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
        
        .action-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        
        /* 📱 АДАПТИВНОСТЬ */
        @media (max-width: 1200px) {
            .container {
                padding: 0 20px;
            }
            
            .categories-grid {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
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
            
            .card-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .categories-grid {
                display: none;
            }
            
            .categories-table {
                display: table;
            }
            
            .admin-card {
                padding: 25px;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 480px) {
            .container {
                padding: 0 15px;
            }
            
            .modal {
                padding: 25px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .action-btn {
                width: 100%;
            }
        }
        
        /* 🎯 ФУТЕР */
        .admin-footer {
            text-align: center;
            padding: 40px 20px;
            margin-top: 60px;
            border-top: 1px solid var(--admin-border);
            color: var(--admin-text-light);
            font-size: 14px;
        }
        
        /* 🔥 ЭФФЕКТ ПРИ НАВЕДЕНИИ НА КАРТОЧКИ */
        .category-card {
            animation: fadeInUp 0.5s ease forwards;
            opacity: 0;
        }
        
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
    </style>
</head>
<body>
    <!-- Контейнер для уведомлений -->
    <div id="notification-container">
        <?php if (isset($success_message)): ?>
            <div class="notification success">
                <div class="notification-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="notification-content">
                    <h4>Успешно!</h4>
                    <p><?= $success_message ?></p>
                </div>
                <div class="notification-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </div>
            </div>
        <?php elseif (isset($error_message)): ?>
            <div class="notification error">
                <div class="notification-icon">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
                <div class="notification-content">
                    <h4>Ошибка!</h4>
                    <p><?= $error_message ?></p>
                </div>
                <div class="notification-close" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Модальное окно редактирования -->
    <?php if ($edit_category): ?>
    <div id="editModal" class="modal-overlay active">
        <div class="modal">
            <div class="modal-header">
                <h3 class="modal-title">Редактировать категорию</h3>
                <button class="modal-close" onclick="closeModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="id" value="<?= $edit_category['id'] ?>">
                <div class="form-group">
                    <label class="form-label">Название категории</label>
                    <input type="text" 
                           name="name" 
                           class="form-control" 
                           value="<?= htmlspecialchars($edit_category['name']) ?>"
                           required
                           placeholder="Введите название категории">
                </div>
                <div class="form-group">
                    <label class="form-label">Описание</label>
                    <textarea name="description" 
                              class="form-control"
                              placeholder="Введите описание категории (необязательно)"><?= htmlspecialchars($edit_category['description']) ?></textarea>
                </div>
                <div style="display: flex; gap: 15px; margin-top: 30px;">
                    <button type="submit" name="edit_category" class="btn btn-primary">
                        <i class="fas fa-save"></i> Сохранить изменения
                    </button>
                    <a href="categories.php" class="btn btn-outline">
                        <i class="fas fa-times"></i> Отмена
                    </a>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Шапка админки -->
    <header class="admin-header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <div class="logo-icon">
                        <i class="fas fa-tags"></i>
                    </div>
                    <div>
                        <div class="logo-text">Управление категориями</div>
                        <div style="font-size: 14px; color: var(--admin-text-light); margin-top: 5px;">
                            Kraft Мебель | Система управления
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
                                <?= date('d.m.Y') ?>
                            </div>
                        </div>
                    </div>
                    
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i>
                        <span>Назад к товарам</span>
                    </a>
                    <a href="../index.php" target="_blank" class="btn btn-outline">
                        <i class="fas fa-external-link-alt"></i>
                        <span>На сайт</span>
                    </a>
                </nav>
            </div>
        </div>
    </header>

    <!-- Основной контент -->
    <main class="admin-content">
        <div class="container">
            <!-- Форма добавления категории -->
            <div class="admin-card">
                <div class="card-header">
                    <h2 class="card-title">Добавить новую категорию</h2>
                </div>
                <form method="POST" action="">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Название категории *</label>
                            <input type="text" 
                                   name="name" 
                                   class="form-control" 
                                   required
                                   placeholder="Например: Диваны, Кровати, Столы..."
                                   autocomplete="off">
                            <small style="color: var(--admin-text-light); font-size: 14px; margin-top: 5px; display: block;">
                                Обязательное поле
                            </small>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Описание категории</label>
                            <textarea name="description" 
                                      class="form-control"
                                      placeholder="Краткое описание категории (необязательно)"
                                      rows="3"></textarea>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 15px; margin-top: 30px; flex-wrap: wrap;">
                        <button type="submit" name="add_category" class="btn btn-success">
                            <i class="fas fa-plus-circle"></i>
                            <span>Добавить категорию</span>
                        </button>
                        <button type="reset" class="btn btn-outline">
                            <i class="fas fa-redo"></i>
                            <span>Очистить форму</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Список категорий -->
            <div class="admin-card">
                <div class="card-header">
                    <h2 class="card-title">Список категорий</h2>
                    <div style="color: var(--admin-text-light); font-size: 16px;">
                        Всего категорий: <strong><?= $result->num_rows ?></strong>
                    </div>
                </div>

                <?php if ($result->num_rows > 0): ?>
                    <!-- Для десктопа: сетка карточек -->
                    <div class="categories-grid">
                        <?php 
                        $cardIndex = 0;
                        while($category = $result->fetch_assoc()): 
                            $cardIndex++;
                        ?>
                            <div class="category-card" style="animation-delay: <?= $cardIndex * 100 ?>ms;">
                                <div class="category-header">
                                    <h3 class="category-name"><?= htmlspecialchars($category['name']) ?></h3>
                                    <span class="category-count"><?= $category['product_count'] ?> шт.</span>
                                </div>
                                
                                <?php if (!empty($category['description'])): ?>
                                    <p class="category-description">
                                        <?= htmlspecialchars($category['description']) ?>
                                    </p>
                                <?php else: ?>
                                    <p class="category-description" style="color: var(--admin-text-light); font-style: italic;">
                                        Описание отсутствует
                                    </p>
                                <?php endif; ?>
                                
                                <div class="category-actions">
                                    <div style="font-size: 13px; color: var(--admin-text-light);">
                                        ID: #<?= $category['id'] ?>
                                    </div>
                                    <div class="action-buttons" style="margin-left: auto;">
                                        <a href="?edit=<?= $category['id'] ?>" 
                                           class="action-btn action-edit"
                                           title="Редактировать">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?delete=<?= $category['id'] ?>" 
                                           class="action-btn action-delete"
                                           title="Удалить"
                                           onclick="return confirmDelete('<?= htmlspecialchars(addslashes($category['name'])) ?>', <?= $category['product_count'] ?>)">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>

                    <!-- Для мобильных: таблица -->
                    <table class="categories-table">
                        <thead>
                            <tr>
                                <th>Название</th>
                                <th width="100">Товары</th>
                                <th width="100">Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            // Сбрасываем указатель результата
                            $result->data_seek(0);
                            while($category = $result->fetch_assoc()): 
                            ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($category['name']) ?></strong>
                                        <?php if (!empty($category['description'])): ?>
                                            <br>
                                            <small style="color: var(--admin-text-light);">
                                                <?= substr(htmlspecialchars($category['description']), 0, 50) ?>...
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: center;">
                                        <span class="category-count" style="display: inline-block;">
                                            <?= $category['product_count'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="?edit=<?= $category['id'] ?>" 
                                               class="action-btn action-edit"
                                               title="Редактировать">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="?delete=<?= $category['id'] ?>" 
                                               class="action-btn action-delete"
                                               title="Удалить"
                                               onclick="return confirmDelete('<?= htmlspecialchars(addslashes($category['name'])) ?>', <?= $category['product_count'] ?>)">
                                                <i class="fas fa-trash"></i>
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
                            <i class="fas fa-tags"></i>
                        </div>
                        <h3>Категории не найдены</h3>
                        <p>Добавьте первую категорию, чтобы начать работу с каталогом товаров.</p>
                        <a href="#add-category" class="btn btn-success" style="margin-top: 20px;">
                            <i class="fas fa-plus"></i> Добавить категорию
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Футер админки -->
    <footer class="admin-footer">
        <div class="container">
            <p>© <?= date('Y') ?> Управление категориями | Kraft Мебель</p>
            <p style="margin-top: 10px; font-size: 13px; opacity: 0.7;">
                Всего категорий: <strong><?= $result->num_rows ?></strong> | 
                <span id="current-time"></span>
            </p>
        </div>
    </footer>

    <script>
        // Закрытие модального окна
        function closeModal() {
            const modal = document.getElementById('editModal');
            if (modal) {
                modal.classList.remove('active');
                setTimeout(() => {
                    window.location.href = 'categories.php';
                }, 300);
            }
        }

        // Подтверждение удаления
        function confirmDelete(categoryName, productCount) {
            if (productCount > 0) {
                alert(`Нельзя удалить категорию "${categoryName}", так как в ней есть ${productCount} товаров!\n\nПеренесите товары в другую категорию перед удалением.`);
                return false;
            }
            
            const result = confirm(`Вы уверены, что хотите удалить категорию "${categoryName}"?`);
            if (result) {
                showNotification('Удаление', `Категория "${categoryName}" удаляется...`, 'warning');
                return true;
            }
            return false;
        }

        // Показать уведомление
        function showNotification(title, message, type = 'default') {
            const container = document.getElementById('notification-container');
            const id = 'notification-' + Date.now();
            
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
        }

        // Закрыть уведомление
        function closeNotification(id) {
            const notification = document.getElementById(id);
            if (notification) {
                notification.style.animation = 'slideOutRight 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards';
                setTimeout(() => {
                    notification.remove();
                }, 500);
            }
        }

        // Анимация появления карточек
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.category-card');
            cards.forEach((card, index) => {
                card.style.animationDelay = `${index * 100}ms`;
            });
        });

        // Обновление времени
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('ru-RU', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
            const timeElement = document.getElementById('current-time');
            if (timeElement) {
                timeElement.textContent = timeString;
            }
        }
        
        setInterval(updateTime, 1000);
        updateTime();

        // Быстрые клавиши
        document.addEventListener('keydown', function(e) {
            // Ctrl + N - фокус на поле ввода названия
            if (e.ctrlKey && e.key === 'n') {
                e.preventDefault();
                const nameInput = document.querySelector('input[name="name"]');
                if (nameInput) {
                    nameInput.focus();
                    showNotification('Быстрый ввод', 'Перешли к полю ввода названия', 'default');
                }
            }
            
            // Ctrl + S - сохранить (в модальном окне)
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                const saveButton = document.querySelector('button[name="edit_category"], button[name="add_category"]');
                if (saveButton) {
                    saveButton.click();
                }
            }
            
            // Escape - закрыть модальное окно
            if (e.key === 'Escape') {
                const modal = document.querySelector('.modal-overlay.active');
                if (modal) {
                    closeModal();
                }
            }
        });

        // Ripple эффект для кнопок
        document.querySelectorAll('.btn').forEach(button => {
            button.addEventListener('click', function(e) {
                const rect = this.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                
                const ripple = document.createElement('span');
                ripple.style.position = 'absolute';
                ripple.style.background = 'rgba(255, 255, 255, 0.3)';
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

        // Добавляем стили для анимации
        const style = document.createElement('style');
        style.textContent = `
            @keyframes ripple {
                to {
                    transform: scale(4);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);

        // Показ информации о горячих клавишах
        setTimeout(() => {
            showNotification('Горячие клавиши', 'Ctrl+N: Быстрый ввод | Ctrl+S: Сохранить | Esc: Закрыть', 'default');
        }, 2000);
    </script>
</body>
</html>