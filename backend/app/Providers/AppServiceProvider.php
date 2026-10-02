<?php

namespace App\Providers;

use App\Printers\Bambu\BambuReportClient;
use App\Printers\Bambu\MqttBambuReportClient;
use App\Services\SettingsService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Uma instância por requisição: os parâmetros de custo são lidos
        // do banco uma única vez e reaproveitados por todos os Resources.
        $this->app->scoped(SettingsService::class);

        // MQTT real da Bambu; os testes trocam por um cliente falso.
        $this->app->bind(BambuReportClient::class, MqttBambuReportClient::class);
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        RateLimiter::for('login', function (Request $request) {
            $email = mb_strtolower((string) $request->input('email'));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });
    }
}
