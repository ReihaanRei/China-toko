<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = \App\Models\Product::class;

    public function definition()
    {
        return [
            'nama' => $this->faker->word(),
            'kategori' => $this->faker->randomElement(['Aksesoris', 'Helm', 'Lainnya']),
            'stok' => $this->faker->numberBetween(0, 50),
            'harga' => $this->faker->numberBetween(10000, 1000000),
            'gambar' => 'default.jpg',
        ];
    }
}
