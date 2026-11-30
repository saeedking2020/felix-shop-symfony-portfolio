<?php

use App\Entity\{CartHistory, Category, Order, Product, User};
use App\Kernel;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__, 2).'/vendor/autoload.php';
(new Dotenv())->bootEnv(dirname(__DIR__, 2).'/.env');
$kernel = new Kernel('e2e', true);
$kernel->boot();
$em = $kernel->getContainer()->get('doctrine')->getManager();
$params = $em->getConnection()->getParams();
if ($params['driver'] !== 'pdo_sqlite' || file_exists($params['path'])) {
    throw new RuntimeException('Browser tests require a new SQLite file.');
}
(new SchemaTool($em))->createSchema($em->getMetadataFactory()->getAllMetadata());
$uploads = getenv('E2E_UPLOADS').'/product_images';
mkdir($uploads, 0700, true);
file_put_contents($uploads.'/atlas.svg', <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="900" height="1200" viewBox="0 0 900 1200">
  <defs><linearGradient id="sky" x2="0" y2="1"><stop stop-color="#dfedf0"/><stop offset="1" stop-color="#a7c7c3"/></linearGradient></defs>
  <rect width="900" height="1200" fill="#f3ead9"/><rect x="70" y="55" width="760" height="1090" rx="24" fill="url(#sky)"/>
  <circle cx="650" cy="285" r="115" fill="#f8dca0"/>
  <path d="M70 690 270 490l125 116 165-206 270 290v455H70Z" fill="#617a66"/>
  <path d="m70 790 230-180 170 150 175-130 185 170v345H70Z" fill="#344c42"/>
  <path d="M150 850c150-65 270-55 400 0s180 48 250 14" fill="none" stroke="#f3ead9" stroke-width="9" opacity=".8"/>
  <text x="450" y="1010" text-anchor="middle" fill="#fff8e9" font-family="Georgia,serif" font-size="68" letter-spacing="12">ATLAS</text>
  <text x="450" y="1070" text-anchor="middle" fill="#fff8e9" font-family="Arial,sans-serif" font-size="22" letter-spacing="7">A WORLD OF STORIES</text>
</svg>
SVG);
file_put_contents($uploads.'/compass.svg', <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="900" height="1200" viewBox="0 0 900 1200">
  <rect width="900" height="1200" fill="#e7e2d4"/><rect x="70" y="55" width="760" height="1090" rx="24" fill="#c6d6c6"/>
  <path d="M70 730 245 535l135 120 175-245 275 310v370H70Z" fill="#778c67"/>
  <path d="m70 845 245-130 190 96 190-147 205 152v274H70Z" fill="#4d6656"/>
  <circle cx="450" cy="410" r="175" fill="#f0eadc" stroke="#334e48" stroke-width="18"/>
  <circle cx="450" cy="410" r="132" fill="none" stroke="#9e684c" stroke-width="8"/>
  <path d="m450 284 47 126-47 127-47-127Z" fill="#a75b43"/>
  <path d="m450 536-47-126 47-126 47 126Z" fill="#365b60"/>
  <text x="450" y="1010" text-anchor="middle" fill="#fff8e9" font-family="Georgia,serif" font-size="65" letter-spacing="10">COMPASS</text>
  <text x="450" y="1070" text-anchor="middle" fill="#fff8e9" font-family="Arial,sans-serif" font-size="22" letter-spacing="6">FIND YOUR WAY</text>
</svg>
SVG);

foreach ([['Books', 'Paper Atlas', 12.5, 'atlas.svg'], ['Tools', 'Compass', 7.0, 'compass.svg']] as [$section, $title, $price, $image]) {
    $category = (new Category())->setName($section)->setDescription($section);
    $product = (new Product())->setName($title)->setDescription('Explore with '.$title)
        ->setPrice($price)->setCategory($category)->setCreatedAt(new DateTimeImmutable())->setImage($image);
    $em->persist($category);
    $em->persist($product);
}
foreach (['admin', 'customer', 'staff'] as $name) {
    $user = (new User())->setEmail($name.'@example.org')->setFullName(ucfirst($name))
        ->setPassword(password_hash('browser-password', PASSWORD_DEFAULT))
        ->setRoles([$name === 'admin' ? 'ROLE_ADMIN' : 'ROLE_USER'])->setIsVerified(true);
    $em->persist($user);
}
foreach (['chromium', 'firefox', 'webkit'] as $browser) {
    $reference = 'BROWSER-'.strtoupper($browser);
    $order = (new Order())->setOrderReference($reference)->setUserEmail('customer@example.org')
        ->setUserName('Customer')->setUserAddress('12 Elm')->setTotal(25)->setPaymentMethod('stripe')
        ->setPaymentStatus('Paid')->setIsPending(true);
    $item = (new CartHistory())->setOrder($order)->setOrderReference($reference)->setProductName('Paper Atlas')
        ->setProductPrice('12.50')->setQuantity(2)->setSubTotal(25);
    $em->persist($order);
    $em->persist($item);
}
$em->flush();
