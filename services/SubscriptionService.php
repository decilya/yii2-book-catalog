<?php
declare(strict_types=1);

namespace app\services;

use app\interfaces\SubscriptionRepositoryInterface;
use app\interfaces\AuthorRepositoryInterface;
use app\models\Subscription;

/**
 * Сервис управления подписками на новые книги автора.
 *
 * Stateless. Ранний exists() даёт идемпотентный UX (повторная подписка — успех),
 * а от гонок параллельных запросов защищает уникальный индекс (author_id, phone)
 * и составное unique-правило модели.
 */
class SubscriptionService
{
    private SubscriptionRepositoryInterface $subRepo;
    private AuthorRepositoryInterface $authorRepo;

    /**
     * Внедрение зависимостей через конструктор.
     *
     * @param SubscriptionRepositoryInterface $subRepo репозиторий подписок
     * @param AuthorRepositoryInterface $authorRepo репозиторий авторов
     */
    public function __construct(
        SubscriptionRepositoryInterface $subRepo,
        AuthorRepositoryInterface $authorRepo
    ) {
        $this->subRepo = $subRepo;
        $this->authorRepo = $authorRepo;
    }

    /**
     * Подписывает номер на уведомления о новых книгах автора.
     *
     * @param int $authorId ID автора
     * @param string $phone номер телефона подписчика
     * @return bool true — подписка оформлена (или уже существовала); false — автор не найден или ошибка валидации
     */
    public function subscribe(int $authorId, string $phone): bool
    {
        if ($this->authorRepo->findById($authorId) === null) {
            return false;
        }
        if ($this->subRepo->exists($authorId, $phone)) {
            return true;
        }

        $subscription = new Subscription();
        $subscription->author_id = $authorId;
        $subscription->phone = $phone;
        return $this->subRepo->save($subscription);
    }
}
