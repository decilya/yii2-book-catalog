<?php
declare(strict_types=1);

namespace tests\Integration;

use tests\Support\DatabaseTestCase;
use app\models\Book;
use app\models\BookAuthor;
use app\repositories\BookRepository;

/**
 * Интеграционные тесты книг: ISBN, связи с авторами, дедупликация.
 */
final class BookTest extends DatabaseTestCase
{
    /**
     * Пустой ISBN превращается в NULL, и книг без ISBN может быть несколько.
     * Регрессия на баг "вторая книга без ISBN падает на unique-индексе".
     */
    public function testEmptyIsbnBecomesNullAndAllowsManyBooksWithoutIsbn(): void
    {
        $author = $this->createAuthor('Тестовый автор');
        $repo = new BookRepository();

        $first = new Book();
        $first->title = 'Книга 1';
        $first->year = 2000;
        $first->isbn = '';
        $first->author_ids = [$author->id];
        self::assertTrue($repo->saveWithAuthors($first));
        self::assertNull($first->isbn);

        $second = new Book();
        $second->title = 'Книга 2';
        $second->year = 2001;
        $second->isbn = '';
        $second->author_ids = [$author->id];
        self::assertTrue($repo->saveWithAuthors($second));

        self::assertSame(2, (int)Book::find()->where(['isbn' => null])->count());
    }

    /**
     * Пустой список авторов не проходит валидацию (нельзя снять всех авторов).
     */
    public function testEmptyAuthorIdsFailsValidation(): void
    {
        $author = $this->createAuthor('Автор');
        $book = $this->createBook('Книга', 2000, [$author->id]);

        $book->author_ids = [];
        self::assertFalse($book->validate(['author_ids']));
    }

    /**
     * Сохранение переставляет связи: было два автора, стал один.
     */
    public function testSaveWithAuthorsReplacesLinks(): void
    {
        $a1 = $this->createAuthor('Анна');
        $a2 = $this->createAuthor('Борис');
        $repo = new BookRepository();

        $book = $this->createBook('Книга', 2000, [$a1->id, $a2->id]);
        self::assertSame(2, (int)BookAuthor::find()->where(['book_id' => $book->id])->count());

        $book->author_ids = [$a1->id];
        self::assertTrue($repo->saveWithAuthors($book));
        self::assertSame(1, (int)BookAuthor::find()->where(['book_id' => $book->id])->count());
    }

    /**
     * Повторные ID авторов дедуплицируются и не ломают составной PK.
     */
    public function testDuplicateAuthorIdsAreDeduplicated(): void
    {
        $author = $this->createAuthor('Автор');
        $book = $this->createBook('Книга', 2000, [$author->id, $author->id]);
        self::assertSame(1, (int)BookAuthor::find()->where(['book_id' => $book->id])->count());
    }
}
