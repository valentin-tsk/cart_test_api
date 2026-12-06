<?php

use yii\db\Migration;

class m261206_203822_create_promo_and_settings_tables extends Migration
{
    public function safeUp(): void
    {
        $this->createTable('{{%promocodes}}', [
            'code' => $this->string(64)->notNull(),
            'discount_percent' => $this->integer()->notNull(),
            'min_order_amount' => $this->integer()->notNull()->defaultValue(0),
            'starts_at' => 'timestamptz NOT NULL',
            'ends_at' => 'timestamptz NOT NULL',
            'PRIMARY KEY(code)',
        ]);

        $this->createTable('{{%settings}}', [
            'key' => $this->string(64)->notNull(),
            'value' => $this->string(255)->notNull(),
            'PRIMARY KEY(key)',
        ]);
    }

    public function safeDown(): void
    {
        $this->dropTable('{{%settings}}');
        $this->dropTable('{{%promocodes}}');
    }
}
