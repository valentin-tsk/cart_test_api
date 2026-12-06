<?php

declare(strict_types=1);

namespace tests\integration;

use app\forms\CartCalculateForm;
use app\services\CartCalculator;
use DomainException;
use PHPUnit\Framework\TestCase;

final class CartCalculatorTest extends TestCase
{
    private CartCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new CartCalculator();
    }

    private function buildForm(array $payload): CartCalculateForm
    {
        $form = new CartCalculateForm();
        $form->load($payload, '');
        $this->assertTrue($form->validate(), 'Форма должна быть валидной');
        return $form;
    }

    public function testFullCalculationWithPromoGiftAndSplitPayments(): void
    {
        $form = $this->buildForm([
            'items' => [
                ['product_id' => 'whey_1kg', 'quantity' => 1],
                ['product_id' => 'tshirt_black', 'quantity' => 1],
            ],
            'is_registered' => true,
            'promocode' => 'WINTER10',
            'delivery_type' => 'standard',
            'current_time' => '2026-12-10T12:00:00+03:00',
        ]);

        $res = $this->calculator->calculate($form);

        $this->assertSame('WINTER10', $res['applied_promocode']);
        $this->assertSame(4586, $res['summary']['items_total']);
        $this->assertSame(350, $res['summary']['shipping_cost']);
        $this->assertSame(4936, $res['summary']['grand_total']);

        // Подарочный шейкер должен добавиться автоматически (4586 >= 4000)
        $gifts = array_filter($res['items'], static fn(array $i): bool => $i['is_gift'] === true);
        $this->assertCount(1, $gifts);
        $gift = reset($gifts);
        $this->assertSame('gift_shaker', $gift['product_id']);

        // Оплаты по юрлицам: 2448 + 350 доставка = 2798 (ООО), 2138 (ИП)
        $paymentsByEntity = array_column($res['payments'], 'amount', 'legal_entity_id');
        $this->assertSame(2798, $paymentsByEntity['llc_sportpit']);
        $this->assertSame(2138, $paymentsByEntity['ip_merch']);
    }

    public function testDuplicateItemsAreMergedAndFreeShippingThresholdApplies(): void
    {
        // 2 банки Whey по 2720 ₽ (со скидкой 15%) = 5440 ₽ (>= 5000 ₽ => бесплатная доставка)
        $form = $this->buildForm([
            'items' => [
                ['product_id' => 'whey_1kg', 'quantity' => 1],
                ['product_id' => 'whey_1kg', 'quantity' => 1],
            ],
            'is_registered' => false,
            'delivery_type' => 'standard',
            'current_time' => '2026-12-10T12:00:00+03:00',
        ]);

        $res = $this->calculator->calculate($form);

        $this->assertSame(5440, $res['summary']['items_total']);
        $this->assertSame(0, $res['summary']['shipping_cost']);
        $this->assertSame(5440, $res['summary']['grand_total']);
    }

    public function testExpressDeliveryIsNeverFree(): void
    {
        $form = $this->buildForm([
            'items' => [
                ['product_id' => 'whey_1kg', 'quantity' => 3],
            ],
            'is_registered' => false,
            'delivery_type' => 'express',
            'current_time' => '2026-12-10T12:00:00+03:00',
        ]);

        $res = $this->calculator->calculate($form);

        $this->assertSame(900, $res['summary']['shipping_cost']);
    }

    public function testGiftOnlyProductCannotBeOrderedDirectly(): void
    {
        $form = $this->buildForm([
            'items' => [
                ['product_id' => 'gift_shaker', 'quantity' => 1],
            ],
        ]);

        $this->expectException(DomainException::class);
        $this->calculator->calculate($form);
    }

    public function testPromocodeBelowMinAmountThrowsDomainException(): void
    {
        $form = $this->buildForm([
            'items' => [
                ['product_id' => 'bcaa_500g', 'quantity' => 1],
            ],
            'promocode' => 'WINTER10',
            'current_time' => '2026-12-10T12:00:00+03:00',
        ]);

        $this->expectException(DomainException::class);
        $this->calculator->calculate($form);
    }
}