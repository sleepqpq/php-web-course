<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/users')]
final class AdminUserController extends AbstractController
{
    #[Route('', name: 'app_admin_users', methods: ['GET'])]
    public function index(UserRepository $repository): Response
    {
        return $this->render('admin/users/index.html.twig', ['users' => $repository->findAllOrdered()]);
    }

    #[Route('/{id}/toggle', name: 'app_admin_user_toggle', requirements: ['id' => '[1-9][0-9]*'], methods: ['POST'])]
    public function toggle(int $id, Request $request, UserRepository $repository, EntityManagerInterface $entityManager): Response
    {
        $user = $repository->find($id);
        if (!$user instanceof User) {
            throw $this->createNotFoundException('Пользователь не найден.');
        }
        if (!$this->isCsrfTokenValid('toggle_user_' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Неверный CSRF-токен.');
        }
        if ($this->getUser() instanceof User && $this->getUser()->getId() === $user->getId() && $user->isActive()) {
            $this->addFlash('error', 'Нельзя отключить собственную активную учётную запись.');
            return $this->redirectToRoute('app_admin_users');
        }
        $user->setActive(!$user->isActive());
        $entityManager->flush();
        $this->addFlash('success', sprintf('Статус пользователя %s изменён.', $user->getEmail()));
        return $this->redirectToRoute('app_admin_users');
    }

    #[Route('/{id}/delete', name: 'app_admin_user_delete', requirements: ['id' => '[1-9][0-9]*'], methods: ['POST'])]
    public function delete(int $id, Request $request, UserRepository $repository, EntityManagerInterface $entityManager): Response
    {
        $user = $repository->find($id);
        if (!$user instanceof User) {
            throw $this->createNotFoundException('Пользователь не найден.');
        }
        if (!$this->isCsrfTokenValid('delete_user_' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Неверный CSRF-токен.');
        }
        if ($this->getUser() instanceof User && $this->getUser()->getId() === $user->getId()) {
            $this->addFlash('error', 'Нельзя удалить собственную учётную запись.');
            return $this->redirectToRoute('app_admin_users');
        }
        $entityManager->remove($user);
        $entityManager->flush();
        $this->addFlash('success', 'Пользователь удалён. История заявок сохранена, автор создания очищен.');
        return $this->redirectToRoute('app_admin_users');
    }
}
