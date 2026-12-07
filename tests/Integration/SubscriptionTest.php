<?php
declare(strict_types=1);

namespace tests\Integration;

use tests\Support\DatabaseTestCase;
use app\models\Subscription;
use app\services\SubscriptionService;
use app\repositories\SubscriptionRepository;
use app\repositories\AuthorRepository;

/**
 * Интеграционные тесты подписок: идемпотентность, нормализация, уникальность.
 */
final class SubscriptionTest extends DatabaseTestCase
{
    /**
     * Повторная подписка того же номера — успех, но строка остаётся одна.
     */
    public function testSubscribeIsIdempotent(): void
    {
        $author = $this->createAuthor('Автор');
        $service = new SubscriptionService(new SubscriptionRepository(), new AuthorRepository());

        self::assertTrue($service->subscribe($author->id, '+79119947871'));
        self::assertTrue($service->subscribe($author->id, '+79119947871'));
        self::assertSame(1, (int)Subscription::find()->count());
    }

    /**
     * Номер с пробелами/дефисами и без них — одна и та же подписка.
     */
    public function testPhoneNormalizationDeduplicates(): void
    {
        $author = $this->createAuthor('Автор');
        $service = new SubscriptionService(new SubscriptionRepository(), new AuthorRepository());

        self::assertTrue($service->subscribe($author->id, '+7 911 994-78-71'));
        self::assertTrue($service->subscribe($author->id, '+79119947871'));
        self::assertSame(1, (int)Subscription::find()->count());
    }

    /**
     * Составное unique-правило отклоняет дубль пары (author_id, phone).
     */
    public function testUniqueRuleRejectsDuplicate(): void
    {
        $author = $this->createAuthor('Автор');
        $first = new Subscription();
        $first->author_id = $author->id;
        $first->phone = '+79119947871';
        self::assertTrue($first->save());

        $second = new Subscription();
        $second->author_id = $author->id;
        $second->phone = '+79119947871';
        self::assertFalse($second->save());
    }

    /**
     * Некорректный номер не проходит валидацию.
     */
    public function testInvalidPhoneRejected(): void
    {
        $author = $this->createAuthor('Автор');
        $subscription = new Subscription();
        $subscription->author_id = $author->id;
        $subscription->phone = 'abc';
        self::assertFalse($subscription->save());
    }
}
