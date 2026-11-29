<?php

namespace App\Tests\Unit;

use App\Entity\{CartHistory, Category, Order, Product, User};
use PHPUnit\Framework\TestCase;

final class EntityTest extends TestCase
{
    public function testCatalogFieldsAndCategoryMembership(): void
    {
        $date = new \DateTimeImmutable('2026-01-01');
        $category = (new Category())->setName('Books')->setDescription('Fiction');
        $product = (new Product())->setName('Novel')->setDescription('Paperback')->setPrice(9.5)
            ->setImage('cover.jpg')->setCreatedAt($date)->setUpdatedAt(null);
        self::assertNull($category->getId());
        self::assertNull($product->getId());
        self::assertSame('Books', $category->getName());
        self::assertSame('Fiction', $category->getDescription());
        self::assertSame('Novel', $product->getName());
        self::assertSame('Paperback', $product->getDescription());
        self::assertSame(9.5, $product->getPrice());
        self::assertSame('cover.jpg', $product->getImage());
        self::assertSame($date, $product->getCreatedAt());
        self::assertNull($product->getUpdatedAt());
        $category->addProduct($product)->addProduct($product);
        self::assertCount(1, $category->getProducts());
        self::assertSame($category, $product->getCategory());
        $category->removeProduct($product);
        self::assertCount(0, $category->getProducts());
        self::assertNull($product->getCategory());
    }

    public function testOrderCapturesCustomerPaymentStatusAndPurchasedItem(): void
    {
        $order = (new Order())->setUserName('Sam')->setUserEmail('sam@example.org')
            ->setUserAddress('12 Elm')->setTotal(19.0)->setPaymentMethod('stripe')
            ->setPaymentStatus('Paid')->setOrderReference('ORD-1')->setIsPending(true)
            ->setIsProcessed(false)->setIsShipped(false)->setIsDelivered(false);
        self::assertNull($order->getId());
        self::assertInstanceOf(\DateTimeImmutable::class, $order->getOrderDate());
        self::assertNull($order->setOrderDate(null)->getOrderDate());
        self::assertSame('Sam', $order->getUserName());
        self::assertSame('sam@example.org', $order->getUserEmail());
        self::assertSame('12 Elm', $order->getUserAddress());
        self::assertSame(19.0, $order->getTotal());
        self::assertSame('stripe', $order->getPaymentMethod());
        self::assertSame('Paid', $order->getPaymentStatus());
        self::assertSame('ORD-1', $order->getOrderReference());
        self::assertTrue($order->isPending());
        self::assertFalse($order->isProcessed());
        self::assertFalse($order->isShipped());
        self::assertFalse($order->isDelivered());

        $item = (new CartHistory())->setProductName('Novel')->setProductPrice('9.50')
            ->setQuantity(2)->setSubTotal(19.0)->setOrderReference('ORD-1');
        self::assertNull($item->getId());
        self::assertSame('Novel', $item->getProductName());
        self::assertSame('9.50', $item->getProductPrice());
        self::assertSame(2, $item->getQuantity());
        self::assertSame(19.0, $item->getSubTotal());
        self::assertSame('ORD-1', $item->getOrderReference());
        $order->addCartHistory($item)->addCartHistory($item);
        self::assertCount(1, $order->getCartHistories());
        self::assertSame($order, $item->getOrder());
        $order->removeCartHistory($item);
        self::assertNull($item->getOrder());
        self::assertCount(0, $order->getCartHistories());
    }

    public function testAccountIdentityRolesAndSessionSerialization(): void
    {
        $user = (new User())->setEmail('sam@example.org')->setFullName('Sam')->setAddress('12 Elm')
            ->setRoles(['ROLE_ADMIN', 'ROLE_USER'])->setPassword('example-hash');
        self::assertNull($user->getId());
        self::assertSame('sam@example.org', $user->getEmail());
        self::assertSame($user->getEmail(), $user->getUserIdentifier());
        self::assertSame('Sam', $user->getFullName());
        self::assertSame('12 Elm', $user->getAddress());
        self::assertSame(['ROLE_ADMIN', 'ROLE_USER'], $user->getRoles());
        self::assertFalse($user->isVerified());
        self::assertTrue($user->setIsVerified(true)->isVerified());
        $user->eraseCredentials();
        self::assertSame('example-hash', $user->getPassword());
        self::assertStringNotContainsString('example-hash', serialize($user));
        self::assertContains(hash('crc32c', 'example-hash'), $user->__serialize());
    }
}
