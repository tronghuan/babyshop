<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Tài khoản quản trị (đăng nhập /admin)
        User::updateOrCreate(
            ['email' => 'admin@babyshop.vn'],
            [
                'name' => 'Quản trị viên',
                'phone' => '0900000000',
                'password' => Hash::make('password'),
                'is_admin' => true,
            ]
        );

        // Tài khoản khách mẫu
        User::updateOrCreate(
            ['email' => 'khach@babyshop.vn'],
            [
                'name' => 'Nguyễn Thị Mẹ Bỉm',
                'phone' => '0912345678',
                'password' => Hash::make('password'),
                'is_admin' => false,
            ]
        );

        $this->call(ShopSeeder::class);
        $this->call(Phase2Seeder::class);
        $this->call(Phase3Seeder::class);
        $this->call(Phase4Seeder::class);
        $this->call(Phase5Seeder::class);
    }
}
