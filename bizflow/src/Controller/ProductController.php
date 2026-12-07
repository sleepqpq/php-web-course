<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Product;
use App\Form\MediaType;
use App\Form\ProductType;
use App\Repository\MediaRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ProductController extends AbstractController
{
    #[Route('/products', name: 'app_product_index', methods: ['GET'])]
    public function index(ProductRepository $productRepository, MediaRepository $mediaRepository): Response
    {
        $products = $productRepository->findBy([], ['name' => 'ASC']);
        $productIds = array_values(array_filter(array_map(static fn (Product $product): ?int => $product->getId(), $products)));
        $mediaByProduct = [];
        foreach ($mediaRepository->findForProductIds($productIds) as $media) {
            $mediaByProduct[$media->getProduct()->getId()][] = $media;
        }

        $mediaForms = [];
        if ($this->isGranted('ROLE_MANAGER')) {
            foreach ($products as $product) {
                $mediaForms[$product->getId()] = $this->createForm(MediaType::class, null, [
                    'action' => $this->generateUrl('app_media_upload', ['id' => $product->getId()]),
                    'method' => 'POST',
                    'csrf_token_id' => 'media_upload_' . $product->getId(),
                ])->createView();
            }
        }

        return $this->render('product/index.html.twig', [
            'products' => $products,
            'media_by_product' => $mediaByProduct,
            'media_forms' => $mediaForms,
        ]);
    }

    #[Route('/products/new', name: 'app_product_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $product = new Product();
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($product);
            $entityManager->flush();
            $this->addFlash('success', sprintf('Товар «%s» создан.', $product->getName()));
            return $this->redirectToRoute('app_product_index');
        }
        return $this->render('product/new.html.twig', ['form' => $form->createView()], new Response(status: $form->isSubmitted() ? 422 : 200));
    }

    #[Route('/products/{id}/toggle', name: 'app_product_toggle', requirements: ['id' => '[1-9][0-9]*'], methods: ['POST'])]
    public function toggle(int $id, Request $request, ProductRepository $productRepository, EntityManagerInterface $entityManager): Response
    {
        $product = $productRepository->find($id);
        if (!$product instanceof Product) {
            throw $this->createNotFoundException('Товар не найден.');
        }
        if (!$this->isCsrfTokenValid('product_toggle_' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Неверный CSRF-токен.');
        }
        $product->setActive(!$product->isActive());
        $entityManager->flush();
        $this->addFlash('success', $product->isActive() ? 'Товар активирован.' : 'Товар отключён.');
        return $this->redirectToRoute('app_product_index');
    }

    #[Route('/products/{id}/edit', name: 'app_product_edit', requirements: ['id' => '[1-9][0-9]*'], methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request, ProductRepository $productRepository, EntityManagerInterface $entityManager): Response
    {
        $product = $productRepository->find($id);
        if (!$product instanceof Product) {
            throw $this->createNotFoundException('Товар не найден.');
        }
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', sprintf('Товар «%s» обновлён.', $product->getName()));
            return $this->redirectToRoute('app_product_index');
        }
        return $this->render('product/edit.html.twig', ['product' => $product, 'form' => $form->createView()], new Response(status: $form->isSubmitted() ? 422 : 200));
    }
}
