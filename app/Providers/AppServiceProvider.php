<?php

namespace App\Providers;

use App\Support\WhatsApp\CloudApiWhatsAppGateway;
use App\Support\WhatsApp\FakeWhatsAppGateway;
use App\Support\WhatsApp\WhatsAppGateway;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(WhatsAppGateway::class, fn (): WhatsAppGateway => match ($driver = config('services.whatsapp.driver')) {
            'cloud' => new CloudApiWhatsAppGateway(config('services.whatsapp')),
            'fake' => new FakeWhatsAppGateway(approvesUnknownTemplates: ! $this->app->runningUnitTests()),
            default => throw new InvalidArgumentException("Unsupported WhatsApp driver [{$driver}]."),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRateLimiting();
    }

    /**
     * Limit the accesses to the public charge page per IP address (RN19).
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('public-charge', fn (Request $request): Limit => Limit::perMinute(30)->by((string) $request->ip()));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
