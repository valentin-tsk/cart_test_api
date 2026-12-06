<?php

declare(strict_types=1);

use app\services\CartCalculator;
use yii\web\JsonParser;
use yii\web\JsonResponseFormatter;
use yii\web\Response;

return [
    'id' => 'cart-calculator-api',
    'basePath' => dirname(__DIR__),
    'timeZone' => 'Europe/Moscow',
    'language' => 'ru-RU',
    'container' => [
        'singletons' => [
            CartCalculator::class => CartCalculator::class,
        ],
    ],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'components' => [
        'db' => require __DIR__ . '/db.php',
        'request' => [
            'enableCookieValidation' => false,
            'enableCsrfValidation' => false,
            'parsers' => [
                'application/json' => JsonParser::class,
            ],
        ],
        'response' => [
            'formatters' => [
                Response::FORMAT_JSON => [
                    'class' => JsonResponseFormatter::class,
                    'prettyPrint' => YII_DEBUG,
                    'encodeOptions' => JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
                ],
            ],
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                'GET api/catalog' => 'api/catalog',
                'GET api/swagger' => 'swagger/index',
                'GET api/json-schema' => 'swagger/json-schema',
                'POST api/cart/calculate' => 'api/calculate',
            ],
        ],
    ],
];