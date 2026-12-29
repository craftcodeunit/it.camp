<?php

namespace App\Service;

use App\Entity\Product;
use App\Repository\ProductRepository;
use Symfony\Component\HttpFoundation\RequestStack;

class Cart
{
    public function __construct(
        private readonly RequestStack $requests,
        private readonly ProductRepository $products,
    ) {
    }

    public function add(int $id): void
    {
        $cart = $this->all();
        $cart[$id] = ($cart[$id] ?? 0) + 1;
        $this->save($cart);
    }

    public function set(int $id, int $qty): void
    {
        $cart = $this->all();
        if ($qty < 1) {
            unset($cart[$id]);
        } else {
            $cart[$id] = $qty;
        }
        $this->save($cart);
    }

    public function count(): int
    {
        return array_sum($this->all());
    }

    public function clear(): void
    {
        $this->save([]);
    }

    /** @return list<array{product: Product, qty: int, sum: int}> */
    public function lines(): array
    {
        $lines = [];
        foreach ($this->all() as $id => $qty) {
            $product = $this->products->find($id);
            if (!$product) {
                continue;
            }
            $lines[] = [
                'product' => $product,
                'qty' => $qty,
                'sum' => $product->getPrice() * $qty,
            ];
        }

        return $lines;
    }

    public function total(): int
    {
        return array_sum(array_column($this->lines(), 'sum'));
    }

    /** @return array<int, int> */
    private function all(): array
    {
        return $this->requests->getSession()->get('cart', []);
    }

    /** @param array<int, int> $cart */
    private function save(array $cart): void
    {
        $this->requests->getSession()->set('cart', $cart);
    }
}
