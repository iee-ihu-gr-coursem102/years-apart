<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Realistic English cultural-heritage categories.
     *
     * @var list<array{name: string, icon: string, description: string}>
     */
    private const array CATEGORIES = [
        ['name' => 'Paintings', 'icon' => '🖼️', 'description' => 'Oil, tempera and watercolour works on canvas, panel and paper.'],
        ['name' => 'Sculptures', 'icon' => '🗿', 'description' => 'Carved and cast works in marble, bronze, wood and stone.'],
        ['name' => 'Ceramics', 'icon' => '🏺', 'description' => 'Pottery, vases and tableware from ancient to modern workshops.'],
        ['name' => 'Coins & Medals', 'icon' => '🪙', 'description' => 'Struck currency and commemorative medals across the ages.'],
        ['name' => 'Manuscripts', 'icon' => '📜', 'description' => 'Hand-written books, letters and illuminated documents.'],
        ['name' => 'Textiles', 'icon' => '🧵', 'description' => 'Woven, embroidered and printed fabrics and garments.'],
        ['name' => 'Jewellery', 'icon' => '💍', 'description' => 'Personal ornaments in gold, silver, gems and glass.'],
        ['name' => 'Maps', 'icon' => '🗺️', 'description' => 'Hand-drawn and printed charts of lands, seas and cities.'],
    ];

    /**
     * Define the model's default state.
     *
     * The numeric slug suffix keeps slugs unique however many categories a test creates.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $category = fake()->randomElement(self::CATEGORIES);

        return [
            'slug' => Str::slug($category['name']).'-'.fake()->unique()->numberBetween(1000, 999_999),
            'name' => $category['name'],
            'description' => $category['description'],
            'icon' => $category['icon'],
        ];
    }
}
