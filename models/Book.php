<?php
declare(strict_types=1);

namespace app\models;

use yii\db\ActiveRecord;
use yii\db\ActiveQuery;
use yii\behaviors\TimestampBehavior;
use yii\web\UploadedFile;

/**
 * Модель книги каталога.
 *
 * Атрибут $author_ids — единственный источник правды по выбранным авторам:
 * контроллер заполняет его из POST, сервис и репозиторий читают только его.
 * Атрибут $photoFile — загружаемый файл обложки; в БД не хранится, путь
 * к сохранённому файлу пишется в колонку $photo.
 *
 * @property int $id
 * @property string $title
 * @property int $year
 * @property ?string $description
 * @property ?string $isbn
 * @property ?string $photo
 * @property int $created_at
 * @property int $updated_at
 * @property Author[] $authors
 */
class Book extends ActiveRecord
{
    /**
     * ID выбранных авторов для формы и сохранения связей.
     *
     * @var int[]
     */
    public $author_ids = [];

    /**
     * Загруженный файл обложки (не колонка БД).
     *
     * @var ?UploadedFile
     */
    public $photoFile;

    /**
     * Имя таблицы книг.
     *
     * @return string имя таблицы с учётом префикса {{%}}
     */
    public static function tableName(): string
    {
        return '{{%book}}';
    }

    /**
     * Поведения модели: автоматические метки времени создания/обновления.
     *
     * @return array<string, mixed> конфигурация поведений
     */
    public function behaviors(): array
    {
        return [TimestampBehavior::class];
    }

    /**
     * Правила валидации книги.
     *
     * Важные места:
     * - ISBN из формы приходит пустой строкой; default-валидатор превращает
     *   её в NULL ДО unique-проверки. Уникальный индекс MySQL пропускает
     *   несколько NULL, но не несколько пустых строк — без этого вторая
     *   книга без ISBN падала бы на дубликате ключа.
     * - author_ids обязан содержать хотя бы одного реально существующего
     *   автора; each+exist проверяет каждый ID отдельным запросом.
     * - photoFile валидируется как файл по РЕАЛЬНОМУ MIME (checkExtensionByMimeType).
     *
     * @return array[] набор правил Yii
     */
    public function rules(): array
    {
        return [
            [['title', 'year'], 'required', 'message' => 'Поле обязательно для заполнения'],
            [['title'], 'filter', 'filter' => 'trim', 'skipOnEmpty' => true],
            [['year'], 'integer', 'min' => 1000, 'max' => (int)date('Y') + 5, 'message' => 'Введите корректный год'],
            [['description'], 'string'],
            [['title', 'photo'], 'string', 'max' => 255],
            // skipOnEmpty=true: FilterValidator по умолчанию skipOnEmpty=false,
            // и trim(null) на незаполненном ISBN даёт deprecation PHP 8.1+.
            [['isbn'], 'filter', 'filter' => 'trim', 'skipOnEmpty' => true],
            [['isbn'], 'default', 'value' => null],
            [['isbn'], 'string', 'max' => 50],
            [['isbn'], 'unique', 'message' => 'Книга с таким ISBN уже существует'],
            ['author_ids', 'required', 'message' => 'Выберите хотя бы одного автора'],
            ['author_ids', 'each', 'rule' => ['integer']],
            ['author_ids', 'each', 'rule' => ['exist', 'targetClass' => Author::class, 'targetAttribute' => 'id', 'message' => 'Автор не найден']],
            [['photoFile'], 'file', 'skipOnEmpty' => true, 'extensions' => ['jpg', 'jpeg', 'png', 'gif'], 'mimeTypes' => ['image/jpeg', 'image/png', 'image/gif'], 'checkExtensionByMimeType' => true, 'maxSize' => 5242880, 'message' => 'Допустимы только JPG, PNG, GIF до 5 МБ'],
        ];
    }

    /**
     * Человекочитаемые подписи атрибутов.
     *
     * @return array<string, string> атрибут => подпись
     */
    public function attributeLabels(): array
    {
        return [
            'id' => 'ID',
            'title' => 'Название',
            'year' => 'Год выпуска',
            'description' => 'Описание',
            'isbn' => 'ISBN',
            'photo' => 'Фото обложки',
            'photoFile' => 'Фото обложки',
            'author_ids' => 'Авторы',
            'created_at' => 'Создано',
            'updated_at' => 'Обновлено',
        ];
    }

    /**
     * Связь с авторами через промежуточную таблицу book_author.
     *
     * @return ActiveQuery запрос за авторами книги
     */
    public function getAuthors(): ActiveQuery
    {
        return $this->hasMany(Author::class, ['id' => 'author_id'])
            ->viaTable('{{%book_author}}', ['book_id' => 'id']);
    }
}
