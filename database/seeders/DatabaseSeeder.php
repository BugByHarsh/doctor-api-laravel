<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate([
            'email' => 'admin@example.com',
        ], [
            'name' => 'System Admin',
            'phone' => '+10000000000',
            'role' => 'admin',
            'password' => 'password',
        ]);

        User::updateOrCreate([
            'email' => 'patient@example.com',
        ], [
            'name' => 'Demo Patient',
            'phone' => '+10000000001',
            'role' => 'patient',
            'password' => 'password',
        ]);

        Doctor::updateOrCreate([
            'email' => 'sharma@example.com',
        ], [
            'name' => 'Dr. Sharma',
            'specialization' => 'Cardiology',
            'phone' => '+91111222333',
            'timezone' => 'Delhi',
            'working_start' => '09:00',
            'working_end' => '17:00',
        ]);

        Doctor::updateOrCreate([
            'email' => 'Verma@example.com',
        ], [
            'name' => 'Dr. Verma',
            'specialization' => 'Dermatology',
            'phone' => '+12025550111',
            'timezone' => 'Meerut, UP',
            'working_start' => '10:00',
            'working_end' => '18:00',
        ]);
    }
}
