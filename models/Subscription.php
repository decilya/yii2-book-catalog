<?php
declare(strict_types=1);

namespace app\models;

use yii\db\ActiveRecord;
use yii\db\ActiveQuery;
use yii\behaviors\TimestampBehavior;

/**
 * Модель подписки на уведомления о новых книгах автора.
 *
 * Номер телефона нормализуется (убираются пробелы и дефисы), а пара
 * (author_id, phone) защищена составным unique-правилом и уникальным
 * индексом в БД — это закрывает гонку "проверил-потом-вставил".
 *
 * @property int $id
 * @property int $author_id
 * @property string $phone
 * @property int $created_at
 * @property int $updated_at
 * @property Author $author
 */
class Subscription extends ActiveRecord
{
    /**
     * Имя таблицы подписок.
     *
     * @return string имя таблицы с учётом префикса {{%}}
     */
    public static function tableName(): string
    {
        return '{{%subscription}}';
    }

    /**
     * Поведения модели: автоматические метки времени.
     *
     * @return array<string, mixed> конфигурация поведений
     */
    public function behaviors(): array
    {
        return [TimestampBehavior::class];
    }

    /**
     * Правила валидации подписки.
     *
     * @return array[] набор правил Yii
     */
    public function rules(): array
    {
        return [
            [['author_id', 'phone'], 'required'],
            [['author_id'], 'integer'],
            // Нормализация до проверки формата и уникальности: "+7 911 994-78-71"
            // и "+79119947871" должны считаться одним и тем же номером.
            [['phone'], 'filter', 'filter' => static function ($value) {
                return preg_replace('/[\s\-]/', '', (string)$value);
            }],
            [['phone'], 'string', 'max' => 20],
            [['phone'], 'match', 'pattern' => '/^\+?[0-9]{10,20}$/', 'message' => 'Неверный формат телефона'],
            [['author_id'], 'exist', 'skipOnError' => true, 'targetClass' => Author::class, 'targetAttribute' => ['author_id' => 'id']],
            [['author_id', 'phone'], 'unique', 'targetAttribute' => ['author_id', 'phone'], 'message' => 'Этот номер уже подписан на данного автора'],
        ];
    }

    /**
     * Человекочитаемые подписи атрибутов.
     *
     * @return array<string, string> атрибут => подпись
     */
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'author_id' => 'Автор',
            'phone' => 'Номер телефона',
            'created_at' => 'Создано',
            'updated_at' => 'Обновлено',
        ];
    }

    /**
     * Связь с автором, на которого оформлена подписка.
     *
     * @return ActiveQuery запрос за автором
     */
    public function getAuthor(): ActiveQuery
    {
        return $this->hasOne(Author::class, ['id' => 'author_id']);
    }
}
