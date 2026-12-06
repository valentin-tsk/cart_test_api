<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property string $code
 * @property int $discount_percent
 * @property int $min_order_amount
 * @property string $starts_at
 * @property string $ends_at
 */
final class Promocode extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%promocodes}}';
    }
}