<?php

declare(strict_types=1);

use yii\db\Migration;

final class m261206_202418_create_catalog_tables extends Migration
{
    public function safeUp(): void
    {
        $this->createTable('{{%legal_entities}}', [
            'id' => $this->string(64)->notNull(),
            'name' => $this->string(255)->notNull(),
            'is_primary' => $this->boolean()->notNull()->defaultValue(false),
            'PRIMARY KEY(id)',
        ]);

        $this->createTable('{{%categories}}', [
            'id' => $this->string(64)->notNull(),
            'name' => $this->string(255)->notNull(),
            'parent_id' => $this->string(64)->null(),
            'is_hidden' => $this->boolean()->notNull()->defaultValue(false),
            'promo_discount_percent' => $this->integer()->null(),
            'promo_starts_at' => 'timestamptz NULL',
            'promo_ends_at' => 'timestamptz NULL',
            'PRIMARY KEY(id)',
        ]);
        $this->addForeignKey(
            'fk_categories_parent',
            '{{%categories}}',
            'parent_id',
            '{{%categories}}',
            'id',
            'SET NULL'
        );

        $this->createTable('{{%products}}', [
            'id' => $this->string(64)->notNull(),
            'name' => $this->string(255)->notNull(),
            'price' => $this->integer()->notNull(),
            'legal_entity_id' => $this->string(64)->notNull(),
            'is_gift_only' => $this->boolean()->notNull()->defaultValue(false),
            'PRIMARY KEY(id)',
        ]);
        $this->addForeignKey(
            'fk_products_entity',
            '{{%products}}',
            'legal_entity_id',
            '{{%legal_entities}}',
            'id',
            'RESTRICT'
        );

        $this->createTable('{{%product_categories}}', [
            'product_id' => $this->string(64)->notNull(),
            'category_id' => $this->string(64)->notNull(),
            'PRIMARY KEY(product_id, category_id)',
        ]);
        $this->addForeignKey(
            'fk_pc_product',
            '{{%product_categories}}',
            'product_id',
            '{{%products}}',
            'id',
            'CASCADE'
        );
        $this->addForeignKey(
            'fk_pc_category',
            '{{%product_categories}}',
            'category_id',
            '{{%categories}}',
            'id',
            'CASCADE'
        );
    }

    public function safeDown(): void
    {
        $this->dropTable('{{%product_categories}}');
        $this->dropTable('{{%products}}');
        $this->dropTable('{{%categories}}');
        $this->dropTable('{{%legal_entities}}');
    }
}