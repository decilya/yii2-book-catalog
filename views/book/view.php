<?php
use yii\helpers\Html;

/** @var app\models\Book $book */

$this->title = $book->title;
?>
<h1><?= Html::encode($book->title) ?></h1>
<p><strong>Год:</strong> <?= (int)$book->year ?></p>
<p><strong>ISBN:</strong> <?= Html::encode($book->isbn) ?></p>
<p><strong>Описание:</strong> <?= Html::encode($book->description) ?></p>
<p><strong>Авторы:</strong>
    <?php
    $names = array_map(fn($a) => Html::encode($a->full_name), $book->authors);
    echo implode(', ', $names);
    ?>
</p>
<?php if ($book->photo): ?>
    <p><img src="<?= Html::encode($book->photo) ?>" alt="Обложка" style="max-width:200px;"></p>
<?php endif; ?>
<p><?= Html::a('Редактировать', ['update', 'id' => $book->id], ['class' => 'btn btn-primary']) ?></p>
