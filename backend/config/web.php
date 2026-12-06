<?php

declare(strict_types=1);

use app\services\CartCalculator;
use app\services\CatalogRepository;
use yii\web\JsonParser;
use yii\web\Response;

return [
    'id' => 'cart-calculator-api',
    'basePath' => dirname(__DIR__),
    'timeZone' => 'Europe/Moscow',
    'language' => 'ru-RU',
    'container' => [
        'singletons' => [
            CatalogRepository::class => static fn() => new CatalogRepository(
                dirname(__DIR__) . '/data/catalog.json'
            ),
            CartCalculator::class => CartCalculator::class,
        ],
    ],
    'components' => [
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
                    'class' => \yii\web\JsonResponseFormatter::class,
                    'prettyPrint' => YII_DEBUG,
                    'encodeOptions' => JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
                ],
            ],
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                'GET /' => 'site/index',
                'GET api/catalog' => 'api/catalog',
                'POST api/cart/calculate' => 'api/calculate',
            ],
        ],
    ],
];