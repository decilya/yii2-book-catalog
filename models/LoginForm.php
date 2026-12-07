<?php
declare(strict_types=1);

namespace app\models;

use Yii;
use yii\base\Model;

/**
 * Форма входа в систему.
 *
 * @property string $username имя пользователя
 * @property string $password пароль
 * @property bool $rememberMe запомнить сессию
 */
class LoginForm extends Model
{
    public string $username = '';
    public string $password = '';
    public bool $rememberMe = true;

    /** @var ?User кешированный пользователь (null — ещё не искали или не найден) */
    private ?User $_user = null;

    /**
     * Правила валидации формы входа.
     *
     * @return array[] набор правил Yii
     */
    public function rules(): array
    {
        return [
            [['username', 'password'], 'required'],
            ['rememberMe', 'boolean'],
            ['password', 'validatePassword'],
        ];
    }

    /**
     * Инлайн-валидатор пароля.
     *
     * Yii передаёт в инлайн-валидатор до четырёх аргументов; лишние для
     * пользовательского метода безопасны. $params допускает null, потому
     * что InlineValidator по умолчанию передаёт params=null.
     *
     * @param string $attribute имя валидируемого атрибута
     * @param ?array $params параметры правила
     */
    public function validatePassword(string $attribute, ?array $params = null): void
    {
        if (!$this->hasErrors()) {
            $user = $this->getUser();
            if (!$user || !$user->validatePassword($this->password)) {
                $this->addError($attribute, 'Неверное имя пользователя или пароль.');
            }
        }
    }

    /**
     * Выполняет вход после успешной валидации.
     *
     * @return bool true — вход выполнен
     */
    public function login(): bool
    {
        if ($this->validate()) {
            return Yii::$app->user->login($this->getUser(), $this->rememberMe ? 3600 * 24 * 30 : 0);
        }
        return false;
    }

    /**
     * Возвращает пользователя по имени (с кешированием на время запроса).
     *
     * @return ?User найденный пользователь или null
     */
    public function getUser(): ?User
    {
        if ($this->_user === null) {
            $this->_user = User::findByUsername($this->username);
        }
        return $this->_user;
    }
}
