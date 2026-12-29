<?php

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use App\Service\Cart;
use App\Service\OrderMailer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ShopController extends AbstractController
{
    #[Route('/', name: 'home')]
    #[Route('/', name: 'catalog')]
    public function catalog(Request $request, ProductRepository $products, CategoryRepository $categories, Cart $cart): Response
    {
        $category = $request->query->get('category') ?: null;
        $min = $request->query->get('min');
        $max = $request->query->get('max');
        $sort = (string) $request->query->get('sort', 'default');
        $minPrice = $min !== null && $min !== '' ? (int) $min : null;
        $maxPrice = $max !== null && $max !== '' ? (int) $max : null;
        $mobile = $this->isMobileCatalog($request);
        $perPage = $mobile ? 5 : 15;
        $total = $products->countSearch($category, $minPrice, $maxPrice);

        return $this->render('catalog.html.twig', [
            'products' => $products->search($category, $minPrice, $maxPrice, $sort, $perPage, 0),
            'categories' => $categories->findBy([], ['id' => 'ASC']),
            'category' => $category,
            'min' => $min,
            'max' => $max,
            'sort' => $sort,
            'cart_count' => $cart->count(),
            'total' => $total,
            'per_page' => $perPage,
            'mobile_catalog' => $mobile,
        ]);
    }

    #[Route('/catalog/feed', name: 'catalog_feed')]
    public function catalogFeed(Request $request, ProductRepository $products): Response
    {
        $category = $request->query->get('category') ?: null;
        $min = $request->query->get('min');
        $max = $request->query->get('max');
        $sort = (string) $request->query->get('sort', 'default');
        $offset = max(0, $request->query->getInt('offset', 0));
        $limit = min(15, max(1, $request->query->getInt('limit', 5)));

        return $this->render('catalog_cards.html.twig', [
            'products' => $products->search(
                $category,
                $min !== null && $min !== '' ? (int) $min : null,
                $max !== null && $max !== '' ? (int) $max : null,
                $sort,
                $limit,
                $offset,
            ),
        ]);
    }

    #[Route('/catalog', name: 'catalog_index')]
    public function catalogIndex(Request $request): Response
    {
        return $this->redirectToRoute('catalog', $request->query->all());
    }

    #[Route('/catalog/{slug}', name: 'product')]
    public function product(string $slug, ProductRepository $products, Cart $cart): Response
    {
        $product = $products->findOneBy(['slug' => $slug]);
        if (!$product) {
            throw $this->createNotFoundException();
        }

        return $this->render('product.html.twig', [
            'product' => $product,
            'cart_count' => $cart->count(),
        ]);
    }

    #[Route('/author', name: 'author')]
    public function author(Cart $cart): Response
    {
        return $this->render('author.html.twig', [
            'cart_count' => $cart->count(),
        ]);
    }

    #[Route('/cart', name: 'cart')]
    public function cart(Request $request, Cart $cart): Response
    {
        return $this->renderCart($request, $cart);
    }

    #[Route('/cart/order', name: 'cart_order', methods: ['POST'])]
    public function order(Request $request, Cart $cart, OrderMailer $mailer): Response
    {
        $session = $request->getSession();
        $contact = trim((string) $request->request->get('contact', ''));
        $token = (string) $request->request->get('token', '');
        $honey = trim((string) $request->request->get('company', ''));

        if ($cart->count() < 1) {
            return $this->redirectToRoute('cart');
        }

        if ($honey !== '' || $token === '' || $token !== (string) $session->get('checkout_token')) {
            return $this->renderCart($request, $cart, 'Не получилось отправить заказ. Обновите страницу и попробуйте ещё раз.', $contact);
        }

        if (!$this->isContact($contact)) {
            return $this->renderCart($request, $cart, 'Укажите почту или телефон.', $contact);
        }

        $mailer->send($contact, $cart->lines(), $cart->total());

        $cart->clear();
        $session->remove('checkout_token');
        $session->set('order_thanks', true);

        return $this->redirectToRoute('cart_thanks');
    }

    #[Route('/cart/thanks', name: 'cart_thanks')]
    public function thanks(Request $request, Cart $cart): Response
    {
        if (!$request->getSession()->get('order_thanks')) {
            return $this->redirectToRoute('cart');
        }
        $request->getSession()->remove('order_thanks');

        return $this->render('cart_thanks.html.twig', [
            'cart_count' => $cart->count(),
        ]);
    }

    #[Route('/cart/add/{id}', name: 'cart_add', methods: ['POST'])]
    public function add(int $id, Request $request, Cart $cart, ProductRepository $products): Response
    {
        if ($products->find($id)) {
            $cart->add($id);
        }

        if ($request->isXmlHttpRequest()) {
            return $this->json(['count' => $cart->count()]);
        }

        $referer = (string) $request->headers->get('referer');
        if ($referer !== '' && parse_url($referer, PHP_URL_HOST) === $request->getHost()) {
            return $this->redirect($referer);
        }

        return $this->redirectToRoute('home');
    }

    #[Route('/cart/update/{id}', name: 'cart_update', methods: ['POST'])]
    public function update(int $id, Request $request, Cart $cart): Response
    {
        $cart->set($id, (int) $request->request->get('qty', 1));

        return $this->redirectToRoute('cart');
    }

    private function renderCart(Request $request, Cart $cart, ?string $error = null, string $contact = ''): Response
    {
        $session = $request->getSession();
        $token = (string) $session->get('checkout_token', '');
        if ($token === '') {
            $token = bin2hex(random_bytes(16));
            $session->set('checkout_token', $token);
        }

        return $this->render('cart.html.twig', [
            'lines' => $cart->lines(),
            'total' => $cart->total(),
            'cart_count' => $cart->count(),
            'error' => $error,
            'contact' => $contact,
            'token' => $token,
        ]);
    }

    private function isContact(string $contact): bool
    {
        if ($contact === '' || mb_strlen($contact) > 120) {
            return false;
        }
        if (filter_var($contact, FILTER_VALIDATE_EMAIL)) {
            return true;
        }

        $digits = preg_replace('/\D+/', '', $contact) ?? '';

        return strlen($digits) >= 10 && strlen($digits) <= 15 && (bool) preg_match('/^[+\d\s\-()]+$/', $contact);
    }

    private function isMobileCatalog(Request $request): bool
    {
        $cookie = $request->cookies->get('shop_mobile');
        if ('1' === $cookie) {
            return true;
        }
        if ('0' === $cookie) {
            return false;
        }

        return (bool) preg_match('/Mobile|Android|iPhone|iPod|webOS|Opera Mini/i', (string) $request->headers->get('User-Agent'));
    }
}
