<?php

namespace App\Tests\Integration;

use App\DataFixtures\{AppFixtures, UserFixture};
use App\Entity\{CartHistory, Category, Order, Product, User};
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ShopTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private Product $book;
    private Category $category;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->client->disableReboot();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        self::assertTrue($this->em->getConnection()->getParams()['memory'] ?? false);
        (new SchemaTool($this->em))->createSchema($this->em->getMetadataFactory()->getAllMetadata());
        (new AppFixtures())->load($this->em);
        (new UserFixture())->load($this->em);
        $this->category = (new Category())->setName('Books')->setDescription('Books for sale');
        $this->book = (new Product())->setName('Paper Atlas')->setDescription('Travel guide')
            ->setPrice(12.5)->setImage('phpunit-'.bin2hex(random_bytes(12)).'.jpg')->setCategory($this->category)
            ->setCreatedAt(new \DateTimeImmutable());
        $this->em->persist($this->category);
        $this->em->persist($this->book);
        $this->em->flush();
    }

    private function account(string $name): User
    {
        return $this->em->getRepository(User::class)->findOneBy(['email' => $name.'@example.org']);
    }

    private function page(string $url, string $text): void
    {
        $this->client->request('GET', $url);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', $text);
    }

    public function testStorefrontSearchAndProductDetails(): void
    {
        $this->page('/?q=Atlas&category='.$this->category->getId(), 'Paper Atlas');
        $this->client->request('GET', '/?q=Missing');
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('Paper Atlas', $this->client->getResponse()->getContent());
        $this->page('/user/product/'.$this->book->getId(), 'Travel guide');
    }

    public function testAccountsAndSignedVerificationEmail(): void
    {
        $this->client->request('GET', '/login');
        self::assertSelectorExists('input[name="_username"]');
        $crawler = $this->client->request('GET', '/register');
        $form = $crawler->filter('form[name="registration_form"]')->form([
            'registration_form[email]' => 'new@example.org',
            'registration_form[plainPassword]' => 'example-pass',
            'registration_form[agreeTerms]' => true,
        ]);
        $this->client->submit($form, [], ['HTTP_ORIGIN' => 'http://localhost']);
        self::assertResponseRedirects('/');
        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertEmailAddressContains($email, 'to', 'new@example.org');
        $url = (new \Symfony\Component\DomCrawler\Crawler($email->getHtmlBody()))
            ->selectLink('Confirm my Email')->link()->getUri();
        $user = $this->account('new');
        self::assertTrue(password_verify('example-pass', $user->getPassword()));
        $this->client->loginUser($user);
        $this->client->request('GET', $url);
        self::assertResponseRedirects('/register');
        self::assertTrue($this->account('new')->isVerified());
    }

    public function testCustomerDashboardTrackingAndInvoice(): void
    {
        $user = $this->account('user');
        $this->client->loginUser($user);
        $order = $this->saveOrder($user);
        $this->page('/customer', 'Dashboard');
        $this->page('/my-orders', 'ORD-TEST');
        $this->page('/track-order/ORD-TEST', 'Paper Atlas');
        $this->page('/generate-invoice/ORD-TEST', 'Invoice');
        $this->client->request('GET', '/edit');
        self::assertSelectorExists('input[name="profile[fullName]"]');
        self::assertSame(12.5, $order->getTotal());
    }

    private function saveOrder(User $user): Order
    {
        $order = (new Order())->setUserName('Customer')->setUserEmail($user->getEmail())
            ->setUserAddress('12 Elm')->setTotal(12.5)->setPaymentMethod('stripe')
            ->setPaymentStatus('Paid')->setOrderReference('ORD-TEST');
        $this->em->getRepository(Order::class)->saveOrder($order);
        $line = (new CartHistory())->setProductName('Paper Atlas')->setQuantity(1)
            ->setProductPrice('12.50')->setSubTotal(12.5)->setOrderReference('ORD-TEST')->setOrder($order);
        $this->em->getRepository(CartHistory::class)->save($line);
        $this->em->clear();
        $loaded = $this->em->getRepository(Order::class)->findOrderWithHistory('ORD-TEST');
        self::assertSame('Paper Atlas', $loaded->getCartHistories()->first()->getProductName());
        return $loaded;
    }

    public function testAdminCatalogOrderAndUserManagement(): void
    {
        $admin = $this->account('admin');
        $this->client->loginUser($admin);
        $order = $this->saveOrder($admin);
        $productId = $this->book->getId();
        $categoryId = $this->category->getId();
        $this->page('/admin', 'Dashboard');
        $this->page('/admin/orders', 'ORD-TEST');
        $this->page('/admin/orders/ORD-TEST', 'ORD-TEST');
        $this->client->request('POST', '/admin/orders/update', ['statuses' => [$order->getId() => ['shipped' => 'on']]]);
        self::assertResponseRedirects('/admin/orders');
        self::assertTrue($this->em->find(Order::class, $order->getId())->isShipped());
        $this->page('/admin/users', 'admin@example.org');
        $this->client->request('GET', '/admin/users/edit/'.$admin->getId());
        self::assertSelectorExists('form[name="user_role"]');
        $this->page('/admin/category', 'Books');
        $this->page('/admin/category/'.$categoryId, 'Books');
        $this->page('/admin/view/products', 'Paper Atlas');
        $this->page('/admin/product/show/'.$productId, 'Paper Atlas');
        foreach (['/admin/add/category', '/admin/category/'.$categoryId.'/edit'] as $url) {
            $this->client->request('GET', $url);
            self::assertSelectorExists('input[name="category[name]"]');
        }
        foreach (['/admin/add/products', '/admin/edit/product/'.$productId] as $url) {
            $this->client->request('GET', $url);
            self::assertSelectorExists('input[name="product[image]"]');
        }
        $this->client->request('POST', '/admin/delete/product/'.$productId);
        self::assertResponseRedirects('/admin/view/products');
        self::assertNull($this->em->find(Product::class, $productId));
        $this->client->request('POST', '/admin/category/'.$categoryId.'/delete');
        self::assertResponseRedirects('/admin/category');
        self::assertNull($this->em->find(Category::class, $categoryId));
    }

    private function submitForm(string $url, string $name, array $values): void
    {
        $crawler = $this->client->request('GET', $url);
        $form = $crawler->filter('form[name="'.$name.'"]')->form($values);
        $this->client->submit($form, [], ['HTTP_ORIGIN' => 'http://localhost']);
    }

    public function testAdminCreatesAndEditsCatalogWithUploadedImages(): void
    {
        $this->client->loginUser($this->account('admin'));
        $root = sys_get_temp_dir().'/felix-catalog-'.bin2hex(random_bytes(8));
        mkdir($root);
        $uploads = new \App\Service\UploaderHelper($root, new \Symfony\Component\String\Slugger\AsciiSlugger('en'));
        self::getContainer()->set(\App\Service\UploaderHelper::class, $uploads);
        try {
            $this->submitForm('/admin/add/category', 'category', [
                'category[name]' => 'Maps', 'category[description]' => 'City maps',
            ]);
            self::assertResponseRedirects('/admin/category');
            $category = $this->em->getRepository(Category::class)->findOneBy(['name' => 'Maps']);
            $this->submitForm('/admin/category/'.$category->getId().'/edit', 'category', ['category[name]' => 'Guides']);
            self::assertResponseRedirects('/admin/category');
            self::assertSame('Guides', $this->em->find(Category::class, $category->getId())->getName());

            // A one-pixel GIF lets the real file constraint inspect the upload.
            $image = $root.'/map.gif';
            file_put_contents($image, base64_decode('R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw=='));
            $this->submitForm('/admin/add/products', 'product', [
                'product[name]' => 'City map', 'product[description]' => 'Fold-out map',
                'product[price]' => '4.50', 'product[category]' => $category->getId(), 'product[image]' => $image,
            ]);
            self::assertResponseRedirects('/admin/view/products');
            $product = $this->em->getRepository(Product::class)->findOneBy(['name' => 'City map']);
            $original = $uploads->getTargetDirectory().'/'.$product->getImage();
            self::assertFileExists($original);
            $this->submitForm('/admin/edit/product/'.$product->getId(), 'product', [
                'product[name]' => 'Updated map', 'product[image]' => $image,
            ]);
            self::assertResponseRedirects('/admin/view/products');
            $updated = $this->em->find(Product::class, $product->getId());
            self::assertSame('Updated map', $updated->getName());
            self::assertNotNull($updated->getUpdatedAt());
            self::assertFileDoesNotExist($original);
            self::assertFileExists($uploads->getTargetDirectory().'/'.$updated->getImage());
        } finally {
            (new \Symfony\Component\Filesystem\Filesystem())->remove($root);
        }
    }

    public function testProfileChangesAndRoleAssignmentsPersist(): void
    {
        $user = $this->account('user');
        $this->client->loginUser($user);
        $this->submitForm('/edit', 'profile', ['profile[fullName]' => 'Ada', 'profile[address]' => '12 Elm']);
        self::assertResponseRedirects('/edit');
        self::assertSame('Ada', $this->account('user')->getFullName());
        $this->client->loginUser($this->account('admin'));
        $this->submitForm('/admin/users/edit/'.$user->getId(), 'user_role', ['user_role[roles]' => ['ROLE_USER', 'ROLE_ADMIN']]);
        self::assertResponseRedirects('/admin/users');
        self::assertContains('ROLE_ADMIN', $this->account('user')->getRoles());
    }

    public function testEmptyCartAndPaymentRoutes(): void
    {
        $this->page('/cart', 'Your Cart');
        foreach (['/cart/checkout', '/cart/stripe/checkout', '/stripe/success'] as $url) {
            $this->client->request('GET', $url);
            self::assertResponseRedirects('/cart');
        }
        $this->client->request('GET', '/cart/paypal/checkout');
        self::assertStringContainsString('under development', $this->client->getResponse()->getContent());
    }

    public function testHostedCheckoutUsesCartPricesAndSavesOrderConfirmation(): void
    {
        $id = $this->book->getId();
        $this->client->request('POST', '/cart/add/'.$id);
        $this->client->request('POST', '/cart/update/'.$id, ['quantity' => 2]);
        $this->client->request('POST', '/cart/checkout', ['payment_method' => 'stripe']);
        self::assertResponseRedirects('/cart/stripe/checkout');

        $http = $this->createMock(\Stripe\HttpClient\ClientInterface::class);
        $http->expects(self::once())->method('request')->willReturnCallback(
            function ($method, $url, $headers, $params): array {
                self::assertSame('post', $method);
                self::assertStringEndsWith('/checkout/sessions', $url);
                $line = $params['line_items'][0];
                self::assertSame(2, $line['quantity']);
                self::assertSame(1250, $line['price_data']['unit_amount']);
                self::assertSame('Paper Atlas', $line['price_data']['product_data']['name']);
                return ['{"id":"cs_example","object":"checkout.session","url":"https://checkout.example/session"}', 200, []];
            }
        );
        \Stripe\ApiRequestor::setHttpClient($http);
        $previousKey = \Stripe\Stripe::getApiKey();
        try {
            $this->client->request('GET', '/cart/stripe/checkout');
            self::assertResponseRedirects('https://checkout.example/session', 303);
        } finally {
            \Stripe\ApiRequestor::setHttpClient(null);
            \Stripe\Stripe::setApiKey($previousKey);
        }

        $this->page('/stripe/success', 'Order Confirmed');
        self::assertEmailCount(1);
        $this->em->clear();
        $order = $this->em->getRepository(Order::class)->findOneBy(['userEmail' => 'guest@example.com']);
        self::assertNotNull($order);
        self::assertSame(25.0, $order->getTotal());
        self::assertSame(2, $order->getCartHistories()->first()->getQuantity());
        $this->client->request('GET', '/cart/checkout');
        self::assertResponseRedirects('/cart');
    }

    public function testPasswordUpgradeIsPersisted(): void
    {
        $user = $this->account('user');
        $this->em->getRepository(User::class)->upgradePassword($user, 'replacement-hash');
        $this->em->clear();
        self::assertSame('replacement-hash', $this->account('user')->getPassword());
    }
}
