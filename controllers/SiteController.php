<?php
declare(strict_types=1);

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use app\models\SubscribeForm;
use app\models\LoginForm;
use app\services\SubscriptionService;
use app\interfaces\AuthorRepositoryInterface;
use app\interfaces\SubscriptionRepositoryInterface;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;

/**
 * Основной контроллер сайта: главная, вход/выход, подписка, отчёт, подписки.
 *
 * Зависимости — только интерфейсы и сервис; сырой POST подписки разбирает
 * Form-модель, а не контроллер.
 */
class SiteController extends Controller
{
    private SubscriptionService $subscriptionService;
    private AuthorRepositoryInterface $authorRepo;
    private SubscriptionRepositoryInterface $subRepo;

    /**
     * Внедрение зависимостей через конструктор.
     *
     * @param string $id ID контроллера
     * @param \yii\base\Module $module модуль
     * @param SubscriptionService $subscriptionService сервис подписок
     * @param AuthorRepositoryInterface $authorRepo репозиторий авторов
     * @param SubscriptionRepositoryInterface $subRepo репозиторий подписок
     * @param array $config конфигурация
     */
    public function __construct(
        $id,
        $module,
        SubscriptionService $subscriptionService,
        AuthorRepositoryInterface $authorRepo,
        SubscriptionRepositoryInterface $subRepo,
        $config = []
    ) {
        $this->subscriptionService = $subscriptionService;
        $this->authorRepo = $authorRepo;
        $this->subRepo = $subRepo;
        parent::__construct($id, $module, $config);
    }

    /**
     * Поведения: доступ и ограничение HTTP-глаголов (logout только POST).
     *
     * @return array<string, mixed> конфигурация поведений
     */
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    ['actions' => ['login', 'error', 'subscribe', 'top-authors', 'index'], 'allow' => true],
                    ['actions' => ['logout', 'subscriptions'], 'allow' => true, 'roles' => ['@']],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['logout' => ['post']],
            ],
        ];
    }

    /**
     * Главная страница: перенаправляет на список книг (доступна и гостю).
     *
     * @return Response редирект
     */
    public function actionIndex(): Response
    {
        return $this->redirect(['book/index']);
    }

    /**
     * Вход в систему.
     *
     * @return string|Response страница входа или редирект после успеха
     */
    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->goBack();
        }

        $model->password = '';
        return $this->render('login', ['model' => $model]);
    }

    /**
     * Выход из системы (только POST).
     *
     * @return Response редирект на главную
     */
    public function actionLogout(): Response
    {
        Yii::$app->user->logout();
        return $this->goHome();
    }

    /**
     * Подписка на уведомления о новых книгах автора.
     *
     * @return string|Response страница формы или refresh после POST
     */
    public function actionSubscribe()
    {
        $form = new SubscribeForm();

        if ($form->load(Yii::$app->request->post())) {
            if ($form->validate() && $this->subscriptionService->subscribe((int)$form->author_id, (string)$form->phone)) {
                Yii::$app->session->setFlash('success', 'Вы успешно подписались.');
            } elseif ($form->hasErrors()) {
                Yii::$app->session->setFlash('error', implode(' ', $form->getFirstErrors()));
            } else {
                Yii::$app->session->setFlash('error', 'Не удалось сохранить подписку.');
            }
            return $this->refresh();
        }

        return $this->render('subscribe', [
            'form' => $form,
            'authors' => $this->authorRepo->findAll(),
        ]);
    }

    /**
     * Отчёт ТОП-10 авторов за указанный год.
     *
     * @param ?int $year год (null — предыдущий год)
     * @return string отрендеренная страница
     */
    public function actionTopAuthors(?int $year = null): string
    {
        $year = $year ?? ((int)date('Y') - 1);
        return $this->render('top-authors', [
            'top' => $this->authorRepo->getTopAuthorsByYear($year, 10),
            'year' => $year,
        ]);
    }

    /**
     * Обработчик ошибок.
     *
     * ErrorHandler запускает errorAction без параметров, поэтому имя и сообщение
     * передаём во вьюху сами — иначе $name/$message остались бы неопределёнными.
     *
     * @return string отрендеренная страница ошибки
     */
    public function actionError(): string
    {
        $exception = Yii::$app->errorHandler->exception;
        if ($exception !== null) {
            $name = ($exception instanceof \yii\base\Exception || $exception instanceof \yii\base\ErrorException)
                ? $exception->getName()
                : 'Exception';
            return $this->render('error', [
                'exception' => $exception,
                'name' => $name,
                'message' => $exception->getMessage(),
            ]);
        }
        return '';
    }

    /**
     * Просмотр всех подписок (только для авторизованных).
     *
     * @return string отрендеренная страница
     */
    public function actionSubscriptions(): string
    {
        return $this->render('subscriptions', [
            'subscriptions' => $this->subRepo->findAllWithAuthors(),
        ]);
    }
}
