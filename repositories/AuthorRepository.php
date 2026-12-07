<?php
declare(strict_types=1);

namespace app\repositories;

use app\interfaces\AuthorRepositoryInterface;
use app\models\Author;

/**
 * Репозиторий авторов на ActiveRecord.
 */
class AuthorRepository implements AuthorRepositoryInterface
{
    /**
     * Возвращает всех авторов, отсортированных по ФИО.
     *
     * @return Author[] список авторов
     */
    public function findAll(): array
    {
        return Author::find()->orderBy('full_name')->all();
    }

    /**
     * Находит автора по ID.
     *
     * @param int $id ID автора
     * @return ?Author автор или null
     */
    public function findById(int $id): ?Author
    {
        return Author::findOne($id);
    }

    /**
     * Сохраняет автора (создание или обновление).
     *
     * @param Author $author модель автора
     * @return bool true — сохранён; false — ошибка валидации
     */
    public function save(Author $author): bool
    {
        return $author->save();
    }

    /**
     * Удаляет автора по ID.
     *
     * @param int $id ID автора
     * @return bool true — удалён; false — не найден
     */
    public function delete(int $id): bool
    {
        $author = $this->findById($id);
        return $author ? (bool)$author->delete() : false;
    }

    /**
     * Возвращает ТОП-N авторов по числу книг за указанный год.
     *
     * При равном числе книг порядок детерминирован вторичной сортировкой по ФИО.
     * COUNT из PDO MySQL приходит строкой, поэтому book_count:string.
     *
     * @param int $year год выпуска книг
     * @param int $limit размер выборки
     * @return array<array{full_name:string, book_count:string}> строки отчёта
     */
    public function getTopAuthorsByYear(int $year, int $limit = 10): array
    {
        return Author::find()
            ->select(['author.full_name', 'COUNT(book_author.book_id) AS book_count'])
            ->innerJoin('{{%book_author}}', 'author.id = book_author.author_id')
            ->innerJoin('{{%book}}', 'book.id = book_author.book_id AND book.year = :year', [':year' => $year])
            ->groupBy('author.id, author.full_name')
            ->orderBy(['book_count' => SORT_DESC, 'author.full_name' => SORT_ASC])
            ->limit($limit)
            ->asArray()
            ->all();
    }
}
