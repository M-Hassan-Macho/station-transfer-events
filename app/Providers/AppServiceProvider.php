<?php

namespace App\Providers;

use App\Domain\Repositories\TransferEventRepositoryInterface;
use App\Infrastructure\Repositories\EloquentTransferEventRepository;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            TransferEventRepositoryInterface::class,
            EloquentTransferEventRepository::class,
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        JsonResource::withoutWrapping();
    }
}
