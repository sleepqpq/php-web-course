<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Product;
use App\Form\ProductType;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ProductController extends AbstractController
{
    #[Route('/products', name: 'app_product_index', methods: ['GET'])]
    public function index(ProductRepository $productRepository): Response
    {
        return $this->render('product/index.html.twig', ['products' => $productRepository->findBy([], ['name' => 'ASC'])]);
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
