<?php

namespace App\Controller;

use App\Entity\OrderItem;
use App\Entity\Product;
use App\Entity\ShopOrder;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;

class CartController extends AbstractController
{
    #[Route('/cart', name: 'cart_index')]
    public function index(SessionInterface $session, ProductRepository $productRepository): Response
    {
        $cart = $session->get('cart', []);
        $cartData = [];
        $totalPrice = 0;

        foreach ($cart as $id => $quantity) {
            $product = $productRepository->find($id);
            if ($product) {
                $cartData[] = [
                    'product' => $product,
                    'quantity' => $quantity
                ];
                $totalPrice += $product->getPrice() * $quantity;
            }
        }

        return $this->render('cart/index.html.twig', [
            'items' => $cartData,
            'total' => $totalPrice
        ]);
    }

    #[Route('/cart/add/{id}', name: 'cart_add')]
    public function add(int $id, SessionInterface $session): Response
    {
        $cart = $session->get('cart', []);
        if (!empty($cart[$id])) {
            $cart[$id]++;
        } else {
            $cart[$id] = 1;
        }
        $session->set('cart', $cart);

        // Возвращаемся туда, откуда пришли (чтобы не кидало всегда в корзину)
        return $this->redirect($_SERVER['HTTP_REFERER']);
    }

    #[Route('/cart/remove/{id}', name: 'cart_remove')]
    public function remove(int $id, SessionInterface $session): Response
    {
        $cart = $session->get('cart', []);
        if (!empty($cart[$id])) {
            unset($cart[$id]);
        }
        $session->set('cart', $cart);
        return $this->redirectToRoute('cart_index');
    }

    // --- НОВЫЙ МЕТОД: ОФОРМЛЕНИЕ ЗАКАЗА ---
    #[Route('/cart/checkout', name: 'cart_checkout')]
    public function checkout(SessionInterface $session, EntityManagerInterface $entityManager, ProductRepository $productRepository): Response
    {
        // 1. Проверяем, вошел ли пользователь
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        // 2. Получаем корзину
        $cart = $session->get('cart', []);

        // Если корзина пустая - нечего оформлять
        if (empty($cart)) {
            return $this->redirectToRoute('cart_index');
        }

        // 3. Создаем сам ЗАКАЗ
        $order = new ShopOrder();
        $order->setUser($user);
        $order->setCreatedAt(new \DateTimeImmutable());
        $order->setStatus('NEW'); // Статус "Новый"

        $totalPrice = 0;

        // 4. Перебираем товары и добавляем их в заказ
        foreach ($cart as $id => $quantity) {
            $product = $productRepository->find($id);

            if ($product) {
                $orderItem = new OrderItem();
                $orderItem->setProduct($product);
                $orderItem->setQuantity($quantity);

                // Связываем позицию с заказом
                $order->addItem($orderItem);

                // Готовим к сохранению
                $entityManager->persist($orderItem);

                $totalPrice += $product->getPrice() * $quantity;
            }
        }

        $order->setTotalPrice($totalPrice);

        // 5. Сохраняем заказ в базу данных
        $entityManager->persist($order);
        $entityManager->flush();

        // 6. Очищаем корзину
        $session->remove('cart');

        // 7. Перенаправляем на страницу успеха
        return $this->redirectToRoute('cart_success');
    }

    #[Route('/cart/success', name: 'cart_success')]
    public function success(): Response
    {
        return $this->render('cart/success.html.twig');
    }
}