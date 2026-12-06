<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Media;
use App\Entity\Product;
use App\Entity\User;
use App\Form\MediaType;
use App\Repository\MediaRepository;
use App\Repository\ProductRepository;
use App\Security\MediaVoter;
use App\Service\MediaStorage;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class MediaController extends AbstractController
{
    #[Route('/products/{id}/media', name: 'app_media_upload', requirements: ['id' => '[1-9][0-9]*'], methods: ['POST'])]
    #[IsGranted('ROLE_MANAGER')]
    public function upload(
        int $id,
        Request $request,
        ProductRepository $products,
        MediaStorage $mediaStorage,
        LoggerInterface $logger,
    ): Response {
        $product = $products->find($id);
        if (!$product instanceof Product) {
            throw $this->createNotFoundException('Товар не найден.');
        }

        $form = $this->createForm(MediaType::class, null, [
            'action' => $this->generateUrl('app_media_upload', ['id' => $id]),
            'method' => 'POST',
            'csrf_token_id' => 'media_upload_' . $id,
        ]);
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            if ($request->getPreferredFormat() === 'json' || $request->isXmlHttpRequest()) {
                return new JsonResponse([
                    'type' => 'about:blank', 'title' => 'Ошибка проверки файла', 'status' => 422,
                    'detail' => 'Файл не прошёл проверку формы.',
                    'errors' => $this->formErrors($form),
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $this->addFlash('error', 'Файл не прошёл проверку. Разрешены JPEG, PNG и WebP размером не более 5 MB.');
            return $this->redirectToRoute('app_product_index');
        }

        $file = $form->get('file')->getData();
        if (!$file instanceof \Symfony\Component\HttpFoundation\File\UploadedFile) {
            return new JsonResponse([
                'type' => 'about:blank', 'title' => 'Файл не передан', 'status' => 400,
                'detail' => 'Выберите изображение для загрузки.', 'errors' => [],
            ], Response::HTTP_BAD_REQUEST);
        }

        $user = $this->getUser();
        try {
            $media = $mediaStorage->store($file, $product, $user instanceof User ? $user : null);
        } catch (\InvalidArgumentException $exception) {
            return new JsonResponse([
                'type' => 'about:blank', 'title' => 'Файл отклонён', 'status' => 422,
                'detail' => $exception->getMessage(), 'errors' => [],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\Throwable $exception) {
            $logger->error('Ошибка сохранения media-файла.', ['exception' => $exception]);
            return new JsonResponse([
                'type' => 'about:blank', 'title' => 'Ошибка сохранения', 'status' => 500,
                'detail' => 'Не удалось сохранить изображение. Проверьте журнал сервера.', 'errors' => [],
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        if ($request->getPreferredFormat() === 'json' || $request->isXmlHttpRequest()) {
            return new JsonResponse([
                'data' => [
                    'id' => $media->getId(),
                    'originalName' => $media->getOriginalName(),
                    'mimeType' => $media->getMimeType(),
                    'size' => $media->getSize(),
                    'width' => $media->getWidth(),
                    'height' => $media->getHeight(),
                    'checksum' => $media->getChecksum(),
                ],
            ], Response::HTTP_CREATED, ['Location' => $this->generateUrl('app_media_show', ['id' => $media->getId()])]);
        }

        $this->addFlash('success', sprintf('Изображение «%s» сохранено.', $media->getOriginalName()));
        return $this->redirectToRoute('app_product_index');
    }

    #[Route('/media/{id}', name: 'app_media_show', requirements: ['id' => '[1-9][0-9]*'], methods: ['GET'])]
    #[IsGranted('ROLE_SALES')]
    public function show(int $id, MediaRepository $mediaRepository, MediaStorage $mediaStorage): Response
    {
        $media = $mediaRepository->find($id);
        if (!$media instanceof Media) {
            throw $this->createNotFoundException('Медиафайл не найден.');
        }

        return $this->streamMedia($media, $media->getStorageKey(), $mediaStorage);
    }

    #[Route('/media/{id}/thumbnail', name: 'app_media_thumbnail', requirements: ['id' => '[1-9][0-9]*'], methods: ['GET'])]
    #[IsGranted('ROLE_SALES')]
    public function thumbnail(int $id, MediaRepository $mediaRepository, MediaStorage $mediaStorage): Response
    {
        $media = $mediaRepository->find($id);
        if (!$media instanceof Media) {
            throw $this->createNotFoundException('Медиафайл не найден.');
        }

        return $this->streamMedia($media, $media->getThumbnailStorageKey(), $mediaStorage);
    }

    #[Route('/media/{id}', name: 'app_media_delete', requirements: ['id' => '[1-9][0-9]*'], methods: ['DELETE'])]
    #[IsGranted('ROLE_SALES')]
    public function delete(
        int $id,
        Request $request,
        MediaRepository $mediaRepository,
        MediaStorage $mediaStorage,
        LoggerInterface $logger,
    ): Response {
        $media = $mediaRepository->find($id);
        if (!$media instanceof Media) {
            throw $this->createNotFoundException('Медиафайл не найден.');
        }
        $this->denyAccessUnlessGranted(MediaVoter::DELETE, $media);
        if (!$this->isCsrfTokenValid('media_delete_' . $id, (string) $request->headers->get('X-CSRF-Token', ''))) {
            return new JsonResponse([
                'type' => 'about:blank', 'title' => 'Доступ запрещён', 'status' => 403,
                'detail' => 'Недействительный или отсутствующий CSRF-токен.', 'errors' => [],
            ], Response::HTTP_FORBIDDEN);
        }

        try {
            $mediaStorage->delete($media);
        } catch (\Throwable $exception) {
            $logger->error('Ошибка удаления media-файла.', ['media_id' => $id, 'exception' => $exception]);
            return new JsonResponse([
                'type' => 'about:blank', 'title' => 'Ошибка удаления', 'status' => 500,
                'detail' => 'Не удалось удалить изображение. Проверьте журнал сервера.', 'errors' => [],
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    private function streamMedia(Media $media, string $storageKey, MediaStorage $mediaStorage): Response
    {
        try {
            $stream = $mediaStorage->readStream($storageKey);
        } catch (\Throwable) {
            throw $this->createNotFoundException('Файл отсутствует в хранилище.');
        }
        if (!is_resource($stream)) {
            throw $this->createNotFoundException('Файл отсутствует в хранилище.');
        }

        $response = new StreamedResponse(static function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        });
        $response->headers->set('Content-Type', $media->getMimeType());
        $response->headers->set('Content-Disposition', 'inline; filename="' . basename($storageKey) . '"');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    /** @return list<array{field:string,message:string}> */
    private function formErrors(\Symfony\Component\Form\FormInterface $form): array
    {
        $errors = [];
        foreach ($form->getErrors(true) as $error) {
            $errors[] = ['field' => $error->getOrigin()?->getName() ?? 'file', 'message' => $error->getMessage()];
        }
        return $errors;
    }
}
