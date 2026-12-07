<?php

// Параметры подключения берутся из окружения с дефолтами для docker-compose.
// Это позволяет CI и локальным тестам указывать другой хост/имя БД без правки кода.
$host = getenv('DB_HOST') ?: 'db';
$name = getenv('DB_NAME') ?: 'book_catalog';
$user = getenv('DB_USER') ?: 'app_user';
$pass = getenv('DB_PASS') ?: 'app_pass';

return [
    'class' => 'yii\db\Connection',
    'dsn' => "mysql:host={$host};dbname={$name}",
    'username' => $user,
    'password' => $pass,
    // utf8mb4: полные 4 байта на символ, emoji в названиях книг не роняют INSERT.
    'charset' => 'utf8mb4',
];
