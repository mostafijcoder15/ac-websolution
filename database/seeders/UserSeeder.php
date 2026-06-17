<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Super Admin', 'email' => 'admin@gmail.com', 'user_type' => 'super_admin', 'password' => bcrypt('12345678'), 'status' => 1],

        ]);
    }
}
