<?php
declare(strict_types=1);

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use yii\web\IdentityInterface;

/**
 * Модель пользователя для авторизации (identity).
 *
 * @property int $id
 * @property string $username
 * @property string $password_hash
 * @property string $auth_key
 * @property int $created_at
 * @property int $updated_at
 */
class User extends ActiveRecord implements IdentityInterface
{
    /**
     * Имя таблицы пользователей.
     *
     * @return string имя таблицы с учётом префикса {{%}}
     */
    public static function tableName(): string
    {
        return '{{%user}}';
    }

    /**
     * Правила валидации пользователя.
     *
     * @return array[] набор правил Yii
     */
    public function rules(): array
    {
        return [
            [['username', 'password_hash', 'auth_key'], 'required'],
            [['username'], 'unique'],
        ];
    }

    /**
     * Находит identity по первичному ключу.
     *
     * @param int|string $id ID пользователя
     * @return ?self найденный пользователь или null
     */
    public static function findIdentity($id): ?self
    {
        return static::findOne($id);
    }

    /**
     * Вход по access-токену в приложении не используется.
     *
     * @param string $token токен доступа
     * @param ?string $type тип токена
     * @return ?self всегда null (семантично: токен-авторизация не поддержана)
     */
    public static function findIdentityByAccessToken($token, $type = null): ?self
    {
        return null;
    }

    /**
     * Возвращает ID пользователя для identity.
     *
     * @return int|string ID
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * Возвращает ключ авторизации для cookie "remember me".
     *
     * @return string ключ авторизации
     */
    public function getAuthKey(): string
    {
        return $this->auth_key;
    }

    /**
     * Проверяет ключ авторизации.
     *
     * hash_equals сравнивает строки за постоянное время, не давая
     * угадать ключ по таймингу ответа (в отличие от ===).
     *
     * @param string $authKey проверяемый ключ
     * @return bool true — ключ совпал
     */
    public function validateAuthKey($authKey): bool
    {
        return hash_equals($this->auth_key, (string)$authKey);
    }

    /**
     * Находит пользователя по имени.
     *
     * @param string $username имя пользователя
     * @return ?self найденный пользователь или null
     */
    public static function findByUsername(string $username): ?self
    {
        return static::findOne(['username' => $username]);
    }

    /**
     * Проверяет пароль against сохранённого хеша.
     *
     * @param string $password пароль в открытом виде
     * @return bool true — пароль верный
     */
    public function validatePassword(string $password): bool
    {
        return Yii::$app->security->validatePassword($password, $this->password_hash);
    }

    /**
     * Устанавливает хеш пароля.
     *
     * @param string $password пароль в открытом виде
     */
    public function setPassword(string $password): void
    {
        $this->password_hash = Yii::$app->security->generatePasswordHash($password);
    }

    /**
     * Генерирует случайный ключ авторизации.
     */
    public function generateAuthKey(): void
    {
        $this->auth_key = Yii::$app->security->generateRandomString();
    }
}
