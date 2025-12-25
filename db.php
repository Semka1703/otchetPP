<?php
function getDBConnection() {
    $host = '134.90.167.42';
    $port = '10306';
    $db = 'project_Minkov';
    $user = 'Minkov';
    $pass = 'o4Fj8-';

    $conn = new mysqli($host, $user, $pass, $db, $port);

    if ($conn->connect_error) {
        error_log("Ошибка подключения к базе данных: " . $conn->connect_error);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Ошибка подключения к базе данных: ' . $conn->connect_error]);
        exit;
    }

    $conn->set_charset("utf8");

    return $conn; // Возвращаем объект соединения
}
?>