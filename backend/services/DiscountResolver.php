<?php

declare(strict_types=1);

namespace app\services;

use app\models\Category;
use DateTimeImmutable;

final class DiscountResolver
{
    /**
     * @param array<string, Category> $categoriesById
     */
    public function __construct(
        private readonly array $categoriesById,
        private readonly int $registeredUserDiscountPercent
    ) {}

    /**
     * Выбирает максимальный процент базовой скидки (категории vs 5% за регистрацию).
     *
     * @param string[] $productCategoryIds
     */
    public function resolveBaseDiscountPercent(
        array $productCategoryIds,
        bool $isRegistered,
        DateTimeImmutable $nowMoscow
    ): int {
        $bestDiscount = $isRegistered ? $this->registeredUserDiscountPercent : 0;

        foreach ($productCategoryIds as $categoryId) {
            $categoryDiscount = $this->getMaxCategoryHierarchyDiscount($categoryId, $nowMoscow);
            if ($categoryDiscount > $bestDiscount) {
                $bestDiscount = $categoryDiscount;
            }
        }

        return $bestDiscount;
    }

    private function getMaxCategoryHierarchyDiscount(string $categoryId, DateTimeImmutable $nowMoscow): int
    {
        $maxPercent = 0;
        $visited = [];
        $currentId = $categoryId;

        while ($currentId !== null && !isset($visited[$currentId])) {
            $visited[$currentId] = true;
            $category = $this->categoriesById[$currentId] ?? null;

            if ($category === null) {
                break;
            }

            if (!$category->is_hidden && $category->promo_discount_percent !== null && $category->promo_starts_at && $category->promo_ends_at) {
                if ($this->isDateInRange($nowMoscow, $category->promo_starts_at, $category->promo_ends_at)) {
                    $maxPercent = max($maxPercent, (int) $category->promo_discount_percent);
                }
            }

            $currentId = $category->parent_id;
        }

        return $maxPercent;
    }

    /**
     * @throws \Exception
     */
    public function isDateInRange(DateTimeImmutable $now, string $startsAt, string $endsAt): bool
    {
        return $now >= new DateTimeImmutable($startsAt) && $now <= new DateTimeImmutable($endsAt);
    }
}