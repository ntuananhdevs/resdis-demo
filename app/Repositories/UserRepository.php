<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class UserRepository
{
    public function findById(int $id): ?User
    {
        return User::query()
            ->select(['id', 'name', 'email', 'created_at', 'updated_at'])
            ->find($id);
    }

    public function findByIdWithInvoices(int $id): ?User
    {
        return User::query()
            ->select(['id', 'name', 'email', 'created_at', 'updated_at'])
            ->with(['invoices' => function ($query) {
                $query->select(['id', 'user_id', 'invoice_number', 'amount', 'status', 'invoice_date'])
                    ->orderBy('invoice_date', 'desc')
                    ->limit(10);
            }])
            ->find($id);
    }

    public function getAll(): array
    {
        return User::query()
            ->select(['id', 'name', 'email', 'created_at', 'updated_at'])
            ->with(['invoices' => function ($query) {
                $query->select(['id', 'user_id', 'invoice_number', 'amount', 'status', 'invoice_date'])
                    ->orderBy('invoice_date', 'desc');
            }])
            ->orderBy('id')
            ->get()
            ->toArray();
    }
}
