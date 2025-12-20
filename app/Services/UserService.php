<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;

class UserService
{
    public function __construct(
        private readonly UserRepository $repository,
        private readonly CacheService $cache
    ) {}

    public function show(int $id): ?array
    {
        $cacheKey = "users:{$id}:invoices";

        $cached = $this->cache->remember($cacheKey, function () use ($id) {
            $user = $this->repository->findByIdWithInvoices($id);

            if (!$user) {
                return null;
            }

            // Cache JSON string để tránh serialize/unserialize
            return json_encode($this->formatUser($user), JSON_THROW_ON_ERROR);
        }, 3600);

        return $cached ? json_decode($cached, true, 512, JSON_THROW_ON_ERROR) : null;
    }

    public function getAll(): array
    {
        $cacheKey = "users:all:invoices";

        $cached = $this->cache->remember($cacheKey, function () {
            $users = $this->repository->getAll();

            // Format users với invoices
            $formatted = array_map(function ($user) {
                return [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'created_at' => $user['created_at'],
                    'updated_at' => $user['updated_at'],
                    'invoices' => array_map(function ($invoice) {
                        return [
                            'id' => $invoice['id'],
                            'invoice_number' => $invoice['invoice_number'],
                            'amount' => $invoice['amount'],
                            'status' => $invoice['status'],
                            'invoice_date' => $invoice['invoice_date'],
                        ];
                    }, $user['invoices'] ?? []),
                ];
            }, $users);

            return json_encode($formatted, JSON_THROW_ON_ERROR);
        }, 3600);

        return json_decode($cached, true, 512, JSON_THROW_ON_ERROR);
    }

    public function invalidateCache(int $id): void
    {
        $this->cache->forget("users:{$id}:invoices");
        $this->cache->forget("users:all:invoices");
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'created_at' => $user->created_at->toIso8601String(),
            'invoices' => $user->invoices->map(fn($invoice) => [
                'id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'amount' => $invoice->amount,
                'status' => $invoice->status,
                'invoice_date' => $invoice->invoice_date->toDateString(),
            ])->toArray(),
        ];
    }
}
