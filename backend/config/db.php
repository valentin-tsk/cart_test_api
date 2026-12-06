<?php

declare(strict_types=1);

return [
    'class' => \yii\db\Connection::class,
    'dsn' => getenv('DB_DSN') ?: 'pgsql:host=db;port=5432;dbname=cart_db',
    'username' => getenv('DB_USER') ?: 'cart_user',
    'password' => getenv('DB_PASSWORD') ?: 'cart_pass',
    'charset' => 'utf8',
];