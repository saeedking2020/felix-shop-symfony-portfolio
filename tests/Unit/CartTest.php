<?php

namespace App\Tests\Unit;

use App\Controller\CartController;
use App\Entity\Product;
use App\Repository\ProductRepository;
use App\Service\CartService;
use App\Twig\CartExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class CartTest extends TestCase
{
    public function testQuantityChangesAreReflectedInJsonTwigAndSession(): void
    {
        $product = (new Product())->setPrice(2.5);
        $repository = $this->createStub(ProductRepository::class);
        $repository->method('find')->willReturn($product);
        $session = new Session(new MockArraySessionStorage());
        $requests = new \Symfony\Component\HttpFoundation\RequestStack();
        $request = new Request();
        $request->setSession($session);
        $requests->push($request);
        $cart = new CartService($requests, $repository);
        $controller = new CartController();
        $controller->add(7, $cart);
        $added = $controller->add(7, $cart);
        self::assertSame(2, json_decode($added->getContent(), true)['count']);

        $request = Request::create('/', 'POST', ['quantity' => 3]);
        $updated = $controller->update(7, $request, $cart);
        self::assertSame(7.5, json_decode($updated->getContent(), true)['total']);
        self::assertSame([7 => 3], $session->get('cart'));
        self::assertSame([
            'count' => 3, 'total' => 7.5,
            'items' => [['product' => $product, 'quantity' => 3, 'subtotal' => 7.5]],
        ], (new CartExtension($cart))->getGlobals());
        $removed = $controller->remove(7, $cart);
        self::assertSame(0, json_decode($removed->getContent(), true)['count']);
        $cart->add(8);
        $cart->update(8, 0);
        self::assertSame([], $cart->getDetailedItems());
    }
}
