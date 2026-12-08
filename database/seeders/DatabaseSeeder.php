<?php

namespace Database\Seeders;

use App\Models\DailyQuota;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun pemilik toko untuk login dashboard (password: password)
        User::factory()->create([
            'name' => 'Mama Rina',
            'email' => 'rina@wagent.test',
        ]);

        // Menu Dapur Mama Rina
        $menus = [
            ['name' => 'Brownies coklat',     'price' => 75000, 'unit' => 'loyang', 'description' => 'Brownies panggang coklat lumer'],
            ['name' => 'Bolu pandan',         'price' => 60000, 'unit' => 'loyang', 'description' => 'Bolu pandan lembut'],
            ['name' => 'Bolu gulung keju',    'price' => 70000, 'unit' => 'loyang', 'description' => 'Bolu gulung isi selai, taburan keju'],
            ['name' => 'Kue kering nastar',   'price' => 85000, 'unit' => 'toples', 'description' => 'Nastar selai nanas, 500 gram'],
            ['name' => 'Nasi goreng spesial', 'price' => 20000, 'unit' => 'porsi',  'description' => 'Nasi goreng telur dan ayam suwir'],
            ['name' => 'Nasi kotak ayam',     'price' => 25000, 'unit' => 'box',    'description' => 'Nasi, ayam goreng, sayur, sambal'],
            ['name' => 'Snack box',           'price' => 15000, 'unit' => 'box',    'description' => 'Isi 3 kue basah'],
        ];

        foreach ($menus as $menu) {
            Menu::create($menu);
        }

        // Kuota produksi 14 hari ke depan (30 item per hari)
        for ($i = 0; $i < 14; $i++) {
            DailyQuota::create([
                'date' => now()->addDays($i)->toDateString(),
                'capacity' => 30,
                'used' => 0,
            ]);
        }
    }
}