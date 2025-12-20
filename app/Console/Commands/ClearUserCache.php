<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ClearUserCache extends Command
{
    protected $signature = 'cache:clear-users {id?}';
    protected $description = 'Clear user cache (all users or specific user by ID)';

    public function handle(): int
    {
        $userId = $this->argument('id');

        if ($userId) {
            Cache::forget("users:{$userId}");
            Cache::forget("users:{$userId}:invoices");
            $this->info("Cache cleared for user ID: {$userId}");
        } else {
            Cache::tags(['users'])->flush();
            $this->info('All user caches cleared');
        }

        return Command::SUCCESS;
    }
}
