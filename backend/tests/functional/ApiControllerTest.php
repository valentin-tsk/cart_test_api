<?php

declare(strict_types=1);

namespace tests\functional;

use PHPUnit\Framework\TestCase;
use Yii;

final class ApiControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Yii::$app->request->setBodyParams([]);
        Yii::$app->response->statusCode = 200;
    }

    public function testCatalogEndpointReturnsProductsAndSettings(): void
    {
        $response = Yii::$app->runAction('api/catalog');

        $this->assertArrayHasKey('products', $response);
        $this->assertArrayHasKey('promocodes', $response);
        $this->assertArrayHasKey('settings', $response);
        $this->assertCount(3, $response['products']);
        $this->assertContains('WINTER10', $response['promocodes']);
    }

    public function testCalculateEndpointReturns422OnValidationError(): void
    {
        Yii::$app->request->setBodyParams(['items' => []]);
        $response = Yii::$app->runAction('api/calculate');

        $this->assertSame(422, Yii::$app->response->statusCode);
        $this->assertArrayHasKey('error', $response);
    }

    public function testCalculateEndpointReturns200OnValidCart(): void
    {
        Yii::$app->request->setBodyParams([
            'items' => [
                ['product_id' => 'bcaa_500g', 'quantity' => 2],
            ],
            'is_registered' => true,
            'delivery_type' => 'standard',
            'current_time' => '2026-12-10T12:00:00+03:00',
        ]);

        $response = Yii::$app->runAction('api/calculate');

        $this->assertSame(200, Yii::$app->response->statusCode);
        // BCAA 1800 ₽ - 10% (категория Спортивное питание) = 1620 ₽ * 2 = 3240 ₽
        $this->assertSame(3240, $response['summary']['items_total']);
    }
}