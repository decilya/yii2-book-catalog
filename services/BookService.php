<?php
declare(strict_types=1);

namespace app\services;

use app\interfaces\BookRepositoryInterface;
use app\interfaces\AuthorRepositoryInterface;
use app\interfaces\SubscriptionRepositoryInterface;
use app\models\Book;
use Yii;
use yii\web\UploadedFile;

/**
 * Сервис управления книгами: запись, обложки, уведомление подписчиков.
 *
 * Stateless: всё состояние живёт в переданных моделях. Прокладочные
 * getAll/getOne удалены — чтение идёт напрямую через репозиторий.
 */
class BookService
{
    private BookRepositoryInterface $bookRepo;
    private AuthorRepositoryInterface $authorRepo;
    private SubscriptionRepositoryInterface $subRepo;
    private SmsService $smsService;

    /**
     * Внедрение зависимостей через конструктор (без property promotion).
     *
     * @param BookRepositoryInterface $bookRepo репозиторий книг
     * @param AuthorRepositoryInterface $authorRepo репозиторий авторов
     * @param SubscriptionRepositoryInterface $subRepo репозиторий подписок
     * @param SmsService $smsService сервис отправки SMS
     */
    public function __construct(
        BookRepositoryInterface $bookRepo,
        AuthorRepositoryInterface $authorRepo,
        SubscriptionRepositoryInterface $subRepo,
        SmsService $smsService
    ) {
        $this->bookRepo = $bookRepo;
        $this->authorRepo = $authorRepo;
        $this->subRepo = $subRepo;
        $this->smsService = $smsService;
    }

    /**
     * Создаёт книгу вместе со связями и обложкой.
     *
     * Порядок операций подобран так, чтобы не оставлять сирот:
     * файл пишется до записи в БД, а при неудачном сохранении — компенсируется
     * удалением. Список авторов берётся из провалидированного $book->author_ids.
     *
     * @param Book $book провалидированная модель книги
     * @param ?UploadedFile $photo загруженная обложка, если была
     * @return bool true — книга сохранена; false — ошибка валидации при сохранении
     */
    public function createBook(Book $book, ?UploadedFile $photo = null): bool
    {
        if ($photo !== null && !$photo->getHasError()) {
            $book->photo = $this->uploadPhoto($photo);
        }

        if (!$this->bookRepo->saveWithAuthors($book)) {
            // Компенсация: запись в БД не прошла — убираем уже записанный файл.
            if ($book->photo !== null) {
                $this->deletePhoto($book->photo);
                $book->photo = null;
            }
            return false;
        }

        $this->notifySubscribers($book->author_ids, $book->title);
        return true;
    }

    /**
     * Обновляет книгу и связи; старая обложка удаляется только после коммита.
     *
     * @param Book $book провалидированная модель книги
     * @param ?UploadedFile $photo новая обложка, если была загружена
     * @return bool true — книга обновлена; false — ошибка валидации при сохранении
     */
    public function updateBook(Book $book, ?UploadedFile $photo = null): bool
    {
        $oldPhoto = $book->getOldAttribute('photo');

        if ($photo !== null && !$photo->getHasError()) {
            $book->photo = $this->uploadPhoto($photo);
        }

        if (!$this->bookRepo->saveWithAuthors($book)) {
            // Откатываем файл к старому состоянию, если новый уже успел записаться.
            if ($book->photo !== $oldPhoto) {
                $this->deletePhoto((string)$book->photo);
                $book->photo = $oldPhoto;
            }
            return false;
        }

        if ($oldPhoto !== null && $oldPhoto !== $book->photo) {
            $this->deletePhoto($oldPhoto);
        }

        return true;
    }

    /**
     * Удаляет книгу; файл обложки стирается только после успешного удаления записи.
     *
     * @param int $id ID книги
     * @return bool true — книга удалена; false — книга не найдена или не удалена
     */
    public function deleteBook(int $id): bool
    {
        $book = $this->bookRepo->findById($id);
        if ($book === null) {
            return false;
        }
        if (!$this->bookRepo->delete($id)) {
            return false;
        }
        if ($book->photo !== null) {
            $this->deletePhoto($book->photo);
        }
        return true;
    }

    /**
     * Сохраняет обложку, проверяя РЕАЛЬНЫЙ MIME-тип содержимого, а не клиентский заголовок.
     *
     * $file->type и $file->extension приходят из $_FILES и подделываются одним
     * заголовком, поэтому опираемся на finfo по содержимому временного файла,
     * а расширение выбираем из белого списка по обнаруженному MIME.
     *
     * @param UploadedFile $file загруженный файл
     * @return string относительный URL сохранённого файла
     * @throws \RuntimeException если файл не является допустимым изображением или не сохранён
     */
    private function uploadPhoto(UploadedFile $file): string
    {
        $extensionByMime = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
        ];

        $detectedMime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->tempName);
        if (!isset($extensionByMime[$detectedMime])) {
            throw new \RuntimeException('Недопустимый тип файла. Разрешены только JPG, PNG, GIF.');
        }
        if ($file->size > 5242880) {
            throw new \RuntimeException('Файл слишком большой. Максимальный размер: 5 МБ.');
        }

        $dir = Yii::getAlias('@webroot/uploads/books');
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Не удалось создать каталог обложек.');
        }

        $filename = Yii::$app->security->generateRandomString(16) . '.' . $extensionByMime[$detectedMime];
        if (!$file->saveAs($dir . '/' . $filename)) {
            throw new \RuntimeException('Не удалось сохранить файл на сервере.');
        }

        return '/uploads/books/' . $filename;
    }

    /**
     * Удаляет файл обложки с диска.
     *
     * @param string $path относительный URL файла
     */
    private function deletePhoto(string $path): void
    {
        $fullPath = Yii::getAlias('@webroot') . $path;
        if (is_file($fullPath)) {
            unlink($fullPath);
        }
    }

    /**
     * Уведомляет подписчиков каждого автора книги.
     *
     * Ошибка шлюза логируется и не отменяет сохранение книги: внешний сервис
     * не должен ронять основную бизнес-операцию.
     *
     * @param int[] $authorIds ID авторов книги
     * @param string $bookTitle название книги для текста SMS
     */
    private function notifySubscribers(array $authorIds, string $bookTitle): void
    {
        foreach ($authorIds as $authorId) {
            $author = $this->authorRepo->findById((int)$authorId);
            if ($author === null) {
                continue;
            }
            $message = "Новая книга '{$bookTitle}' от автора {$author->full_name} добавлена в каталог!";
            foreach ($this->subRepo->getPhonesByAuthorId((int)$authorId) as $phone) {
                try {
                    $this->smsService->send($phone, $message);
                } catch (\Exception $e) {
                    Yii::error("Не удалось отправить SMS на {$phone}: " . $e->getMessage(), 'sms');
                }
            }
        }
    }
}
