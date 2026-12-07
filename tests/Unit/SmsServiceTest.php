<?php
declare(strict_types=1);

namespace tests\Unit;

use PHPUnit\Framework\TestCase;
use app\services\SmsService;

/**
 * Юнит-тесты чистых функций SmsService (без сети и БД).
 */
final class SmsServiceTest extends TestCase
{
    /**
     * Номер приводится к одним цифрам: +, пробелы и дефисы убираются.
     */
    public function testNormalizePhoneStripsNonDigits(): void
    {
        self::assertSame('79119947871', SmsService::normalizePhone('+7 (911) 994-78-71'));
        self::assertSame('79119947871', SmsService::normalizePhone('+79119947871'));
    }

    /**
     * Успех шлюза — наличие send и отсутствие error.
     */
    public function testIsAcceptedDetectsSendArray(): void
    {
        self::assertTrue(SmsService::isAccepted(['send' => [['server_id' => '1', 'status' => '0']]]));
        self::assertFalse(SmsService::isAccepted(['error' => ['code' => 101]]));
        self::assertFalse(SmsService::isAccepted([]));
        self::assertFalse(SmsService::isAccepted(['success' => true]));
    }
}
