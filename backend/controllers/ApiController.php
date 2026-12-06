<?php

declare(strict_types=1);

namespace app\controllers;

use app\forms\CartCalculateForm;
use app\models\Product;
use app\models\Promocode;
use app\models\Setting;
use app\services\CartCalculator;
use DomainException;
use Throwable;
use Yii;
use yii\web\Controller;
use yii\web\Response;
use OpenApi\Attributes as OA;

#[OA\Info(version: '1.0.0', title: 'Cart Calculator API')]
#[OA\Server(url: 'http://localhost:8080', description: 'Local API')]
final class ApiController extends Controller
{
    public function __construct(
        $id,
        $module,
        private readonly CartCalculator $calculator,
        $config = []
    ) {
        parent::__construct($id, $module, $config);
    }

    public function beforeAction($action): bool
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        return parent::beforeAction($action);
    }

    #[OA\Get(
        path: '/api/catalog',
        summary: 'Получить каталог товаров, промокоды и настройки',
        tags: ['Catalog'],
        responses: [
            new OA\Response(response: 200, description: 'Список товаров и настроек')
        ]
    )]
    public function actionCatalog(): array
    {
        $products = Product::find()
            ->where(['is_gift_only' => false])
            ->asArray()
            ->all();

        $promocodes = Promocode::find()->select('code')->column();

        return [
            'products' => $products,
            'promocodes' => $promocodes,
            'settings' => Setting::getAllMap(),
        ];
    }

    #[OA\Post(
        path: '/api/cart/calculate',
        summary: 'Рассчитать стоимость корзины',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['items'],
                properties: [
                    new OA\Property(
                        property: 'items',
                        type: 'array',
                        items: new OA\Items(
                            properties: [
                                new OA\Property(property: 'product_id', type: 'string', example: 'whey_1kg'),
                                new OA\Property(property: 'quantity', type: 'integer', example: 1),
                            ]
                        )
                    ),
                    new OA\Property(property: 'is_registered', type: 'boolean', example: true),
                    new OA\Property(property: 'promocode', type: 'string', example: 'WINTER10', nullable: true),
                    new OA\Property(property: 'delivery_type', type: 'string', enum: ['standard', 'express']),
                ]
            )
        ),
        tags: ['Cart'],
        responses: [
            new OA\Response(response: 200, description: 'Успешный расчёт корзины'),
            new OA\Response(response: 422, description: 'Ошибка валидации или бизнес-правил'),
        ]
    )]
    public function actionCalculate(): array
    {
        $form = new CartCalculateForm();
        $form->load(Yii::$app->request->getBodyParams(), '');

        if (!$form->validate()) {
            Yii::$app->response->statusCode = 422;
            $firstErrors = $form->getFirstErrors();
            return [
                'error' => reset($firstErrors) ?: 'Ошибка валидации запроса.',
                'details' => $form->getErrors(),
            ];
        }

        try {
            return $this->calculator->calculate($form);
        } catch (DomainException $e) {
            Yii::$app->response->statusCode = 422;
            return ['error' => $e->getMessage()];
        } catch (Throwable $e) {
            Yii::$app->response->statusCode = 500;
            return ['error' => 'Внутренняя ошибка сервера: ' . $e->getMessage()];
        }
    }
}