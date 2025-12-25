<?php
require_once '../config.php';

// Проверка авторизации
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id > 0) {
    // Получаем информацию о товаре для удаления изображения
    $sql = "SELECT image_url FROM products WHERE id = $id";
    $result = $conn->query($sql);
    
    if ($result->num_rows === 1) {
        $product = $result->fetch_assoc();
        
        // Удаляем изображение если оно не дефолтное
        if ($product['image_url'] != 'default_product.jpg') {
            $file_path = 'uploads/' . $product['image_url'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
        
        // Удаляем товар из БД
        $sql = "DELETE FROM products WHERE id = $id";
        if ($conn->query($sql) === TRUE) {
            $_SESSION['delete_message'] = [
                'type' => 'success',
                'text' => 'Товар успешно удален'
            ];
        } else {
            $_SESSION['delete_message'] = [
                'type' => 'error',
                'text' => 'Ошибка при удалении товара'
            ];
        }
    }
}

header('Location: index.php');
exit();
?>