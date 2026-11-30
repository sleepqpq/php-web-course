<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Customer;
use App\Form\CustomerDemoType;
use App\Form\CustomerType;
use App\Model\CustomerDemoInput;
use App\Repository\CustomerRepository;
use App\Repository\SalesOrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CustomerController extends AbstractController
{
    #[Route('/customers',name:'app_customer_index',methods:['GET'])]
    public function index(Request $request,CustomerRepository $repository):Response
    {
        $search=$request->query->get('search','');$search=is_string($search)?trim($search):'';$sort=$request->query->get('sort','name');$sort=is_string($sort)&&in_array($sort,['name','email'],true)?$sort:'name';
        return $this->render('customer/index.html.twig',['customers'=>$repository->searchAndSort($search,$sort),'search'=>$search,'sort'=>$sort]);
    }
    #[Route('/customers/new',name:'app_customer_new',methods:['GET','POST'])]
    public function new(Request $request,EntityManagerInterface $em):Response
    {
        $customer=new Customer();$form=$this->createForm(CustomerType::class,$customer);$form->handleRequest($request);
        if($form->isSubmitted()&&$form->isValid()){$em->persist($customer);$em->flush();$this->addFlash('success',sprintf('Сотрудник «%s» добавлен в базу данных.',$customer->getName()));return $this->redirectToRoute('app_customer_show',['id'=>$customer->getId()]);}
        return $this->render('customer/new.html.twig',['form'=>$form->createView()],new Response(status:$form->isSubmitted()?422:200));
    }
    #[Route('/customers/{id}/edit',name:'app_customer_edit',requirements:['id'=>'[1-9][0-9]*'],methods:['GET','POST'])]
    public function edit(int $id,Request $request,CustomerRepository $repository,EntityManagerInterface $em):Response
    {
        $customer=$repository->find($id);if(!$customer instanceof Customer){throw $this->createNotFoundException('Сотрудник не найден.');}$form=$this->createForm(CustomerType::class,$customer);$form->handleRequest($request);
        if($form->isSubmitted()&&$form->isValid()){$em->flush();$this->addFlash('success',sprintf('Данные сотрудника «%s» обновлены.',$customer->getName()));return $this->redirectToRoute('app_customer_show',['id'=>$id]);}
        return $this->render('customer/edit.html.twig',['customer'=>$customer,'form'=>$form->createView()],new Response(status:$form->isSubmitted()?422:200));
    }
    #[Route('/customers/{id}',name:'app_customer_show',requirements:['id'=>'[1-9][0-9]*'],methods:['GET'])]
    public function show(int $id,CustomerRepository $customers,SalesOrderRepository $orders):Response
    {
        $customer=$customers->find($id);if(!$customer instanceof Customer){throw $this->createNotFoundException('Сотрудник не найден.');}
        return $this->render('customer/show.html.twig',['customer'=>$customer,'orders'=>$orders->findByCustomer($customer)]);
    }
    #[Route('/demo/customer-form',name:'app_customer_demo_form',methods:['GET','POST'])]
    public function demoForm(Request $request):Response
    {
        $input=new CustomerDemoInput();$form=$this->createForm(CustomerDemoType::class,$input);$form->handleRequest($request);$validated=null;$status=Response::HTTP_OK;
        if($form->isSubmitted()){if($form->isValid()){$validated=['name'=>$input->name,'email'=>$input->email];}else{$status=Response::HTTP_UNPROCESSABLE_ENTITY;}}
        return $this->render('customer/demo_form.html.twig',['form'=>$form,'validated_data'=>$validated],new Response(status:$status));
    }
}
