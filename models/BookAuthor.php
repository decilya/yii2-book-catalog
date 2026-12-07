<?php
declare(strict_types=1);

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Связка книги и автора (промежуточная таблица many-to-many).
 *
 * Отдельная AR-модель нужна, чтобы писать связи через ActiveRecord,
 * а не через сырые createCommand/batchInsert. Составной первичный ключ
 * (book_id, author_id) гарантирует уникальность пары на уровне БД.
 *
 * @property int $book_id ID книги
 * @property int $author_id ID автора
 */
class BookAuthor extends ActiveRecord
{
    /**
     * Имя таблицы связки.
     *
     * @return string имя таблицы с учётом префикса {{%}}
     */
    public static function tableName(): string
    {
        return '{{%book_author}}';
    }

    /**
     * Составной первичный ключ: пара книга-автор уникальна.
     *
     * @return string[] имена колонок ключа
     */
    public static function primaryKey(): array
    {
        return ['book_id', 'author_id'];
    }

    /**
     * Правила валидации связки.
     *
     * @return array[] набор правил Yii
     */
    public function rules(): array
    {
        return [
            [['book_id', 'author_id'], 'required'],
            [['book_id', 'author_id'], 'integer'],
        ];
    }
}
