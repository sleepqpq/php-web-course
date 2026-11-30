<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\SalesOrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class OrderController extends AbstractController
{
    #[Route('/orders',name:'app_order_index',methods:['GET'])]
    public function index(Request $request,SalesOrderRepository $repository):Response
    {
        $raw=$request->query->get('status');$status=is_string($raw)&&in_array($raw,['new','confirmed','paid','shipped','completed','cancelled'],true)?$raw:null;
        $page=$request->query->getInt('page',1);$pagination=$repository->findPaginatedByStatus($status,$page,10);
        return $this->render('order/index.html.twig',['pagination'=>$pagination,'selected_status'=>$status??'','statuses'=>['new'=>'Новая','confirmed'=>'Подтверждена','paid'=>'Оплачена','shipped'=>'Передана в работу','completed'=>'Завершена','cancelled'=>'Отменена']]);
    }
    #[Route('/orders/{id}',name:'app_order_show',requirements:['id'=>'[1-9][0-9]*'],methods:['GET'])]
    public function show(int $id,SalesOrderRepository $repository):Response
    {
        $order=$repository->findWithItems($id);if($order===null){throw $this->createNotFoundException('Заявка не найдена.');}return $this->render('order/show.html.twig',['order'=>$order]);
    }
}
