<?php
declare(strict_types=1);

namespace app\commands;

use yii\console\Controller;
use app\models\Author;

/**
 * Наполнение каталога тестовыми авторами.
 *
 * Идемпотентно: повторный запуск не плодит дублей (проверяем наличие по ФИО).
 */
class SeedController extends Controller
{
    /**
     * Добавляет набор классиков, если их ещё нет.
     *
     * @return int код завершения (0 — успех)
     */
    public function actionAuthors(): int
    {
        $names = ['Лев Толстой', 'Фёдор Достоевский', 'Антон Чехов'];
        foreach ($names as $name) {
            if (Author::find()->where(['full_name' => $name])->exists()) {
                echo "Уже есть: {$name}\n";
                continue;
            }
            $author = new Author();
            $author->full_name = $name;
            if ($author->save()) {
                echo "Добавлен автор: {$name}\n";
            } else {
                echo "Ошибка: {$name}\n";
            }
        }
        return 0;
    }
}
