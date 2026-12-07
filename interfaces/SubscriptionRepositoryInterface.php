<?php
declare(strict_types=1);

namespace app\interfaces;

use app\models\Subscription;

/**
 * Контракт репозитория подписок.
 */
interface SubscriptionRepositoryInterface
{
    /**
     * Возвращает телефоны подписчиков автора.
     *
     * @param int $authorId ID автора
     * @return string[] список номеров
     */
    public function getPhonesByAuthorId(int $authorId): array;

    /**
     * Проверяет наличие подписки автора для номера.
     *
     * @param int $authorId ID автора
     * @param string $phone номер телефона
     * @return bool true — подписка есть
     */
    public function exists(int $authorId, string $phone): bool;

    /**
     * Сохраняет подписку.
     *
     * @param Subscription $subscription модель подписки
     * @return bool true — сохранена
     */
    public function save(Subscription $subscription): bool;

    /**
     * Возвращает все подписки с авторами.
     *
     * @return Subscription[] список подписок
     */
    public function findAllWithAuthors(): array;
}
