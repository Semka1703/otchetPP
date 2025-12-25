<?php
require_once '../config.php';

// Проверка авторизации
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$is_edit = ($id > 0);
$product = null;
$categories = [];

// Получаем категории для выпадающего списка
$categories_result = $conn->query("SELECT * FROM categories ORDER BY name");
while($row = $categories_result->fetch_assoc()) {
    $categories[] = $row;
}

// Если редактирование - получаем данные товара
if ($is_edit) {
    $sql = "SELECT * FROM products WHERE id = $id";
    $result = $conn->query($sql);
    if ($result->num_rows === 1) {
        $product = $result->fetch_assoc();
    } else {
        header('Location: index.php');
        exit();
    }
}

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $conn->real_escape_string($_POST['name'] ?? '');
    $description = $conn->real_escape_string($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $old_price = !empty($_POST['old_price']) ? floatval($_POST['old_price']) : NULL;
    $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : NULL;
    $stock = intval($_POST['stock'] ?? 10);
    $material = $conn->real_escape_string($_POST['material'] ?? '');
    $dimensions = $conn->real_escape_string($_POST['dimensions'] ?? '');
    $color = $conn->real_escape_string($_POST['color'] ?? '');
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    
    // Обработка загрузки изображения
    $image_url = $product['image_url'] ?? 'default_product.jpg';
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $file_type = $_FILES['image']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            $upload_dir = 'uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $file_name = 'product_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $file_path)) {
                $image_url = $file_name;
                
                // Удаляем старое изображение если оно не дефолтное
                if ($is_edit && $product['image_url'] != 'default_product.jpg') {
                    $old_file = $upload_dir . $product['image_url'];
                    if (file_exists($old_file)) {
                        unlink($old_file);
                    }
                }
            }
        }
    }
    
    if ($is_edit) {
        // Обновляем существующий товар
        $sql = "UPDATE products SET 
                name = '$name',
                description = '$description',
                price = $price,
                old_price = " . ($old_price ?: 'NULL') . ",
                category_id = " . ($category_id ?: 'NULL') . ",
                image_url = '$image_url',
                stock = $stock,
                material = '$material',
                dimensions = '$dimensions',
                color = '$color',
                is_featured = $is_featured
                WHERE id = $id";
    } else {
        // Добавляем новый товар
        $sql = "INSERT INTO products 
                (name, description, price, old_price, category_id, image_url, stock, material, dimensions, color, is_featured)
                VALUES 
                ('$name', '$description', $price, " . ($old_price ?: 'NULL') . ", " . ($category_id ?: 'NULL') . ", 
                '$image_url', $stock, '$material', '$dimensions', '$color', $is_featured)";
    }
    
    if ($conn->query($sql) === TRUE) {
        header('Location: index.php?success=1');
        exit();
    } else {
        $error = "Ошибка сохранения: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $is_edit ? 'Редактировать товар' : 'Добавить товар' ?> | Админ-панель</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body { 
            background: var(--admin-bg); 
            color: var(--admin-text); 
            line-height: 1.6;
            min-height: 100vh;
        }
        
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* 🌟 САЙДБАР */
        .sidebar {
            width: 250px;
            background: var(--admin-card);
            border-right: 1px solid var(--admin-border);
            padding: 25px 0;
            display: flex;
            flex-direction: column;
        }
        
        .logo {
            padding: 0 25px 30px;
            border-bottom: 1px solid var(--admin-border);
            margin-bottom: 25px;
        }
        
        .logo h2 {
            font-size: 22px;
            font-weight: 700;
            color: var(--admin-text);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .logo h2 i {
            color: var(--admin-primary);
            background: var(--admin-gradient);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .nav-links {
            flex: 1;
            padding: 0 15px;
        }
        
        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            color: var(--admin-text-light);
            text-decoration: none;
            border-radius: 8px;
            margin-bottom: 8px;
            transition: all 0.3s ease;
        }
        
        .nav-item:hover, .nav-item.active {
            background: var(--admin-gradient);
            color: white;
            transform: translateX(5px);
        }
        
        .nav-item i {
            width: 20px;
            text-align: center;
        }
        
        /* Основной контент */
        .main-content {
            flex: 1;
            padding: 30px;
            overflow-y: auto;
        }
        
        .content-header {
            background: var(--admin-card);
            border-radius: 15px;
            padding: 25px 30px;
            margin-bottom: 30px;
            box-shadow: var(--admin-shadow);
            border: 1px solid var(--admin-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-title h1 {
            font-size: 28px;
            font-weight: 600;
            color: var(--admin-text);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .page-title p {
            color: var(--admin-text-light);
            margin-top: 5px;
            font-size: 14px;
        }
        
        /* Карточка формы */
        .form-card {
            background: var(--admin-card);
            border-radius: 15px;
            padding: 35px;
            box-shadow: var(--admin-shadow);
            border: 1px solid var(--admin-border);
        }
        
        .form-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--admin-border);
        }
        
        .form-title {
            font-size: 22px;
            font-weight: 600;
            color: var(--admin-text);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-title i {
            color: var(--admin-primary);
            background: var(--admin-gradient);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        /* Кнопки */
        .btn {
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn-primary {
            background: var(--admin-gradient);
            color: white;
        }
        
        .btn-secondary {
            background: var(--admin-hover);
            color: var(--admin-text);
            border: 1px solid var(--admin-border);
        }
        
        .btn-danger {
            background: var(--admin-gradient-danger);
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--admin-shadow);
        }
        
        .btn-primary:hover { opacity: 0.9; }
        .btn-secondary:hover { background: var(--admin-border); }
        .btn-danger:hover { opacity: 0.9; }
        
        /* Форма */
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--admin-text);
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .form-control {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid var(--admin-border);
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s;
            background: var(--admin-bg);
            color: var(--admin-text);
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--admin-primary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        textarea.form-control {
            min-height: 120px;
            resize: vertical;
            line-height: 1.6;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
        }
        
        /* Чекбокс */
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 25px 0;
            padding: 15px;
            background: var(--admin-bg);
            border-radius: 10px;
            border: 1px solid var(--admin-border);
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            border-radius: 5px;
            cursor: pointer;
            background: var(--admin-bg);
            border: 2px solid var(--admin-border);
        }
        
        .checkbox-group label {
            font-weight: 500;
            color: var(--admin-text);
            cursor: pointer;
        }
        
        /* Изображение */
        .image-upload {
            border: 2px dashed var(--admin-border);
            border-radius: 10px;
            padding: 25px;
            text-align: center;
            background: var(--admin-bg);
            transition: all 0.3s;
        }
        
        .image-upload:hover {
            border-color: var(--admin-primary);
            background: rgba(59, 130, 246, 0.05);
        }
        
        .image-preview {
            margin-top: 20px;
            text-align: center;
        }
        
        .image-preview img {
            max-width: 200px;
            height: auto;
            border-radius: 10px;
            border: 3px solid var(--admin-card);
            box-shadow: var(--admin-shadow);
        }
        
        .image-preview p {
            margin-top: 10px;
            color: var(--admin-text-light);
            font-size: 14px;
        }
        
        /* Действия формы */
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 40px;
            padding-top: 25px;
            border-top: 2px solid var(--admin-border);
            flex-wrap: wrap;
        }
        
        /* Ошибки */
        .alert-error {
            background: var(--admin-gradient-danger);
            color: white;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        /* Селект */
        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%2394A3B8' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 18px center;
            background-size: 16px;
            padding-right: 45px;
        }
        
        /* Плейсхолдеры */
        .form-control::placeholder {
            color: var(--admin-text-light);
            opacity: 0.7;
        }
        
        /* Адаптивность */
        @media (max-width: 992px) {
            .admin-container {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                padding: 15px;
            }
            
            .nav-links {
                display: flex;
                overflow-x: auto;
                gap: 10px;
            }
            
            .nav-item {
                white-space: nowrap;
                margin-bottom: 0;
            }
            
            .main-content {
                padding: 20px;
            }
        }
        
        @media (max-width: 768px) {
            .content-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
        
        /* Пользовательская информация */
        .user-info {
            margin: 20px 15px;
            padding: 15px;
            background: var(--admin-bg);
            border-radius: 10px;
            border: 1px solid var(--admin-border);
        }
        
        .user-name {
            font-weight: 600;
            color: var(--admin-text);
            margin-bottom: 5px;
        }
        
        .user-time {
            font-size: 12px;
            color: var(--admin-text-light);
        }
        
        /* Информация о полях */
        .field-info {
            font-size: 12px;
            color: var(--admin-text-light);
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .field-info i {
            color: var(--admin-primary);
        }
        
        /* Улучшенный инпут файла */
        .file-input-label {
            cursor: pointer;
            display: block;
        }
        
        .file-input-label h4 {
            color: var(--admin-text);
            margin-bottom: 10px;
        }
        
        .file-input-label p {
            color: var(--admin-text-light);
            font-size: 14px;
        }
        
        /* Стили для числовых инпутов */
        input[type="number"]::-webkit-inner-spin-button,
        input[type="number"]::-webkit-outer-spin-button {
            opacity: 1;
            height: 30px;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Сайдбар -->
        <aside class="sidebar">
            <div class="logo">
                <h2><i class="fas fa-cogs"></i> Админ-панель</h2>
            </div>
            
            <nav class="nav-links">
                <a href="index.php" class="nav-item">
                    <i class="fas fa-home"></i> Главная
                </a>
                <a href="edit.php" class="nav-item active">
                    <i class="fas fa-plus-circle"></i> Добавить товар
                </a>
                <a href="categories.php" class="nav-item">
                    <i class="fas fa-tags"></i> Категории
                </a>
                <a href="orders.php" class="nav-item">
                    <i class="fas fa-shopping-cart"></i> Заказы
                </a>
                <a href="users.php" class="nav-item">
                    <i class="fas fa-users"></i> Пользователи
                </a>
                <a href="settings.php" class="nav-item">
                    <i class="fas fa-sliders-h"></i> Настройки
                </a>
            </nav>
            
            <div class="user-info">
                <div class="user-name">
                    <?= safe($_SESSION['admin_username'] ?? 'Администратор') ?>
                </div>
                <div class="user-time">
                    <?= date('d.m.Y H:i') ?>
                </div>
            </div>
            
            <div style="padding: 0 15px 20px;">
                <a href="logout.php" class="btn btn-secondary" style="width: 100%; justify-content: center;">
                    <i class="fas fa-sign-out-alt"></i> Выйти
                </a>
            </div>
        </aside>
        
        <!-- Основной контент -->
        <main class="main-content">
            <div class="content-header">
                <div class="page-title">
                    <h1>
                        <i class="fas <?= $is_edit ? 'fa-edit' : 'fa-plus-circle' ?>"></i>
                        <?= $is_edit ? 'Редактировать товар' : 'Добавить новый товар' ?>
                    </h1>
                    <p>Заполните форму для <?= $is_edit ? 'редактирования' : 'добавления' ?> товара</p>
                </div>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Назад к списку
                </a>
            </div>
            
            <div class="form-card">
                <?php if (isset($error)): ?>
                    <div class="alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                    </div>
                <?php endif; ?>
                
                <div class="form-header">
                    <h2 class="form-title">
                        <i class="fas fa-box-open"></i>
                        Информация о товаре
                    </h2>
                    <div class="field-info">
                        <i class="fas fa-info-circle"></i> Поля отмеченные * обязательны для заполнения
                    </div>
                </div>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="name">Название товара *</label>
                            <input type="text" 
                                   id="name" 
                                   name="name" 
                                   class="form-control" 
                                   required
                                   placeholder="Введите название товара"
                                   value="<?= htmlspecialchars($product['name'] ?? '') ?>">
                            <div class="field-info">
                                <i class="fas fa-lightbulb"></i> Укажите четкое и понятное название
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="category_id">Категория</label>
                            <select id="category_id" name="category_id" class="form-control">
                                <option value="">-- Без категории --</option>
                                <?php foreach($categories as $category): ?>
                                    <option value="<?= $category['id'] ?>" 
                                            <?= ($product['category_id'] ?? 0) == $category['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($category['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="field-info">
                                <i class="fas fa-lightbulb"></i> Выберите соответствующую категорию
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="description">Описание товара</label>
                        <textarea id="description" 
                                  name="description" 
                                  class="form-control"
                                  placeholder="Подробное описание товара..."><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
                        <div class="field-info">
                            <i class="fas fa-lightbulb"></i> Опишите все особенности и преимущества товара
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="price">Цена (₽) *</label>
                            <input type="number" 
                                   id="price" 
                                   name="price" 
                                   class="form-control" 
                                   step="0.01"
                                   min="0"
                                   required
                                   placeholder="0.00"
                                   value="<?= $product['price'] ?? '' ?>">
                            <div class="field-info">
                                <i class="fas fa-lightbulb"></i> Текущая цена продажи
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="old_price">Старая цена (₽)</label>
                            <input type="number" 
                                   id="old_price" 
                                   name="old_price" 
                                   class="form-control" 
                                   step="0.01"
                                   min="0"
                                   placeholder="0.00"
                                   value="<?= $product['old_price'] ?? '' ?>">
                            <div class="field-info">
                                <i class="fas fa-lightbulb"></i> Цена до скидки (если есть)
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="stock">Количество на складе</label>
                            <input type="number" 
                                   id="stock" 
                                   name="stock" 
                                   class="form-control" 
                                   min="0"
                                   placeholder="10"
                                   value="<?= $product['stock'] ?? 10 ?>">
                            <div class="field-info">
                                <i class="fas fa-lightbulb"></i> Оставьте 0 если товара нет в наличии
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="material">Материал</label>
                            <input type="text" 
                                   id="material" 
                                   name="material" 
                                   class="form-control"
                                   placeholder="Например: дерево, металл, пластик"
                                   value="<?= htmlspecialchars($product['material'] ?? '') ?>">
                            <div class="field-info">
                                <i class="fas fa-lightbulb"></i> Основной материал изготовления
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="dimensions">Размеры</label>
                            <input type="text" 
                                   id="dimensions" 
                                   name="dimensions" 
                                   class="form-control"
                                   placeholder="Например: 200x150x80 см"
                                   value="<?= htmlspecialchars($product['dimensions'] ?? '') ?>">
                            <div class="field-info">
                                <i class="fas fa-lightbulb"></i> Габаритные размеры (ДхШхВ)
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="color">Цвет</label>
                            <input type="text" 
                                   id="color" 
                                   name="color" 
                                   class="form-control"
                                   placeholder="Например: белый, черный, натуральное дерево"
                                   value="<?= htmlspecialchars($product['color'] ?? '') ?>">
                            <div class="field-info">
                                <i class="fas fa-lightbulb"></i> Основной цвет товара
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="image">Изображение товара</label>
                        <div class="image-upload">
                            <input type="file" 
                                   id="image" 
                                   name="image" 
                                   class="form-control"
                                   accept="image/*"
                                   style="display: none;"
                                   onchange="previewImage(this)">
                            <label for="image" class="file-input-label">
                                <i class="fas fa-cloud-upload-alt" style="font-size: 48px; color: var(--admin-primary); margin-bottom: 15px;"></i>
                                <h4>Загрузить изображение</h4>
                                <p>Нажмите для выбора файла или перетащите его сюда</p>
                                <p style="margin-top: 10px; font-size: 12px;">Поддерживаемые форматы: JPG, PNG, GIF, WEBP</p>
                            </label>
                        </div>
                        
                        <?php if ($is_edit && $product['image_url']): ?>
                            <div class="image-preview">
                                <img src="uploads/<?= $product['image_url'] ?>" 
                                     alt="<?= htmlspecialchars($product['name']) ?>"
                                     id="imagePreview">
                                <p>Текущее изображение</p>
                            </div>
                        <?php else: ?>
                            <div class="image-preview" id="imagePreviewContainer" style="display: none;">
                                <img src="" alt="Предпросмотр" id="imagePreview">
                                <p>Предпросмотр загруженного изображения</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="checkbox-group">
                        <input type="checkbox" 
                               id="is_featured" 
                               name="is_featured" 
                               value="1"
                               <?= ($product['is_featured'] ?? 0) ? 'checked' : '' ?>>
                        <label for="is_featured">Отметить как популярный товар (будет показываться на главной)</label>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> <?= $is_edit ? 'Сохранить изменения' : 'Добавить товар' ?>
                        </button>
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Отмена
                        </a>
                        
                        <?php if ($is_edit): ?>
                            <a href="delete.php?id=<?= $id ?>" 
                               class="btn btn-danger"
                               onclick="return confirm('Вы уверены, что хотите удалить товар \"<?= addslashes($product['name']) ?>\"? Это действие нельзя отменить.')">
                                <i class="fas fa-trash-alt"></i> Удалить товар
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </main>
    </div>
    
    <script>
        // Функция предпросмотра изображения
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            const container = document.getElementById('imagePreviewContainer');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    if (container) {
                        container.style.display = 'block';
                    }
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        // Drag and drop для изображения
        const uploadArea = document.querySelector('.image-upload');
        const fileInput = document.getElementById('image');
        
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = 'var(--admin-primary)';
            uploadArea.style.background = 'rgba(59, 130, 246, 0.1)';
        });
        
        uploadArea.addEventListener('dragleave', () => {
            uploadArea.style.borderColor = 'var(--admin-border)';
            uploadArea.style.background = 'var(--admin-bg)';
        });
        
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = 'var(--admin-border)';
            uploadArea.style.background = 'var(--admin-bg)';
            
            if (e.dataTransfer.files.length) {
                fileInput.files = e.dataTransfer.files;
                previewImage(fileInput);
            }
        });
        
        // Валидация формы
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            const priceInput = document.getElementById('price');
            
            form.addEventListener('submit', function(e) {
                if (!priceInput.value || parseFloat(priceInput.value) < 0) {
                    e.preventDefault();
                    alert('Пожалуйста, укажите корректную цену (больше 0)');
                    priceInput.focus();
                    return false;
                }
                
                const nameInput = document.getElementById('name');
                if (!nameInput.value.trim()) {
                    e.preventDefault();
                    alert('Пожалуйста, укажите название товара');
                    nameInput.focus();
                    return false;
                }
            });
            
            // Валидация цен
            priceInput.addEventListener('change', function() {
                if (parseFloat(this.value) < 0) {
                    this.value = 0;
                }
            });
            
            const oldPriceInput = document.getElementById('old_price');
            if (oldPriceInput) {
                oldPriceInput.addEventListener('change', function() {
                    if (parseFloat(this.value) < 0) {
                        this.value = 0;
                    }
                });
            }
            
            const stockInput = document.getElementById('stock');
            if (stockInput) {
                stockInput.addEventListener('change', function() {
                    if (parseFloat(this.value) < 0) {
                        this.value = 0;
                    }
                });
            }
        });
        
        // Подсветка обязательных полей
        document.querySelectorAll('input[required], select[required], textarea[required]').forEach(element => {
            element.addEventListener('invalid', function() {
                this.style.borderColor = 'var(--admin-danger)';
                this.style.boxShadow = '0 0 0 3px rgba(239, 68, 68, 0.1)';
            });
            
            element.addEventListener('input', function() {
                this.style.borderColor = 'var(--admin-border)';
                this.style.boxShadow = 'none';
            });
        });
        
        // Горячие клавиши
        document.addEventListener('keydown', function(e) {
            // Ctrl + S - сохранить
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                document.querySelector('button[type="submit"]').click();
            }
            
            // Ctrl + Enter - сохранить
            if (e.ctrlKey && e.key === 'Enter') {
                e.preventDefault();
                document.querySelector('button[type="submit"]').click();
            }
            
            // Ctrl + Backspace - отмена
            if (e.ctrlKey && e.key === 'Backspace') {
                e.preventDefault();
                window.location.href = 'index.php';
            }
        });
    </script>
</body>
</html>