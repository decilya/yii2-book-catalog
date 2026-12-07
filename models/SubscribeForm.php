<?php
declare(strict_types=1);

namespace app\models;

use yii\base\Model;

/**
 * Форма подписки гостя на новые книги автора.
 *
 * Вся валидация входных данных подписки живёт здесь, а не в контроллере:
 * контроллер только вызывает validate() и читает атрибуты. Свойства не
 * типизированы жёстко, чтобы load() не падал с TypeError на "грязном" POST
 * (например, author_id строкой или массивом) — такие случаи отсекают правила.
 *
 * @property int|string|null $author_id ID выбранного автора
 * @property string|null $phone Номер телефона подписчика
 */
class SubscribeForm extends Model
{
    /** @var int|string|null */
    public $author_id;

    /** @var string|null */
    public $phone;

    /**
     * Правила валидации формы подписки.
     *
     * @return array[] набор правил Yii
     */
    public function rules(): array
    {
        return [
            [['author_id', 'phone'], 'required'],
            [['author_id'], 'integer'],
            [['author_id'], 'exist', 'targetClass' => Author::class, 'targetAttribute' => ['author_id' => 'id'], 'message' => 'Автор не найден'],
            [['phone'], 'string', 'max' => 20],
            [['phone'], 'match', 'pattern' => '/^\+?[0-9\s\-]{10,20}$/', 'message' => 'Неверный формат телефона'],
        ];
    }

    /**
     * Человекочитаемые подписи полей формы.
     *
     * @return array<string, string> атрибут => подпись
     */
    public function attributeLabels(): array
    {
        return [
            'author_id' => 'Автор',
            'phone' => 'Номер телефона',
        ];
    }
}
