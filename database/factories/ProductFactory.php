<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucwords(fake()->unique()->words(3, true));
        $price = fake()->numberBetween(150, 4500) * 1000;

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 9999),
            'sku' => 'NRN-'.strtoupper(fake()->unique()->bothify('??-###')),
            'summary' => fake()->sentence(8),
            'description' => fake()->paragraphs(2, true),
            'price' => $price,
            'sale_price' => fake()->boolean(40) ? (int) round($price * 0.85) : null,
            'stock' => fake()->numberBetween(3, 40),
            'badge' => fake()->randomElement(['NEW!', 'HOT!', 'LIMITED', null]),
            'specs' => [
                'Garansi' => '1 Tahun Resmi NEURON',
                'Material' => 'Matte Polycarbonate + Ink Finish',
                'Konektivitas' => 'USB-C / Wireless 2.4GHz',
            ],
            'is_featured' => fake()->boolean(30),
            'is_active' => true,
            'sold_count' => fake()->numberBetween(0, 120),
            'views_count' => fake()->numberBetween(10, 800),
        ];
    }
}
