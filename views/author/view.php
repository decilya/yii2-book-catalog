<?php
use yii\helpers\Html;

/** @var app\models\Author $author */

$this->title = $author->full_name;
?>
<h1><?= Html::encode($author->full_name) ?></h1>

<h2>Книги автора</h2>
<?php if (empty($author->books)): ?>
    <p>Книг пока нет.</p>
<?php else: ?>
    <ul>
        <?php foreach ($author->books as $book): ?>
            <li>
                <?= Html::a(Html::encode($book->title), ['book/view', 'id' => $book->id]) ?>
                (<?= (int)$book->year ?>)
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<p><?= Html::a('Редактировать', ['update', 'id' => $author->id], ['class' => 'btn btn-primary']) ?></p>
