<?php
// Подключаем твой файл с подключением к БД
require_once 'db.php';

// Получаем соединение с БД
$conn = getDBConnection();

// Функция безопасности
function safe($value) {
    global $conn;
    if ($value === null) return '';
    return htmlspecialchars($conn->real_escape_string($value));
}

// Старт сессии
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Настройки сайта
define('SITE_NAME', 'Kraft Мебель');
define('SITE_URL', 'http://' . $_SERVER['HTTP_HOST']);
?>