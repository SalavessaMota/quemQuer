<?php

use App\Providers\AppServiceProvider;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

afterEach(function () {
    TrustProxies::flushState();
    Request::setTrustedHosts([]);
});

test('every response carries the security headers', function (string $url) {
    $this->get($url)
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()')
        ->assertHeader('Content-Security-Policy', "frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'")
        ->assertHeaderMissing('Strict-Transport-Security');
})->with(['/', '/doacoes', '/pagina-que-nao-existe', '/robots.txt', '/pedidos']);

test('browsers are told to keep to https only in production and over https', function () {
    app()['env'] = 'production';
    $host = parse_url(config('app.url'), PHP_URL_HOST);

    $this->get("http://{$host}/sobre")->assertOk()->assertHeaderMissing('Strict-Transport-Security');
    $this->get("https://{$host}/sobre")->assertOk()->assertHeader('Strict-Transport-Security', 'max-age=31536000');
});

test('in production only the host of the site address is answered', function () {
    app()['env'] = 'production';
    $host = parse_url(config('app.url'), PHP_URL_HOST);

    $this->get("https://{$host}/sobre")->assertOk();
    $this->get("https://sub.{$host}/sobre")->assertOk();
    $this->get('https://evil.example/sobre')->assertStatus(400);
});

test('a stricter policy set by a route is not replaced', function () {
    Route::get('/_test/csp', fn () => response('ok')->header('Content-Security-Policy', "default-src 'none'"));

    $this->get('/_test/csp')->assertHeader('Content-Security-Policy', "default-src 'none'")->assertHeader('X-Frame-Options', 'DENY');
});

test('a trusted proxy cannot change the host used in links', function () {
    Route::get('/_test/host', fn () => ['root' => request()->root(), 'link' => route('password.request')]);

    config(['app.trusted_proxies' => '*']);
    (new AppServiceProvider(app()))->boot();

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
        ->get('http://localhost/_test/host', ['X-Forwarded-Host' => 'evil.example', 'X-Forwarded-Proto' => 'https'])
        ->assertExactJson(['root' => 'https://localhost', 'link' => 'https://localhost/forgot-password']);
});

test('ids that are not numbers or do not fit the column are not found', function (string $url) {
    $this->get($url)->assertNotFound();
})->with(['/doacoes/abc', '/doacoes/5abc', '/doacoes/99999999999999999999']);

test('forwarded headers are believed only from the configured proxies', function (?string $trusted, string $expectedIp, bool $secure) {
    Route::get('/_test/ip', fn () => ['ip' => request()->ip(), 'secure' => request()->secure()]);

    config(['app.trusted_proxies' => $trusted]);
    (new AppServiceProvider(app()))->boot();

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
        ->get('http://localhost/_test/ip', ['X-Forwarded-For' => '203.0.113.9', 'X-Forwarded-Proto' => 'https'])
        ->assertExactJson(['ip' => $expectedIp, 'secure' => $secure]);
})->with([
    'nothing configured' => [null, '10.0.0.1', false],
    'the proxy is listed' => ['192.168.0.1, 10.0.0.1', '203.0.113.9', true],
    'another proxy is listed' => ['192.168.0.1', '10.0.0.1', false],
    'every proxy is trusted' => ['*', '203.0.113.9', true],
]);
