<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;

class MakeArthurAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
{
    $user = User::where('email', 'admin@gmail.com')->first();

    if ($user) {
        $user->role = 'admin';
        $user->save();
        
        $this->command->info('Arthur is now the SUPREME ADMIN!');
    } else {
        $this->command->error('User with email admin@gmail.com not found!');
    }
}
}
