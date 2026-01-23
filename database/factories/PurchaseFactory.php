<?php

namespace Database\Factories;

use App\Models\Purchase;
use Illuminate\Database\Eloquent\Factories\Factory;

class PurchaseFactory extends Factory
{
    protected $model = Purchase::class;

    public function definition(): array
    {
        return [
            'nama'      => $this->faker->name(),
            'alamat'    => $this->faker->address(),
            'telepon'   => $this->faker->phoneNumber(),
            'pembayaran'=> 'COD', // atau random
            'total'     => $this->faker->numberBetween(10000, 500000),

            'created_at'=> now(),
            'updated_at'=> now(),
        ];
    }
}
