<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MenuSeeder extends Seeder
{
    /**
     * Creates a sample café menu.
     * Images are generated as small SVG files showing the product's initial.
     */
    public function run(): void
    {
        $menu = [
            ['Breakfast', '#f59e0b', [
                ['Breakfast Platter (for two)', 'Cheeses, olives, honey and cream, jam, warm pastries and bottomless tea.', 24],
                ['Shakshuka', 'Eggs poached in a tomato and pepper sauce, with crusty bread.', 11.5],
                ['Eggs Benedict', 'Two poached eggs, ham and hollandaise on an English muffin.', 12],
            ]],
            ['Mains', '#ef4444', [
                ['Grilled Meatballs', 'With roasted peppers, tomatoes and rice.', 15.5],
                ['Chicken Skewers', 'Yogurt-marinated, with flatbread and a seasonal salad.', 14],
                ['Mushroom Risotto', 'Arborio rice, parmesan and fresh thyme.', 13.5],
            ]],
            ['Desserts', '#ec4899', [
                ['Pistachio Baklava', 'Four pieces, made with pistachios.', 8.5],
                ['Baked Rice Pudding', 'Oven-baked, served with cinnamon.', 6],
            ]],
            ['Drinks', '#0ea5e9', [
                ['Espresso', 'Double shot, served with a small biscuit.', 3.5],
                ['Fresh Orange Juice', 'Freshly squeezed every day, 330 ml.', 5],
                ['Iced Tea', 'Brewed in house, lightly sweetened.', 4],
                ['Lemonade', 'Homemade, with fresh mint.', 4.5, false],
            ]],
        ];

        foreach ($menu as $categoryOrder => [$categoryName, $color, $products]) {
            $category = Category::create([
                'name' => $categoryName,
                'sort_order' => $categoryOrder,
            ]);

            foreach ($products as $productOrder => $item) {
                [$name, $description, $price] = $item;

                $category->products()->create([
                    'name' => $name,
                    'description' => $description,
                    'price' => $price,
                    'is_available' => $item[3] ?? true,
                    'sort_order' => $productOrder,
                    'image_path' => $this->placeholderImage($name, $color),
                ]);
            }
        }
    }

    private function placeholderImage(string $name, string $color): string
    {
        $initial = mb_strtoupper(mb_substr($name, 0, 1));

        $path = 'products/seed-'.Str::slug($name).'.svg';

        $svg = <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 300">
          <defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="{$color}" stop-opacity="0.25"/>
            <stop offset="1" stop-color="{$color}" stop-opacity="0.6"/>
          </linearGradient></defs>
          <rect width="400" height="300" fill="url(#g)"/>
          <circle cx="200" cy="150" r="82" fill="#ffffff" fill-opacity="0.85"/>
          <text x="200" y="150" dy="0.35em" font-family="Georgia, serif" font-size="100" font-weight="bold" fill="{$color}" text-anchor="middle">{$initial}</text>
        </svg>
        SVG;

        Storage::disk('public')->put($path, $svg);

        return $path;
    }
}
