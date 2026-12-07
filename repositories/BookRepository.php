<?php
declare(strict_types=1);

namespace app\repositories;

use app\interfaces\BookRepositoryInterface;
use app\models\Book;
use app\models\BookAuthor;
use Yii;

/**
 * Репозиторий книг на ActiveRecord.
 *
 * Связи пишутся AR-моделью BookAuthor, сырых createCommand/batchInsert нет.
 * Транзакция ведётся вручную; при ошибке БД откатываем и пробрасываем исключение
 * дальше (до ErrorHandler), а не глушим его в bool.
 */
class BookRepository implements BookRepositoryInterface
{
    /**
     * Возвращает все книги с жадной загрузкой авторов, свежие сверху.
     *
     * @return Book[] список книг
     */
    public function findAll(): array
    {
        return Book::find()->with('authors')->orderBy(['id' => SORT_DESC])->all();
    }

    /**
     * Находит книгу по ID.
     *
     * @param int $id ID книги
     * @return ?Book книга или null, если не найдена
     */
    public function findById(int $id): ?Book
    {
        return Book::findOne($id);
    }

    /**
     * Сохраняет книгу и переставляет связи с авторами из $book->author_ids.
     *
     * Ошибка валидации модели — это false (ошибки остаются в $book для формы).
     * Ошибка БД — откат транзакции и проброс исключения.
     *
     * @param Book $book модель книги с заполненным author_ids
     * @return bool true — сохранено; false — ошибка валидации
     * @throws \Throwable при ошибке БД (после отката транзакции)
     */
    public function saveWithAuthors(Book $book): bool
    {
        $tx = Yii::$app->db->beginTransaction();
        try {
            if (!$book->save()) {
                $tx->rollBack();
                return false;
            }

            // Дедуплицируем ID: повторные чекбоксы не должны ломать составной PK.
            $authorIds = array_values(array_unique(array_map('intval', $book->author_ids)));

            BookAuthor::deleteAll(['book_id' => $book->id]);
            foreach ($authorIds as $authorId) {
                $link = new BookAuthor();
                $link->book_id = (int)$book->id;
                $link->author_id = $authorId;
                if (!$link->save()) {
                    throw new \RuntimeException('Не удалось сохранить связь книги и автора: ' . json_encode($link->getErrors(), JSON_UNESCAPED_UNICODE));
                }
            }

            $tx->commit();
            return true;
        } catch (\Throwable $e) {
            $tx->rollBack();
            throw $e;
        }
    }

    /**
     * Удаляет книгу по ID (связи удаляются каскадно на уровне БД).
     *
     * @param int $id ID книги
     * @return bool true — удалена; false — не найдена
     */
    public function delete(int $id): bool
    {
        $book = $this->findById($id);
        return $book ? (bool)$book->delete() : false;
    }
}
