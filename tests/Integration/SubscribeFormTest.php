<?php
declare(strict_types=1);

namespace tests\Integration;

use tests\Support\DatabaseTestCase;
use app\models\SubscribeForm;

/**
 * Интеграционные тесты формы подписки (exist-правило требует БД).
 */
final class SubscribeFormTest extends DatabaseTestCase
{
    /**
     * Валидная форма проходит.
     */
    public function testValidFormPasses(): void
    {
        $author = $this->createAuthor('Автор');
        $form = new SubscribeForm();
        $form->author_id = $author->id;
        $form->phone = '+79119947871';
        self::assertTrue($form->validate());
    }

    /**
     * Без телефона форма невалидна (регрессия на TypeError из-за null).
     */
    public function testMissingPhoneFails(): void
    {
        $author = $this->createAuthor('Автор');
        $form = new SubscribeForm();
        $form->author_id = $author->id;
        $form->phone = null;
        self::assertFalse($form->validate());
    }

    /**
     * Несуществующий автор не проходит exist-правило.
     */
    public function testUnknownAuthorFails(): void
    {
        $form = new SubscribeForm();
        $form->author_id = 999999;
        $form->phone = '+79119947871';
        self::assertFalse($form->validate());
    }
}
