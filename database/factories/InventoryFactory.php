<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class InventoryFactory extends Factory
{
    protected $model = \App\Models\Inventory::class;

    public function definition()
    {
        return [
            'product_id' => Product::factory(),
            'jumlah' => $this->faker->numberBetween(1, 10),
            'tipe' => $this->faker->randomElement(['masuk', 'keluar']),
            'keterangan' => $this->faker->sentence(),
        ];
    }
}
