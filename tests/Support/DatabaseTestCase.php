<?php
declare(strict_types=1);

namespace tests\Support;

use PHPUnit\Framework\TestCase;
use app\models\Author;
use app\models\Book;
use app\models\BookAuthor;
use app\models\Subscription;
use app\repositories\BookRepository;

/**
 * База для интеграционных тестов: чистит каталог перед каждым тестом
 * и даёт фабрики сущностей. Порядок очистки соблюдает внешние ключи.
 */
abstract class DatabaseTestCase extends TestCase
{
    /**
     * Очищает таблицы каталога перед каждым тестом.
     */
    protected function setUp(): void
    {
        parent::setUp();
        Subscription::deleteAll();
        BookAuthor::deleteAll();
        Book::deleteAll();
        Author::deleteAll();
    }

    /**
     * Создаёт автора.
     *
     * @param string $name ФИО автора
     * @return Author сохранённая модель
     */
    protected function createAuthor(string $name): Author
    {
        $author = new Author();
        $author->full_name = $name;
        $author->save();
        return $author;
    }

    /**
     * Создаёт книгу со связями через репозиторий.
     *
     * @param string $title название
     * @param int $year год выпуска
     * @param int[] $authorIds ID авторов
     * @return Book сохранённая модель
     */
    protected function createBook(string $title, int $year, array $authorIds): Book
    {
        $book = new Book();
        $book->title = $title;
        $book->year = $year;
        $book->author_ids = $authorIds;
        (new BookRepository())->saveWithAuthors($book);
        return $book;
    }
}
