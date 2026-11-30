<?php

// Serve the isolated upload directory under the same URL as the shop.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$uploadPrefix = '/uploads/product_images/';
if (str_starts_with($path, $uploadPrefix)) {
    $file = getenv('E2E_UPLOADS').'/product_images/'.basename($path);
    if (!is_file($file)) {
        http_response_code(404);
        return;
    }
    header('Content-Type: '.mime_content_type($file));
    readfile($file);
    return;
}

$public = realpath(__DIR__.'/../../public');
$file = realpath($public.$path);
if ($file && str_starts_with($file, $public.'/') && is_file($file) && !str_ends_with($file, '.php')) {
    return false;
}

if ($path === '/_e2e/hosted-checkout') {
    echo '<a href="/stripe/success">Complete simulated payment</a>';
    return;
}

// Use the same Symfony Runtime bootstrap as public/index.php.
$_SERVER['SCRIPT_FILENAME'] = __FILE__;
require_once dirname(__DIR__, 2).'/vendor/autoload_runtime.php';

// The test server substitutes only the remote Stripe Checkout session creation.
if ($path === '/cart/stripe/checkout') {
    \Stripe\ApiRequestor::setHttpClient(new class implements \Stripe\HttpClient\ClientInterface {
        public function request($method, $url, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null)
        {
            if ($method !== 'post' || parse_url($url, PHP_URL_PATH) !== '/v1/checkout/sessions') {
                throw new LogicException('Unexpected Stripe request in browser test.');
            }
            return [json_encode([
                'id' => 'cs_browser_fixture',
                'object' => 'checkout.session',
                'url' => 'http://127.0.0.1:8791/_e2e/hosted-checkout',
            ], JSON_THROW_ON_ERROR), 200, []];
        }
    });
}

return require $public.'/index.php';
