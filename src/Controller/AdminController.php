<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserRoleType;
use App\Repository\CartHistoryRepository;
use App\Repository\OrderRepository;
use App\Repository\UserRepository;
use Cassandra\Type\UserType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AdminController extends AbstractController
{
    #[Route('/admin', name: 'app_admin')]
    public function index(UserRepository $userRepository, OrderRepository $orderRepository, CartHistoryRepository $cartHistoryRepository): Response
    {
        $totalUsers = $userRepository->count([]);
        $totalOrders = $orderRepository->count([]);
        $totalRevenue = $orderRepository->createQueryBuilder('o')
            ->select('COALESCE(SUM(o.total),0)')
            ->getQuery()
            ->getSingleScalarResult();

        $cartHistories = $cartHistoryRepository->findAll();
        $productStats = [];

        foreach ($cartHistories as $cartHistory) {
            $name = $cartHistory->getProductName();
            $quantity = $cartHistory->getQuantity();

            if (!isset($productStats[$name])) {
                $productStats[$name] = 0;
            }
            $productStats[$name] += $quantity;
        }

        $productLabels = array_keys($productStats);
        $productData = array_values($productStats);

        $orders = $orderRepository->createQueryBuilder('o')
            ->select('SUBSTRING(o.orderDate,1,7) AS month, count(o.id) AS total')
            ->groupBy('month')
            ->orderBy('month', 'ASC')
            ->getQuery()
            ->getResult();

        $monthlyLabels = [];
        $monthlyValues = [];

        foreach ($orders as $row) {
            $monthlyLabels[] = $row['month'];
            $monthlyValues[] = $row['total'];

        }


        return $this->render('admin/index.html.twig', [
            'totalUsers' => $totalUsers,
            'totalOrders' => $totalOrders,
            'totalRevenue' => $totalRevenue,
            'productLabels' => $productLabels,
            'productData' => $productData,
            'monthlyLabels' => $monthlyLabels,
            'monthlyValues' => $monthlyValues,
        ]);
    }

    #[Route("/admin/orders", name: 'app_admin_orders')]
    public function listOrders(OrderRepository $orderRepository): Response
    {
        $orders = $orderRepository->findAll();
        return $this->render('admin/order/orders.html.twig', ['orders' => $orders]);
    }

    #[Route("/admin/orders/update", name: 'app_admin_orders_update')]
    public function updateOrderStatus(
        Request                $request,
        OrderRepository        $orderRepository,
        EntityManagerInterface $entityManager,
    ): Response
    {
        $statuses = $request->request->all('statuses');

        foreach ($statuses as $orderId=>$status) {
        $order = $orderRepository->find($orderId);
        if (!$order) {
            continue;
        }
        $order->setIsPending(isset($status['pending']));
        $order->setIsProcessed(isset($status['processed']));
        $order->setIsShipped(isset($status['shipped']));
        $order->setIsDelivered(isset($status['delivered']));
    }

        $entityManager->flush();

        $this->addFlash('success', 'Order status updated.');

        return $this->redirectToRoute('app_admin_orders');
    }

    #[Route("/admin/orders/{ref}", name: 'app_admin_orders_details')]
    public function viewOrder(string $ref, OrderRepository $orderRepository): Response
    {
        $order = $orderRepository->findOneBy(['orderReference' => $ref]);
        if (!$order) {
            throw $this->createNotFoundException('Order not found');
        }

        return $this->render('admin/order/order_details.html.twig', ['order' => $order]);
    }

    #[Route("/admin/users", name: 'app_admin_users')]
    public function users(EntityManagerInterface $entityManager): Response
    {
        $users = $entityManager->getRepository(User::class)->findAll();
        return $this->render('admin/users/index.html.twig', ['users' => $users]);
    }

    #[Route("/admin/users/edit/{id}", name: 'app_admin_users_edit')]
    public function edit(User $user, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(UserRoleType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'User roles updated.');
            return $this->redirectToRoute('app_admin_users');
        }
        return $this->render('admin/users/edit.html.twig', [
            'user' => $user,
            'form' => $form->createView(),
        ]);

    }
}
