<?php

namespace App\Controller;

use App\Entity\CartHistory;
use App\Entity\Order;
use App\Repository\CartHistoryRepository;
use App\Repository\OrderRepository;
use App\Service\CartService;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;
use Stripe\Stripe;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class CartController extends AbstractController
{
    #[Route('/cart', name: 'cart_view')]
    public function index(CartService $cartService): Response
    {
        return $this->render('cart/index.html.twig', [
            'items' => $cartService->getDetailedItems(),
            'total' => $cartService->getTotal(),
            'count' => $cartService->getCount(),
        ]);
    }

    #[Route("/cart/add/{id}", name: 'cart_add')]
    public function add(int $id, CartService $cartService): Response
    {
        $cartService->add($id);
        return new JsonResponse(
            [
                'success' => true,
                'message' => 'Product added to cart',
                'count' => $cartService->getCount(),
            ]);
    }

    #[Route("/cart/update/{id}", name: 'cart_update', methods: ['POST'])]
    public function update(int $id, Request $request, CartService $cartService): Response
    {
        $quantity = $request->request->get('quantity');
        $cartService->update($id, $quantity);

        return new JsonResponse([
            'success' => true,
            'message' => 'Product updated successfully',
            'count' => $cartService->getCount(),
            'total' => $cartService->getTotal(),
        ]);

    }

    #[Route("/cart/remove/{id}", name: 'cart_remove')]
    public function remove(int $id, CartService $cartService): Response
    {
        $cartService->remove($id);
        return new JsonResponse([
            'success' => true,
            'message' => 'Product deleted successfully',
            'count' => $cartService->getCount(),
            'total' => $cartService->getTotal(),
        ]);
    }

    #[Route("/cart/checkout", name: 'cart_checkout', methods: ['GET', 'POST'])]
    public function checkout(
        CartService      $cartService,
        SessionInterface $session,
        OrderRepository  $orderRepository,
        Request          $request): Response
    {
        $items = $cartService->getDetailedItems();
        $total = $cartService->getTotal();

        if (empty($items)) {
            $this->addFlash('error', 'There are no items in your cart!');
            return $this->redirectToRoute('cart_view');
        }
        if ($request->isMethod('POST')) {
            $paymentMethod = $request->request->get('payment_method');

            if ($paymentMethod === 'stripe') {
                return $this->redirectToRoute('stripe_checkout');
            }
            if ($paymentMethod === 'paypal') {
                return $this->redirectToRoute('paypal_checkout');
            }
        }

        return $this->render('cart/checkout.html.twig', ['items' => $items, 'total' => $total]);
    }

    #[Route("/cart/stripe/checkout", name: 'stripe_checkout')]
    public function stripeCheckout(CartService $cartService): Response
    {
        $cardItems = $cartService->getDetailedItems();

        if (empty($cardItems)) {
            $this->addFlash('error', 'There are no items in your cart!');
            return $this->redirectToRoute('cart_view');
        }
        /** @var array[] $lineItems */
        $lineItems = [];

        foreach ($cardItems as $item) {
            $lineItems[] = [
                'price_data' => [
                    'currency' => 'USD',
                    'product_data' => [
                        'name' => $item['product']->getName(),
                    ],
                    'unit_amount' => intval($item['product']->getPrice() * 100), //for stripe, price must be in cents
                ],
                'quantity' => $item['quantity'],
            ];
        }
        try {
            Stripe::setApiKey($this->getParameter('stripe_secret_key'));
            $session = Session::create([
                'allowed_payment_method_types' => ['card'],
                'line_items' => $lineItems,
                'mode' => 'payment',
                'success_url' => $this->generateUrl('stripe_success', [], UrlGeneratorInterface::ABSOLUTE_URL),
                'cancel_url' => $this->generateUrl('cart_view', [], UrlGeneratorInterface::ABSOLUTE_URL),
            ]);
            return $this->redirect($session->url, 303);
        } catch (ApiErrorException $e) {
            $this->addFlash('Stripe error', 'Stripe Error: ' . $e->getMessage());
        } catch (\Exception $e) {
            $this->addFlash('General error', 'Stripe Error: ' . $e->getMessage());
        }
        return $this->redirectToRoute('cart_checkout');

    }

    #[Route("stripe/success", name: 'stripe_success')]
    public function stripeSuccess(
        CartService           $cartService,
        SessionInterface      $session,
        OrderRepository       $orderRepository,
        CartHistoryRepository $cartHistoryRepository,
        Security              $security,
        MailerInterface       $mailer
    ): Response
    {
        $items = $cartService->getDetailedItems();
        $total = $cartService->getTotal();
        if (empty($items)) {
            $this->addFlash('error', 'There are no items in your cart!');
            return $this->redirectToRoute('cart_view');
        }

        $orderReference = strtoupper(uniqid('ORD-'));
        $user = $security->getUser();

        $userName = $user && $user->getFullName() ? $user->getFullName() : 'Guest';
        $userEmail = $user && $user->getEmail() ? $user->getEmail() : 'guest@example.com';
        $userAddress = $user && $user->getAddress() ? $user->getAddress() : 'Unknown';

        $order = new Order();
        $order->setUserName($userName)
            ->setUserEmail($userEmail)
            ->setUserAddress($userAddress)
            ->setTotal($total)
            ->setPaymentMethod('stripe')
            ->setPaymentStatus('Paid')
            ->setIsPending(true)
            ->setOrderDate(new \DateTimeImmutable())
            ->setOrderReference($orderReference);

        foreach ($items as $item) {
            $cartHistory = new CartHistory();
            $cartHistory->setProductName($item['product']->getName())
                ->setQuantity($item['quantity'])
                ->setProductPrice($item['product']->getPrice())
                ->setSubTotal($item['subtotal'])
                ->setOrderReference($orderReference)
                ->setOrder($order);

            $cartHistoryRepository->save($cartHistory);
        }

        $orderRepository->saveOrder($order);
        $session->remove('cart');

        $email = (new Email())->from('info@felix-shop.de')
        ->to($userEmail)
        ->subject('Order #' . $orderReference)
        ->html("
            <p>Hi, {$userName},</p>
            <p>Thank you for your purchase! your order reference is <strong>{$orderReference}</strong></p>
            <p>Total: $<strong>{$total}</strong></p>
            <p>We will process and ship your items soon.</p>
            <p>Best regards, <br>Your Store Team</p>
            <p>Felix: +49 157 506 022 32</p>
        ");
        $mailer->send($email);

        return $this->render('cart/confirmation.html.twig', [
            'items' => $items,
            'total' => $total,
            'order' => $order]);
    }

    #[Route("/cart/paypal/checkout", name: 'paypal_checkout')]
    public function paypalCheckout(CartService $cartService): Response
    {
        return new JsonResponse([
            'success' => true,
            'message' => 'Thank you! This payment method is under development.'
            ]);
    }
}
