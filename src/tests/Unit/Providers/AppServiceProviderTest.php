<?php

namespace Tests\Unit\Providers;

use App\Providers\AppServiceProvider;
use Tests\TestCase;

class AppServiceProviderTest extends TestCase
{
    public function test_forces_https_scheme_in_production(): void
    {
        $this->app['env'] = 'production';
        config(['app.url' => 'http://cube.example.com']);

        (new AppServiceProvider($this->app))->boot();

        $this->assertStringStartsWith('https://', url('/'));
        $this->assertStringStartsWith('https://', route('index'));
    }

    public function test_does_not_force_https_outside_production(): void
    {
        config(['app.url' => 'http://cube.example.com']);

        (new AppServiceProvider($this->app))->boot();

        $this->assertSame('testing', $this->app->environment());
        $this->assertStringStartsWith('http://', url('/'));
    }
}
