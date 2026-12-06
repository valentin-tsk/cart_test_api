<?php

declare(strict_types=1);

use yii\db\Migration;

final class m261206_210020_database_seeds extends Migration
{
    public function safeUp(): void
    {
        $this->batchInsert('{{%legal_entities}}', ['id', 'name', 'is_primary'], [
            ['llc_sportpit', 'ООО «СпортПит Трейд»', true],
            ['ip_merch', 'ИП Иванов (Мерч)', false],
        ]);

        $this->batchInsert(
            '{{%categories}}',
            ['id', 'name', 'parent_id', 'is_hidden', 'promo_discount_percent', 'promo_starts_at', 'promo_ends_at'],
            [
                ['cat_nutrition', 'Спортивное питание', null, false, 10, '2026-12-01 00:00:00+03', '2026-12-31 23:59:59+03'],
                ['cat_protein', 'Протеины', 'cat_nutrition', false, 15, '2026-12-01 00:00:00+03', '2026-12-15 23:59:59+03'],
                ['cat_hidden_sale', 'Закрытая распродажа', null, true, 40, '2026-01-01 00:00:00+03', '2026-12-31 23:59:59+03'],
                ['cat_merch', 'Мерч', null, false, null, null, null],
            ]
        );

        $this->batchInsert('{{%products}}', ['id', 'name', 'price', 'legal_entity_id', 'is_gift_only'], [
            ['whey_1kg', 'Whey Protein 1 кг', 3200, 'llc_sportpit', false],
            ['bcaa_500g', 'BCAA 500 г', 1800, 'llc_sportpit', false],
            ['tshirt_black', 'Футболка фирменная Чёрная', 2500, 'ip_merch', false],
            ['gift_shaker', 'Подарок: Фирменный шейкер 600 мл', 0, 'llc_sportpit', true],
        ]);

        $this->batchInsert('{{%product_categories}}', ['product_id', 'category_id'], [
            ['whey_1kg', 'cat_protein'],
            ['whey_1kg', 'cat_hidden_sale'],
            ['bcaa_500g', 'cat_nutrition'],
            ['tshirt_black', 'cat_merch'],
        ]);

        $this->batchInsert('{{%promocodes}}', ['code', 'discount_percent', 'min_order_amount', 'starts_at', 'ends_at'], [
            ['WINTER10', 10, 3000, '2026-12-01 00:00:00+03', '2026-12-31 23:59:59+03'],
            ['START5', 5, 0, '2026-01-01 00:00:00+03', '2026-12-31 23:59:59+03'],
        ]);

        $this->batchInsert('{{%settings}}', ['key', 'value'], [
            ['registered_user_discount_percent', '5'],
            ['free_shipping_threshold', '5000'],
            ['gift_threshold', '4000'],
            ['gift_product_id', 'gift_shaker'],
            ['shipping_rate_standard', '350'],
            ['shipping_rate_express', '900'],
        ]);
    }

    public function safeDown(): void
    {
        $this->delete('{{%settings}}');
        $this->delete('{{%promocodes}}');
        $this->delete('{{%product_categories}}');
        $this->delete('{{%products}}');
        $this->delete('{{%categories}}');
        $this->delete('{{%legal_entities}}');
    }
}