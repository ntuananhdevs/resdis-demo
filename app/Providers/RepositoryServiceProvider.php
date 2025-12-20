<?php

namespace App\Providers;

use App\Repositories\UserRepository;
use App\Services\CacheService;
use App\Services\UserService;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CacheService::class);
        $this->app->singleton(UserRepository::class);
        $this->app->singleton(UserService::class);
    }
}
