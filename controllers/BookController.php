<?php
declare(strict_types=1);

namespace app\controllers;

use Yii;
use app\models\Book;
use app\models\Author;
use app\interfaces\BookRepositoryInterface;
use app\services\BookService;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\UploadedFile;
use yii\helpers\ArrayHelper;

/**
 * Контроллер управления книгами.
 *
 * Чтение — через репозиторий, запись — через сервис. Удаление только по POST
 * (VerbFilter), чтобы GET-запрос или CSRF-картинка не удаляли книгу.
 */
class BookController extends Controller
{
    private BookRepositoryInterface $bookRepo;
    private BookService $bookService;

    /**
     * Внедрение зависимостей через конструктор.
     *
     * @param string $id ID контроллера
     * @param \yii\base\Module $module модуль
     * @param BookRepositoryInterface $bookRepo репозиторий книг
     * @param BookService $bookService сервис книг
     * @param array $config конфигурация
     */
    public function __construct($id, $module, BookRepositoryInterface $bookRepo, BookService $bookService, $config = [])
    {
        $this->bookRepo = $bookRepo;
        $this->bookService = $bookService;
        parent::__construct($id, $module, $config);
    }

    /**
     * Поведения: разграничение доступа и ограничение HTTP-глаголов.
     *
     * @return array<string, mixed> конфигурация поведений
     */
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['actions' => ['index', 'view'], 'allow' => true, 'roles' => ['?', '@']],
                    ['actions' => ['create', 'update', 'delete'], 'allow' => true, 'roles' => ['@']],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['delete' => ['post']],
            ],
        ];
    }

    /**
     * Список книг.
     *
     * @return string отрендеренная страница
     */
    public function actionIndex(): string
    {
        return $this->render('index', ['books' => $this->bookRepo->findAll()]);
    }

    /**
     * Просмотр книги.
     *
     * @param int $id ID книги
     * @return string отрендеренная страница
     * @throws NotFoundHttpException если книга не найдена
     */
    public function actionView(int $id): string
    {
        $book = $this->bookRepo->findById($id);
        if (!$book) {
            throw new NotFoundHttpException('Книга не найдена.');
        }
        return $this->render('view', ['book' => $book]);
    }

    /**
     * Создание книги.
     *
     * @return string|Response страница формы или редирект после успеха
     */
    public function actionCreate()
    {
        $model = new Book();
        $authors = Author::find()->orderBy('full_name')->all();

        if ($model->load(Yii::$app->request->post())) {
            // Единственный источник правды по авторам — атрибут модели.
            // Отсутствие ключа в POST означает "не выбран ни один чекбокс".
            $model->author_ids = Yii::$app->request->post('Book.author_ids', []);
            $model->photoFile = UploadedFile::getInstance($model, 'photoFile');

            if ($model->validate() && $this->bookService->createBook($model, $model->photoFile)) {
                Yii::$app->session->setFlash('success', 'Книга добавлена. Подписчики уведомлены.');
                return $this->redirect(['index']);
            }
            Yii::$app->session->setFlash('error', implode(' ', $model->getFirstErrors()));
        }

        return $this->render('create', ['model' => $model, 'authors' => $authors]);
    }

    /**
     * Редактирование книги.
     *
     * @param int $id ID книги
     * @return string|Response страница формы или редирект после успеха
     * @throws NotFoundHttpException если книга не найдена
     */
    public function actionUpdate(int $id)
    {
        $model = $this->bookRepo->findById($id);
        if (!$model) {
            throw new NotFoundHttpException('Книга не найдена.');
        }
        $authors = Author::find()->orderBy('full_name')->all();
        $model->author_ids = ArrayHelper::getColumn($model->authors, 'id');

        if ($model->load(Yii::$app->request->post())) {
            // Перезаписываем author_ids из POST: снятие всех чекбоксов должно
            // давать пустой список и падать на required, а не сохранять старые связи.
            $model->author_ids = Yii::$app->request->post('Book.author_ids', []);
            $model->photoFile = UploadedFile::getInstance($model, 'photoFile');

            if ($model->validate() && $this->bookService->updateBook($model, $model->photoFile)) {
                Yii::$app->session->setFlash('success', 'Книга обновлена.');
                return $this->redirect(['view', 'id' => $model->id]);
            }
            Yii::$app->session->setFlash('error', implode(' ', $model->getFirstErrors()));
        }

        return $this->render('update', ['model' => $model, 'authors' => $authors]);
    }

    /**
     * Удаление книги (только POST).
     *
     * @param int $id ID книги
     * @return Response редирект на список
     */
    public function actionDelete(int $id): Response
    {
        if ($this->bookService->deleteBook($id)) {
            Yii::$app->session->setFlash('success', 'Книга удалена.');
        }
        return $this->redirect(['index']);
    }
}
