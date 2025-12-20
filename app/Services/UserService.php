<?php

namespace App\Services;

use App\Repositories\UserRepository;

class UserService
{
    public function __construct(
        private readonly UserRepository $repository,
        private readonly CacheService $cache
    ) {}

    public function show(int $id): ?array
    {
        static $memoryCache = [];

        if (isset($memoryCache[$id])) {
            return $memoryCache[$id];
        }

        $cacheKey = "users:v3:{$id}";

        $result = $this->cache->remember($cacheKey, function () use ($id) {
            $user = $this->repository->findByIdWithInvoices($id);
            return $user ? $this->formatUser($user) : null;
        }, 3600);

        // Memory cache cho request hiện tại
        $memoryCache[$id] = $result;

        return $result;
    }

    public function getAll(): array
    {
        // Static cache trong memory
        static $allUsersCache = null;
        static $lastCacheTime = null;

        $now = time();

        // Cache trong memory 30 giây
        if ($allUsersCache !== null && ($now - $lastCacheTime) < 30) {
            return $allUsersCache;
        }

        $cacheKey = 'users:v3:all';

        $allUsersCache = $this->cache->remember($cacheKey, function () {
            return $this->repository->getAll();
        }, 3600);

        $lastCacheTime = $now;

        return $allUsersCache;
    }

    private function formatUser($user): array
    {
        return $user->toArray();
    }
}
