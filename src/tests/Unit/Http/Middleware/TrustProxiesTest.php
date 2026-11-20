<?php

namespace Tests\Unit\Http\Middleware;

use App\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use ReflectionProperty;
use Tests\TestCase;

class TrustProxiesTest extends TestCase
{
    private function property(TrustProxies $middleware, string $name): mixed
    {
        return (new ReflectionProperty($middleware, $name))->getValue($middleware);
    }

    public function test_trusts_all_proxies(): void
    {
        $this->assertSame('*', $this->property(new TrustProxies, 'proxies'));
    }

    public function test_uses_forwarded_headers(): void
    {
        $expected = Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO
            | Request::HEADER_X_FORWARDED_AWS_ELB;

        $this->assertSame($expected, $this->property(new TrustProxies, 'headers'));
    }

    public function test_request_through_middleware_respects_forwarded_proto(): void
    {
        $request = Request::create('http://cube.example.com/', 'GET', server: [
            'REMOTE_ADDR' => '10.0.0.1',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_PORT' => '443',
        ]);

        $isSecure = (new TrustProxies)->handle($request, fn (Request $r) => $r->isSecure());

        $this->assertTrue($isSecure);
    }
}
