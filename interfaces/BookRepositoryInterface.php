<?php
declare(strict_types=1);

namespace app\interfaces;

use app\models\Book;

/**
 * Контракт репозитория книг.
 */
interface BookRepositoryInterface
{
    /**
     * Возвращает все книги с авторами (жадная загрузка).
     *
     * @return Book[] список книг
     */
    public function findAll(): array;

    /**
     * Находит книгу по ID.
     *
     * @param int $id ID книги
     * @return ?Book книга или null
     */
    public function findById(int $id): ?Book;

    /**
     * Сохраняет книгу и переставляет связи с авторами из $book->author_ids.
     *
     * @param Book $book модель книги
     * @return bool true — сохранено; false — ошибка валидации
     */
    public function saveWithAuthors(Book $book): bool;

    /**
     * Удаляет книгу по ID (связи удаляются каскадно).
     *
     * @param int $id ID книги
     * @return bool true — удалена
     */
    public function delete(int $id): bool;
}
