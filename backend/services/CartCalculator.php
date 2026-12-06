<?php

declare(strict_types=1);

namespace app\services;

use app\forms\CartCalculateForm;
use app\models\Category;
use app\models\LegalEntity;
use app\models\Product;
use app\models\Promocode;
use app\models\Setting;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use DomainException;

final class CartCalculator
{
    private const MOSCOW_TZ = 'Europe/Moscow';

    /**
     * @return array<string, mixed>
     */
    public function calculate(CartCalculateForm $form): array
    {
        $tz = new DateTimeZone(self::MOSCOW_TZ);
        $nowMoscow = ($form->current_time !== null && $form->current_time !== '')
            ? (new DateTimeImmutable($form->current_time))->setTimezone($tz)
            : new DateTimeImmutable('now', $tz);

        $settings = Setting::getAllMap();
        $regDiscount = (int) ($settings['registered_user_discount_percent'] ?? 5);

        /** @var array<string, Category> $categoriesMap */
        $categoriesMap = Category::find()->indexBy('id')->all();
        $discountResolver = new DiscountResolver($categoriesMap, $regDiscount);

        // Агрегация одинаковых товаров
        $mergedItems = [];
        foreach ($form->items as $row) {
            $productId = (string) $row['product_id'];
            $mergedItems[$productId] = ($mergedItems[$productId] ?? 0) + (int) $row['quantity'];
        }

        /** @var array<string, Product> $products */
        $products = Product::find()
            ->with('categories')
            ->where(['id' => array_keys($mergedItems), 'is_gift_only' => false])
            ->indexBy('id')
            ->all();

        $lines = [];
        $subtotalAfterBaseDiscount = 0;

        foreach ($mergedItems as $productId => $qty) {
            $product = $products[$productId] ?? null;
            if ($product === null) {
                throw new DomainException("Товар '{$productId}' не найден в каталоге.");
            }

            $categoryIds = array_map(static fn(Category $c): string => $c->id, $product->categories);
            $baseDiscountPercent = $discountResolver->resolveBaseDiscountPercent(
                $categoryIds,
                (bool) $form->is_registered,
                $nowMoscow
            );

            $basePrice = (int) $product->price;
            $unitPriceAfterBase = (int) round($basePrice * (100 - $baseDiscountPercent) / 100, 0, PHP_ROUND_HALF_UP);
            $subtotalAfterBaseDiscount += $unitPriceAfterBase * $qty;

            $lines[] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'legal_entity_id' => $product->legal_entity_id,
                'quantity' => $qty,
                'original_unit_price' => $basePrice,
                'base_discount_percent' => $baseDiscountPercent,
                'unit_price_after_base' => $unitPriceAfterBase,
            ];
        }

        // Проверка и применение промокода
        $promoDiscountPercent = 0;
        $appliedPromoCode = null;

        if ($form->promocode !== null && $form->promocode !== '') {
            $code = mb_strtoupper($form->promocode);
            /** @var Promocode|null $promo */
            $promo = Promocode::findOne(['code' => $code]);

            if ($promo === null) {
                throw new DomainException("Промокод '{$form->promocode}' не существует.");
            }
            if (!$discountResolver->isDateInRange($nowMoscow, $promo->starts_at, $promo->ends_at)) {
                throw new DomainException("Срок действия промокода '{$promo->code}' истёк или ещё не начался.");
            }
            if ($subtotalAfterBaseDiscount < (int) $promo->min_order_amount) {
                throw new DomainException("Минимальная сумма заказа для промокода '{$promo->code}' — {$promo->min_order_amount} руб.");
            }

            $promoDiscountPercent = (int) $promo->discount_percent;
            $appliedPromoCode = $promo->code;
        }

        // Финальный расчёт строк и группировка по юрлицам
        $resultItems = [];
        $itemsTotal = 0;
        $totalsByEntity = [];

        foreach ($lines as $line) {
            $finalUnitPrice = (int) round(
                $line['unit_price_after_base'] * (100 - $promoDiscountPercent) / 100,
                0,
                PHP_ROUND_HALF_UP
            );
            $lineTotal = $finalUnitPrice * $line['quantity'];
            $itemsTotal += $lineTotal;

            $entityId = $line['legal_entity_id'];
            $totalsByEntity[$entityId] = ($totalsByEntity[$entityId] ?? 0) + $lineTotal;

            $resultItems[] = [
                'product_id' => $line['product_id'],
                'name' => $line['name'],
                'legal_entity_id' => $entityId,
                'quantity' => $line['quantity'],
                'original_unit_price' => $line['original_unit_price'],
                'final_unit_price' => $finalUnitPrice,
                'line_total' => $lineTotal,
                'applied_discounts' => [
                    'base_percent' => $line['base_discount_percent'],
                    'promocode_percent' => $promoDiscountPercent,
                ],
                'is_gift' => false,
            ];
        }

        // Подарок от порога суммы
        $giftThreshold = (int) ($settings['gift_threshold'] ?? 4000);
        $giftProductId = $settings['gift_product_id'] ?? null;

        if ($itemsTotal >= $giftThreshold && $giftProductId !== null) {
            $gift = Product::findOne($giftProductId);
            if ($gift !== null) {
                $resultItems[] = [
                    'product_id' => $gift->id,
                    'name' => $gift->name,
                    'legal_entity_id' => $gift->legal_entity_id,
                    'quantity' => 1,
                    'original_unit_price' => 0,
                    'final_unit_price' => 0,
                    'line_total' => 0,
                    'applied_discounts' => [
                        'base_percent' => 0,
                        'promocode_percent' => 0,
                    ],
                    'is_gift' => true,
                ];
            }
        }

        // Расчет доставки
        $deliveryType = (string) $form->delivery_type;
        $shippingCost = $deliveryType === 'express'
            ? (int) ($settings['shipping_rate_express'] ?? 900)
            : (int) ($settings['shipping_rate_standard'] ?? 350);

        $freeShippingThreshold = (int) ($settings['free_shipping_threshold'] ?? 5000);
        if ($deliveryType !== 'express' && $itemsTotal >= $freeShippingThreshold) {
            $shippingCost = 0;
        }

        /** @var LegalEntity[] $entities */
        $entities = LegalEntity::find()->orderBy(['is_primary' => SORT_DESC])->all();
        $primaryEntityId = $entities[0]->id ?? 'llc_sportpit';

        if ($shippingCost > 0) {
            $totalsByEntity[$primaryEntityId] = ($totalsByEntity[$primaryEntityId] ?? 0) + $shippingCost;
        }

        $payments = [];
        foreach ($entities as $entity) {
            $payments[] = [
                'legal_entity_id' => $entity->id,
                'legal_entity_name' => $entity->name,
                'amount' => $totalsByEntity[$entity->id] ?? 0,
            ];
        }

        return [
            'currency' => 'RUB',
            'timezone' => self::MOSCOW_TZ,
            'calculated_at' => $nowMoscow->format(DateTimeInterface::ATOM),
            'applied_promocode' => $appliedPromoCode,
            'items' => $resultItems,
            'summary' => [
                'items_total' => $itemsTotal,
                'shipping_type' => $deliveryType,
                'shipping_cost' => $shippingCost,
                'grand_total' => $itemsTotal + $shippingCost,
            ],
            'payments' => $payments,
        ];
    }
}