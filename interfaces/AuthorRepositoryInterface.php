<?php
declare(strict_types=1);

namespace app\interfaces;

use app\models\Author;

/**
 * Контракт репозитория авторов.
 */
interface AuthorRepositoryInterface
{
    /**
     * Возвращает всех авторов.
     *
     * @return Author[] список авторов
     */
    public function findAll(): array;

    /**
     * Находит автора по ID.
     *
     * @param int $id ID автора
     * @return ?Author автор или null
     */
    public function findById(int $id): ?Author;

    /**
     * Сохраняет автора (создание или обновление).
     *
     * @param Author $author модель автора
     * @return bool true — сохранён
     */
    public function save(Author $author): bool;

    /**
     * Удаляет автора по ID.
     *
     * @param int $id ID автора
     * @return bool true — удалён
     */
    public function delete(int $id): bool;

    /**
     * Возвращает ТОП-N авторов по числу книг за год.
     *
     * @param int $year год выпуска
     * @param int $limit размер выборки
     * @return array<array{full_name:string, book_count:string}> строки отчёта
     */
    public function getTopAuthorsByYear(int $year, int $limit = 10): array;
}
