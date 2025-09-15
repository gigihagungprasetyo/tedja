<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminRole = Role::create([
            'name' => 'admin',
        ]);

        $lenderRole = Role::create([
            'name' => 'lender',
        ]);

        $agentRole = Role::create([
            'name' => 'agent',
        ]);

        $cutomerRole = Role::create([
            'name' => 'customer',
        ]);

        $user = User::create([
            'name' => 'Team Tedja',
            'email' => 'team@tedja.com',
            'phone' => '08123456789',
            'photo' => 'gigih.jpg',
            'password' => bcrypt('12345'),
        ]);

        $user->assignRole($adminRole);
    }
}
