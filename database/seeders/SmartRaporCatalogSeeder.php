<?php

namespace Database\Seeders;

use App\Models\Catalog\Product;
use App\Models\Catalog\ProductPlan;
use Illuminate\Database\Seeder;

class SmartRaporCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $raporPaud = Product::updateOrCreate(
            ['slug' => 'raporpaud'],
            [
                'name' => 'RaporPAUD',
                'category' => 'reporting',
                'tagline' => 'Pengelolaan asesmen dan rapor PAUD',
                'description' => 'Produk SmartRapor untuk pengelolaan capaian dan rapor PAUD.',
                'status' => 'active',
                'is_active' => true,
                'is_public' => true,
                'app_path' => '/app',
                'sort_order' => 10,
            ],
        );

        ProductPlan::updateOrCreate(
            ['product_id' => $raporPaud->id, 'slug' => 'trial'],
            [
                'name' => 'Uji coba',
                'description' => 'Masa uji coba awal; durasi dapat diatur administrator.',
                'price_amount' => null,
                'currency' => 'IDR',
                'billing_interval' => null,
                'trial_days' => 7,
                'is_active' => true,
                'is_public' => true,
                'sort_order' => 10,
            ],
        );
    }
}
