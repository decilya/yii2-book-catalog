<?php
declare(strict_types=1);

namespace app\services;

use Yii;
use yii\httpclient\Client;

/**
 * Сервис отправки SMS через smspilot.ru (API-1, format=json).
 *
 * Тестовый режим: ключ 'emulator' из params заменяется на документированный
 * тестовый ключ шлюза — реальной отправки не происходит. Успех определяется
 * полем "send" в JSON-ответе, ошибка — полем "error" (поля "success" у API нет).
 *
 * Сервис stateless: всё состояние — в аргументах вызова.
 */
class SmsService
{
    /**
     * Документированный тестовый ключ smspilot (раздел "Отладка и коды ошибок" API-1).
     * Позволяет гонять интеграцию без регистрации и реальной отправки.
     */
    private const TEST_API_KEY = 'XXXXXXXXXXXXYYYYYYYYYYYYZZZZZZZZXXXXXXXXXXXXYYYYYYYYYYYYZZZZZZZZ';

    /**
     * Отправляет SMS-сообщение на указанный номер.
     *
     * @param string $phone номер телефона в международном формате (допускаются +, пробелы, дефисы)
     * @param string $message текст сообщения
     * @return bool true — шлюз принял сообщение; false — ошибка (она залогирована)
     */
    public function send(string $phone, string $message): bool
    {
        Yii::info("Отправка SMS на {$phone}: {$message}", 'sms');

        $apiKey = Yii::$app->params['smsPilotApiKey'];
        if ($apiKey === 'emulator') {
            $apiKey = self::TEST_API_KEY;
        }

        // У yii\httpclient\Client НЕТ свойства timeout: попытка new Client(['timeout'=>3])
        // бросает UnknownPropertyException. Таймаут задаётся опциями запроса, которые
        // StreamTransport (транспорт по умолчанию) превращает в http-опции stream-контекста.
        // Заодно возвращаем проверку TLS: StreamTransport по умолчанию ставит verify_peer=false.
        $client = new Client([
            'requestConfig' => [
                'options' => [
                    'timeout' => 3,
                    'sslverify_peer' => true,
                    'sslverify_peer_name' => true,
                ],
            ],
        ]);

        try {
            $response = $client->post('https://smspilot.ru/api.php', [
                'send' => $message,
                'to' => self::normalizePhone($phone),
                'apikey' => $apiKey,
                'format' => 'json',
            ])->send();

            if (!$response->isOk) {
                Yii::error('HTTP ошибка при отправке SMS: ' . $response->getContent(), 'sms');
                return false;
            }

            $providerResponse = $response->getData();
            Yii::info('Ответ от smspilot: ' . json_encode($providerResponse, JSON_UNESCAPED_UNICODE), 'sms');

            if (!is_array($providerResponse)) {
                Yii::error('Неожиданный формат ответа smspilot: ' . $response->getContent(), 'sms');
                return false;
            }

            if (isset($providerResponse['error'])) {
                Yii::error('Ошибка smspilot: ' . json_encode($providerResponse['error'], JSON_UNESCAPED_UNICODE), 'sms');
                return false;
            }

            return self::isAccepted($providerResponse);
        } catch (\Exception $e) {
            Yii::error('Исключение при отправке SMS: ' . $e->getMessage(), 'sms');
            return false;
        }
    }

    /**
     * Приводит номер к виду, который принимает smspilot: только цифры, без "+" и разделителей.
     *
     * Чистая функция, вынесена отдельно для юнит-тестов без сети и БД.
     *
     * @param string $phone исходный номер
     * @return string номер из одних цифр
     */
    public static function normalizePhone(string $phone): string
    {
        return preg_replace('/\D/', '', $phone);
    }

    /**
     * Определяет, принял ли шлюз сообщение, по разобранному JSON-ответу.
     *
     * Успех smspilot — наличие массива "send" и отсутствие "error".
     * Чистая функция для юнит-тестов.
     *
     * @param array $providerResponse разобранный ответ шлюза
     * @return bool true — сообщение принято
     */
    public static function isAccepted(array $providerResponse): bool
    {
        return isset($providerResponse['send']) && !isset($providerResponse['error']);
    }
}
