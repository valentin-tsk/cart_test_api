<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property string $id
 * @property string $name
 * @property string|null $parent_id
 * @property bool $is_hidden
 * @property int|null $promo_discount_percent
 * @property string|null $promo_starts_at
 * @property string|null $promo_ends_at
 */
final class Category extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%categories}}';
    }
}