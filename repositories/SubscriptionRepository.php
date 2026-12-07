<?php
declare(strict_types=1);

namespace app\repositories;

use app\interfaces\SubscriptionRepositoryInterface;
use app\models\Subscription;

/**
 * Репозиторий подписок на ActiveRecord.
 */
class SubscriptionRepository implements SubscriptionRepositoryInterface
{
    /**
     * Возвращает телефоны всех подписчиков автора.
     *
     * @param int $authorId ID автора
     * @return string[] список номеров
     */
    public function getPhonesByAuthorId(int $authorId): array
    {
        return Subscription::find()
            ->where(['author_id' => $authorId])
            ->select('phone')
            ->column();
    }

    /**
     * Проверяет, существует ли подписка автора для номера.
     *
     * @param int $authorId ID автора
     * @param string $phone номер телефона
     * @return bool true — подписка есть
     */
    public function exists(int $authorId, string $phone): bool
    {
        return Subscription::find()
            ->where(['author_id' => $authorId, 'phone' => $phone])
            ->exists();
    }

    /**
     * Сохраняет подписку.
     *
     * @param Subscription $subscription модель подписки
     * @return bool true — сохранена; false — ошибка валидации
     */
    public function save(Subscription $subscription): bool
    {
        return $subscription->save();
    }

    /**
     * Возвращает все подписки с авторами, свежие сверху (для админ-страницы).
     *
     * @return Subscription[] список подписок
     */
    public function findAllWithAuthors(): array
    {
        return Subscription::find()
            ->with('author')
            ->orderBy(['created_at' => SORT_DESC])
            ->all();
    }
}
