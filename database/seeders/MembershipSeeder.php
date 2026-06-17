<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MembershipSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('memberships')->insert([
            ['id' => 1, 'name' => 'Mozibar Rahman', 'email' => 'mr@gmail.com', 'phone' => '01716543232', 'membership_no' => 'MBN-2025','division_id'=>1,'district_id'=>1,'thana_id'=>1,'address'=>'Dhanmondi, Dhaka','password'=>bcrypt('12345678'), 'status' => 1],
            ['id' => 2, 'name' => 'Mostafijur Rahman', 'email' => 'mst@gmail.com', 'phone' => '01716543238', 'membership_no' => 'MBN-2026','division_id'=>1,'district_id'=>1,'thana_id'=>1,'address'=>'Dhanmondi, Dhaka','password'=>bcrypt('12345678'), 'status' => 1],

        ]);
    }
}
