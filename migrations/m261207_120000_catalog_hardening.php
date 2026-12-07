<?php

use yii\db\Migration;

/**
 * Индекс под отчёт ТОП-10, уникальность подписок и перевод таблиц в utf8mb4.
 *
 * Внимание: уникальный индекс не создастся, если в subscription уже есть дубли
 * (author_id, phone) — сначала почистите их. На свежей БД проблем нет.
 */
class m261207_120000_catalog_hardening extends Migration
{
    /**
     * Применяет изменения схемы.
     */
    public function safeUp()
    {
        $this->createIndex('idx_book_year', '{{%book}}', 'year');
        $this->createIndex('idx_subscription_author_phone', '{{%subscription}}', ['author_id', 'phone'], true);

        foreach (['author', 'book', 'book_author', 'subscription', 'user'] as $table) {
            $this->execute('ALTER TABLE {{%' . $table . '}} CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        }
    }

    /**
     * Откатывает изменения схемы.
     */
    public function safeDown()
    {
        $this->dropIndex('idx_subscription_author_phone', '{{%subscription}}');
        $this->dropIndex('idx_book_year', '{{%book}}');

        foreach (['author', 'book', 'book_author', 'subscription', 'user'] as $table) {
            $this->execute('ALTER TABLE {{%' . $table . '}} CONVERT TO CHARACTER SET utf8 COLLATE utf8_general_ci');
        }
    }
}
