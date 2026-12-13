<?php

declare(strict_types=1);

namespace FloksLV;

use FrnlLV\StateStore;
use Illuminate\Support\ServiceProvider;
use KloksLV\CapabilityRegistry;

final class FloksLVServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            ComponentRegistry::class,
            static fn ($app): ComponentRegistry => new ComponentRegistry(
                $app->make(StateStore::class),
                $app->make(CapabilityRegistry::class)
            )
        );
    }

    public function boot(): void
    {
    }
}
