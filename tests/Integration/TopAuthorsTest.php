<?php
declare(strict_types=1);

namespace tests\Integration;

use tests\Support\DatabaseTestCase;
use app\repositories\AuthorRepository;

/**
 * Интеграционный тест отчёта ТОП авторов: счёт, сортировка, tie-breaker.
 */
final class TopAuthorsTest extends DatabaseTestCase
{
    /**
     * Отчёт считает книги за год и сортирует по убыванию, при равенстве — по ФИО.
     */
    public function testTopAuthorsCountsAndOrder(): void
    {
        $anna = $this->createAuthor('Анна');
        $boris = $this->createAuthor('Борис');
        $vera = $this->createAuthor('Вера');

        $this->createBook('А1', 2020, [$anna->id]);
        $this->createBook('А2', 2020, [$anna->id]);
        $this->createBook('А3', 2020, [$anna->id]);
        $this->createBook('Б1', 2020, [$boris->id]);
        $this->createBook('Б2', 2020, [$boris->id]);
        $this->createBook('Б3', 2020, [$boris->id]);
        $this->createBook('В1', 2020, [$vera->id]);
        $this->createBook('А4', 2021, [$anna->id]);

        $top = (new AuthorRepository())->getTopAuthorsByYear(2020, 10);

        self::assertCount(3, $top);
        self::assertSame('Анна', $top[0]['full_name']);
        self::assertSame(3, (int)$top[0]['book_count']);
        self::assertSame('Борис', $top[1]['full_name']);
        self::assertSame(3, (int)$top[1]['book_count']);
        self::assertSame('Вера', $top[2]['full_name']);
        self::assertSame(1, (int)$top[2]['book_count']);
    }
}
