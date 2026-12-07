<?php
declare(strict_types=1);

namespace app\models;

use yii\db\ActiveRecord;
use yii\db\ActiveQuery;
use yii\behaviors\TimestampBehavior;

/**
 * Модель автора книг.
 *
 * @property int $id
 * @property string $full_name
 * @property int $created_at
 * @property int $updated_at
 * @property Book[] $books
 */
class Author extends ActiveRecord
{
    /**
     * Имя таблицы авторов.
     *
     * @return string имя таблицы с учётом префикса {{%}}
     */
    public static function tableName(): string
    {
        return '{{%author}}';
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
     * Правила валидации автора.
     *
     * @return array[] набор правил Yii
     */
    public function rules(): array
    {
        return [
            [['full_name'], 'required'],
            [['full_name'], 'filter', 'filter' => 'trim', 'skipOnEmpty' => true],
            [['full_name'], 'string', 'max' => 255],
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
            'full_name' => 'ФИО',
            'created_at' => 'Создано',
            'updated_at' => 'Обновлено',
        ];
    }

    /**
     * Связь с книгами автора через промежуточную таблицу book_author.
     *
     * @return ActiveQuery запрос за книгами автора
     */
    public function getBooks(): ActiveQuery
    {
        return $this->hasMany(Book::class, ['id' => 'book_id'])
            ->viaTable('{{%book_author}}', ['author_id' => 'id']);
    }
}
