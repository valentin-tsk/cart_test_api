<?php

declare(strict_types=1);

namespace app\models;

use yii\db\ActiveRecord;

/**
 * @property string $id
 * @property string $name
 * @property bool $is_primary
 */
final class LegalEntity extends ActiveRecord
{
    public static function tableName(): string
    {
        return '{{%legal_entities}}';
    }
}