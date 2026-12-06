<?php

declare(strict_types=1);

return [
    'id' => 'cart-console',
    'basePath' => dirname(__DIR__),
    'timeZone' => 'Europe/Moscow',
    'controllerNamespace' => 'app\commands',
    'components' => [
        'db' => require __DIR__ . '/db.php',
    ],
];