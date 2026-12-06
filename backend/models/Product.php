<?php

declare(strict_types=1);

namespace app\models;

use yii\base\InvalidConfigException;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

/**
 * @property string $id
 * @property string $name
 * @property int $price
 * @property string $legal_entity_id
 * @property bool $is_gift_only
 * @property-read Category[] $categories
 */
final class Product extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%products}}';
    }

    /**
     * @throws InvalidConfigException
     */
    public function getCategories(): ActiveQuery
    {
        return $this->hasMany(Category::class, ['id' => 'category_id'])
            ->viaTable('{{%product_categories}}', ['product_id' => 'id']);
    }
}