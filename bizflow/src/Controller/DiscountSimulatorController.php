<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\DiscountSimulatorType;
use App\Model\DiscountSimulatorInput;
use App\Service\ProfitabilityService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_MANAGER')]
final class DiscountSimulatorController extends AbstractController
{
    #[Route('/management/discount-simulator', name: 'app_discount_simulator', methods: ['GET', 'POST'])]
    public function index(Request $request, ProfitabilityService $profitability): Response
    {
        $input = new DiscountSimulatorInput();
        $form = $this->createForm(DiscountSimulatorType::class, $input);
        $form->handleRequest($request);
        $result = null;
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $result = $profitability->simulate(
                    $input->plannedVolume,
                    $profitability->parseMoneyToCents($input->unitPrice),
                    $profitability->parseMoneyToCents($input->unitCost),
                    (float) str_replace(',', '.', $input->discountPercent),
                );
            } catch (\InvalidArgumentException $exception) {
                $form->addError(new \Symfony\Component\Form\FormError($exception->getMessage()));
            }
        }
        return $this->render('management/discount_simulator.html.twig', [
            'form' => $form->createView(),
            'result' => $result,
        ], new Response(status: $form->isSubmitted() && !$form->isValid() ? 422 : 200));
    }
}
