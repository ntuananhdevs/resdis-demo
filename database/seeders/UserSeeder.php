<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('Bắt đầu tạo 1,000,000 users...');

        // Tắt foreign key checks để tăng tốc
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        // Xóa users cũ
        $this->command->info('Xóa users cũ...');
        User::truncate();

        // Tạo password hash một lần (dùng chung cho tất cả)
        $password = Hash::make('password');

        $batchSize = 1000; // Insert 1000 users mỗi lần
        $totalUsers = 1000000;
        $batches = $totalUsers / $batchSize;

        $this->command->getOutput()->progressStart($batches);

        for ($i = 0; $i < $batches; $i++) {
            $users = [];

            for ($j = 0; $j < $batchSize; $j++) {
                $index = ($i * $batchSize) + $j + 1;
                $users[] = [
                    'name' => 'User ' . $index,
                    'email' => 'user' . $index . '@example.com',
                    'password' => $password,
                    'email_verified_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // Bulk insert
            DB::table('users')->insert($users);

            $this->command->getOutput()->progressAdvance();

            // Giải phóng memory
            unset($users);
        }

        $this->command->getOutput()->progressFinish();

        // Bật lại foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $this->command->info('✓ Đã tạo thành công 1,000,000 users!');
    }
}
