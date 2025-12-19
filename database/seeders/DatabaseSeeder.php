<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Invoice;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        ini_set('memory_limit', '2G');

        $this->command->info('========================================');
        $this->command->info('Seeding Dataset for Cache Testing');
        $this->command->info('========================================');

        $startTime = microtime(true);

        $this->command->info('Tạo 1,000 users...');
        $userCount = 1000;
        $users = User::factory($userCount)->create();
        $this->command->info("✓ Đã tạo {$userCount} users");

        // Tạo 10,000 invoices (mỗi user có ~10 invoices)
        $this->command->info('Tạo 10,000 invoices...');
        $totalInvoices = 10000;
        $batchSize = 1000;
        $batches = $totalInvoices / $batchSize;

        $this->command->getOutput()->progressStart($batches);

        for ($i = 0; $i < $batches; $i++) {
            Invoice::factory($batchSize)->create([
                'user_id' => fn() => $users->random()->id
            ]);
            $this->command->getOutput()->progressAdvance();
        }

        $this->command->getOutput()->progressFinish();

        $totalTime = round(microtime(true) - $startTime, 2);

        $this->command->info('');
        $this->command->info('========================================');
        $this->command->info('✓ Hoàn thành!');
        $this->command->info("- Users: " . number_format($userCount));
        $this->command->info("- Invoices: " . number_format($totalInvoices));
        $this->command->info("- Trung bình: ~" . ($totalInvoices / $userCount) . " invoices/user");
        $this->command->info("- Thời gian: {$totalTime}s");
        $this->command->info('========================================');
        $this->command->info('');
        $this->command->info('Test cache:');
        $this->command->info('  GET /api/users?page=1&per_page=15');
        $this->command->info('  GET /api/users/1');
    }
}
