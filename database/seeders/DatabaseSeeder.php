<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Reuse the configured tailor account; this project permits only one.
        $tailor = User::where('u_role', 'tailor')->first();
        if (!$tailor) {
            $tailor = User::create([
                'u_email' => 'tailor@example.com',
                'u_name' => 'Farah Aliya',
                'u_password' => 'ChangeMe123!',
                'u_role' => 'tailor',
                'u_phone' => '0123456789',
            ]);
        }

        DB::table('shop_profile')->updateOrInsert(
            ['shop_id' => 1],
            ['user_id' => $tailor->user_id, 'sp_shopName' => 'Farah Boutique']
        );
    }
}
