<?php
use yii\helpers\Html;
use yii\helpers\ArrayHelper;
use yii\widgets\ActiveForm;

/** @var app\models\SubscribeForm $form */
/** @var app\models\Author[] $authors */

$this->title = 'Подписка на автора';
?>
<h2>Подписка на новые книги автора</h2>

<?php $activeForm = ActiveForm::begin(); ?>
<?= $activeForm->field($form, 'author_id')->dropDownList(
    ArrayHelper::map($authors, 'id', 'full_name'),
    ['prompt' => '-- выберите --']
) ?>
<?= $activeForm->field($form, 'phone')->textInput(['placeholder' => '+79119947871']) ?>
<div class="form-group">
    <?= Html::submitButton('Подписаться', ['class' => 'btn btn-primary']) ?>
</div>
<?php ActiveForm::end(); ?>
