<?php

declare(strict_types=1);

namespace app\forms;

use yii\base\Model;

final class CartCalculateForm extends Model
{
    /** @var array<int, array<string, mixed>> */
    public mixed $items = [];
    public mixed $is_registered = false;
    public mixed $delivery_type = 'standard';
    public mixed $promocode = null;
    public mixed $current_time = null;

    public function rules(): array
    {
        return [
            [['items'], 'required', 'message' => 'Корзина не может быть пустой.'],
            [['items'], 'validateItems'],
            [['is_registered'], 'boolean'],
            [['delivery_type'], 'in', 'range' => ['standard', 'express'], 'message' => 'Неизвестный тип доставки.'],
            [['promocode', 'current_time'], 'string'],
            [['promocode'], 'trim'],
        ];
    }

    public function validateItems(string $attribute): void
    {
        if (!is_array($this->$attribute) || count($this->$attribute) === 0) {
            $this->addError($attribute, 'Корзина должна содержать хотя бы один товар.');
            return;
        }

        foreach ($this->$attribute as $index => $row) {
            if (!is_array($row) || empty($row['product_id']) || !is_string($row['product_id'])) {
                $this->addError($attribute, "Позиция #{$index}: не указан product_id.");
                return;
            }
            $qty = filter_var($row['quantity'] ?? null, FILTER_VALIDATE_INT);
            if ($qty === false || $qty <= 0) {
                $this->addError($attribute, "Позиция #{$index}: количество должно быть целым положительным числом.");
                return;
            }
        }
    }
}