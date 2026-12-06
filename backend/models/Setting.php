<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property string $key
 * @property string $value
 */
final class Setting extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%settings}}';
    }

    /** @return array<string, string> */
    public static function getAllMap(): array
    {
        return self::find()->select(['value', 'key'])->indexBy('key')->column();
    }
}