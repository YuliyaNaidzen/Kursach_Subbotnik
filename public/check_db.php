<?php
require_once __DIR__ . '/../config/database.php';

echo "<!DOCTYPE html>
<html lang='ru'>
<head>
    <meta charset='UTF-8'>
    <title>Проверка подключения к БД</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .success { color: green; }
        .error { color: red; }
        .info { background: #f0f0f0; padding: 10px; margin: 10px 0; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>Проверка подключения к базе данных</h1>";

try {
    $pdo = getDBConnection();
    echo "<div class='success'><strong>✓ Подключение к базе данных успешно!</strong></div>";
    
    $tables = ['users', 'events', 'event_participants', 'event_reviews'];
    echo "<div class='info'><h3>Проверка таблиц:</h3><ul>";
    
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "<li class='success'>✓ Таблица '$table' существует</li>";
        } else {
            echo "<li class='error'>✗ Таблица '$table' не найдена</li>";
        }
    }
    echo "</ul></div>";
    
    $user_count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $event_count = $pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
    
    echo "<div class='info'>
        <h3>Статистика:</h3>
        <p>Пользователей в базе: <strong>$user_count</strong></p>
        <p>Мероприятий в базе: <strong>$event_count</strong></p>
    </div>";
    
    echo "<div class='success'><p><strong>Все проверки пройдены успешно!</strong></p></div>";
    echo "<p><a href='index.php'>Перейти на главную страницу</a></p>";
    
} catch (PDOException $e) {
    echo "<div class='error'>
        <strong>✗ Ошибка подключения к базе данных:</strong><br>
        " . htmlspecialchars($e->getMessage()) . "
    </div>";
    
    echo "<div class='info'>
        <h3>Проверьте:</h3>
        <ul>
            <li>Запущен ли MySQL в OpenServer</li>
            <li>Правильность настроек в config/database.php</li>
            <li>Существует ли база данных 'subbotnik_db'</li>
            <li>Правильность логина и пароля MySQL</li>
        </ul>
    </div>";
}

echo "</body></html>";
?>

