<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    private function probe(): void
    {
        // Ruta solo de prueba: no se incorpora a las rutas públicas del proyecto.
        Route::get('/proxy-test', fn (Request $request) => ['secure' => $request->isSecure()]);
    }

    public function test_local_requests_do_not_trust_forwarded_https_by_default(): void
    {
        $this->probe();
        config(['trustedproxy.proxies' => []]);
        $this->getJson('/proxy-test', ['X-Forwarded-Proto' => 'https'])->assertOk()->assertJsonPath('secure', false);
    }

    public function test_render_proxy_can_report_https_when_explicitly_trusted(): void
    {
        $this->probe();
        config(['trustedproxy.proxies' => '*']);
        $this->getJson('/proxy-test', ['X-Forwarded-Proto' => 'https'])->assertOk()->assertJsonPath('secure', true);
    }
}
