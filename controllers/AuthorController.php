<?php
declare(strict_types=1);

namespace app\controllers;

use Yii;
use app\models\Author;
use app\interfaces\AuthorRepositoryInterface;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;

/**
 * Контроллер управления авторами (CRUD).
 *
 * Прокладочный AuthorService удалён: контроллер работает с репозиторием напрямую.
 */
class AuthorController extends Controller
{
    private AuthorRepositoryInterface $authorRepo;

    /**
     * Внедрение зависимости через конструктор.
     *
     * @param string $id ID контроллера
     * @param \yii\base\Module $module модуль
     * @param AuthorRepositoryInterface $authorRepo репозиторий авторов
     * @param array $config конфигурация
     */
    public function __construct($id, $module, AuthorRepositoryInterface $authorRepo, $config = [])
    {
        $this->authorRepo = $authorRepo;
        parent::__construct($id, $module, $config);
    }

    /**
     * Поведения: доступ и ограничение HTTP-глаголов.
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
     * Список авторов.
     *
     * @return string отрендеренная страница
     */
    public function actionIndex(): string
    {
        return $this->render('index', ['authors' => $this->authorRepo->findAll()]);
    }

    /**
     * Просмотр автора и его книг.
     *
     * @param int $id ID автора
     * @return string отрендеренная страница
     * @throws NotFoundHttpException если автор не найден
     */
    public function actionView(int $id): string
    {
        $author = $this->authorRepo->findById($id);
        if (!$author) {
            throw new NotFoundHttpException('Автор не найден.');
        }
        return $this->render('view', ['author' => $author]);
    }

    /**
     * Создание автора.
     *
     * @return string|Response страница формы или редирект после успеха
     */
    public function actionCreate()
    {
        $model = new Author();
        if ($model->load(Yii::$app->request->post()) && $this->authorRepo->save($model)) {
            Yii::$app->session->setFlash('success', 'Автор добавлен.');
            return $this->redirect(['index']);
        }
        return $this->render('create', ['model' => $model]);
    }

    /**
     * Редактирование автора.
     *
     * @param int $id ID автора
     * @return string|Response страница формы или редирект после успеха
     * @throws NotFoundHttpException если автор не найден
     */
    public function actionUpdate(int $id)
    {
        $model = $this->authorRepo->findById($id);
        if (!$model) {
            throw new NotFoundHttpException('Автор не найден.');
        }
        if ($model->load(Yii::$app->request->post()) && $this->authorRepo->save($model)) {
            Yii::$app->session->setFlash('success', 'Автор обновлён.');
            return $this->redirect(['view', 'id' => $model->id]);
        }
        return $this->render('update', ['model' => $model]);
    }

    /**
     * Удаление автора (только POST).
     *
     * @param int $id ID автора
     * @return Response редирект на список
     */
    public function actionDelete(int $id): Response
    {
        if ($this->authorRepo->delete($id)) {
            Yii::$app->session->setFlash('success', 'Автор удалён.');
        }
        return $this->redirect(['index']);
    }
}
