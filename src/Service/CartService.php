<?php

namespace App\Service;


use App\Repository\ProductRepository;
use Symfony\Component\HttpFoundation\RequestStack;

class CartService
{
    public function __construct(private readonly RequestStack $requests, private readonly ProductRepository $productRepository)
    {

    }

    public function add(int $id): void
    {
        $cart = $this->requests->getSession()->get('cart', []);
        $cart[$id] = ($cart[$id] ?? 0) + 1;
        $this->requests->getSession()->set('cart', $cart);
    }

    public function getDetailedItems(): array
    {
        $items = $this->requests->getSession()->get('cart', []);
        $detailedItems = [];
        foreach ($items as $productId => $quantity) {
            $product = $this->productRepository->find($productId);
            $subtotal = $product->getPrice() * $quantity;
            $detailedItems[] = [
                'product' => $product,
                'quantity' => $quantity,
                'subtotal' => $subtotal,
            ];
        }
        return $detailedItems;
    }

    public function getTotal(): float
    {
        return array_sum(array_column($this->getDetailedItems(), 'subtotal'));
    }

    public function getCount(): int
    {
        return array_sum($this->requests->getSession()->get('cart', []));
    }

    public function update(int $id, int $quantity): void
    {
        $cart = $this->requests->getSession()->get('cart', []);

        if ($quantity <= 0) {
            unset($cart[$id]);
        } else {
            $cart[$id] = $quantity;
        }
        $this->requests->getSession()->set('cart', $cart);
    }

    public function remove(int $id): void
    {
        $cart = $this->requests->getSession()->get('cart', []);
        unset($cart[$id]);
        $this->requests->getSession()->set('cart', $cart);
    }
}
