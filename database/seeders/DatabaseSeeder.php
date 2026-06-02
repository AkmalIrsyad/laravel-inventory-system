<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // -----------------------------------------------
        // Users
        // -----------------------------------------------
        User::create([
            'name'      => 'Administrator',
            'email'     => 'admin@inventory.test',
            'password'  => Hash::make('password'),
            'role'      => 'admin',
            'is_active' => true,
        ]);

        User::create([
            'name'      => 'Petugas Gudang',
            'email'     => 'gudang@inventory.test',
            'password'  => Hash::make('password'),
            'role'      => 'gudang',
            'is_active' => true,
        ]);

        User::create([
            'name'      => 'Viewer',
            'email'     => 'viewer@inventory.test',
            'password'  => Hash::make('password'),
            'role'      => 'viewer',
            'is_active' => true,
        ]);

        // -----------------------------------------------
        // Categories
        // -----------------------------------------------
        $categories = [
            ['name' => 'Elektronik',        'description' => 'Peralatan elektronik dan komputer'],
            ['name' => 'ATK',               'description' => 'Alat tulis kantor'],
            ['name' => 'Kebersihan',        'description' => 'Perlengkapan kebersihan'],
            ['name' => 'Peralatan Kantor',  'description' => 'Furnitur dan peralatan kantor'],
            ['name' => 'Lain-lain',         'description' => 'Kategori umum'],
        ];

        foreach ($categories as $cat) {
            Category::create($cat);
        }

        // -----------------------------------------------
        // Suppliers
        // -----------------------------------------------
        $suppliers = [
            [
                'name'           => 'PT Sumber Makmur',
                'contact_person' => 'Budi Santoso',
                'phone'          => '021-5551234',
                'email'          => 'budi@sumbermakmur.co.id',
                'address'        => 'Jl. Industri No. 10, Jakarta',
                'is_active'      => true,
            ],
            [
                'name'           => 'CV Abadi Jaya',
                'contact_person' => 'Sari Dewi',
                'phone'          => '021-5559876',
                'email'          => 'sari@abadijaya.com',
                'address'        => 'Jl. Raya Bekasi No. 45',
                'is_active'      => true,
            ],
            [
                'name'           => 'UD Maju Bersama',
                'contact_person' => 'Hendra',
                'phone'          => '0812-3456789',
                'email'          => null,
                'address'        => 'Jl. Pasar Baru No. 3, Bandung',
                'is_active'      => true,
            ],
        ];

        foreach ($suppliers as $sup) {
            Supplier::create($sup);
        }

        // -----------------------------------------------
        // Products + Units
        // -----------------------------------------------
        $products = [
            [
                'category_id' => 1,
                'supplier_id' => 1,
                'code'        => 'ELK-001',
                'barcode'     => '8991234567890',
                'name'        => 'Laptop Lenovo ThinkPad',
                'description' => 'Laptop bisnis 14 inch',
                'min_stock'   => 2,
                'units'       => [
                    ['unit_name' => 'unit', 'conversion_factor' => 1, 'is_base_unit' => true],
                ],
            ],
            [
                'category_id' => 1,
                'supplier_id' => 1,
                'code'        => 'ELK-002',
                'barcode'     => '8991234567891',
                'name'        => 'Mouse Wireless Logitech',
                'description' => 'Mouse nirkabel ergonomis',
                'min_stock'   => 5,
                'units'       => [
                    ['unit_name' => 'pcs',  'conversion_factor' => 1,  'is_base_unit' => true],
                    ['unit_name' => 'box',  'conversion_factor' => 12, 'is_base_unit' => false],
                ],
            ],
            [
                'category_id' => 2,
                'supplier_id' => 2,
                'code'        => 'ATK-001',
                'barcode'     => '8991234567892',
                'name'        => 'Kertas HVS A4 80gr',
                'description' => 'Kertas fotocopy standar',
                'min_stock'   => 10,
                'units'       => [
                    ['unit_name' => 'rim',  'conversion_factor' => 1,   'is_base_unit' => true],
                    ['unit_name' => 'box',  'conversion_factor' => 5,   'is_base_unit' => false],
                ],
            ],
            [
                'category_id' => 2,
                'supplier_id' => 2,
                'code'        => 'ATK-002',
                'barcode'     => null,
                'name'        => 'Pulpen Ballpoint',
                'description' => 'Pulpen tinta biru',
                'min_stock'   => 20,
                'units'       => [
                    ['unit_name' => 'pcs',  'conversion_factor' => 1,  'is_base_unit' => true],
                    ['unit_name' => 'lusin', 'conversion_factor' => 12, 'is_base_unit' => false],
                    ['unit_name' => 'gross', 'conversion_factor' => 144, 'is_base_unit' => false],
                ],
            ],
            [
                'category_id' => 3,
                'supplier_id' => 3,
                'code'        => 'KBR-001',
                'barcode'     => '8991234567893',
                'name'        => 'Sabun Cuci Tangan',
                'description' => 'Sabun antiseptik 500ml',
                'min_stock'   => 10,
                'units'       => [
                    ['unit_name' => 'botol', 'conversion_factor' => 1,  'is_base_unit' => true],
                    ['unit_name' => 'karton', 'conversion_factor' => 24, 'is_base_unit' => false],
                ],
            ],
        ];

        foreach ($products as $data) {
            $units = $data['units'];
            unset($data['units']);

            $product = Product::create($data);

            foreach ($units as $unit) {
                $product->units()->create($unit);
            }
        }
    }
}
