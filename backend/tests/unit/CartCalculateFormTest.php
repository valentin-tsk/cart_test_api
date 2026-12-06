<?php

declare(strict_types=1);

namespace tests\unit;

use app\forms\CartCalculateForm;
use PHPUnit\Framework\TestCase;

final class CartCalculateFormTest extends TestCase
{
    public function testValidPayloadPassesValidation(): void
    {
        $form = new CartCalculateForm();
        $form->load([
            'items' => [
                ['product_id' => 'whey_1kg', 'quantity' => 2],
            ],
            'is_registered' => true,
            'delivery_type' => 'express',
            'promocode' => '  WINTER10  ',
            'current_time' => '2026-12-10T12:00:00+03:00',
        ], '');

        $this->assertTrue($form->validate());
        $this->assertSame('WINTER10', $form->promocode);
    }

    public function testEmptyItemsFailsValidation(): void
    {
        $form = new CartCalculateForm();
        $form->load(['items' => []], '');

        $this->assertFalse($form->validate());
        $this->assertArrayHasKey('items', $form->getErrors());
    }

    public function testInvalidQuantityAndProductIdFailValidation(): void
    {
        $form = new CartCalculateForm();
        $form->load([
            'items' => [
                ['product_id' => 'whey_1kg', 'quantity' => 0],
            ],
        ], '');
        $this->assertFalse($form->validate());

        $form2 = new CartCalculateForm();
        $form2->load([
            'items' => [
                ['product_id' => '', 'quantity' => 1],
            ],
        ], '');
        $this->assertFalse($form2->validate());
    }

    public function testUnknownDeliveryTypeFailsValidation(): void
    {
        $form = new CartCalculateForm();
        $form->load([
            'items' => [
                ['product_id' => 'whey_1kg', 'quantity' => 1],
            ],
            'delivery_type' => 'drone',
        ], '');

        $this->assertFalse($form->validate());
        $this->assertArrayHasKey('delivery_type', $form->getErrors());
    }
}