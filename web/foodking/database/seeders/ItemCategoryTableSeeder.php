<?php

namespace Database\Seeders;

use App\Enums\Status;
use App\Models\ItemCategory;
use Dipokhalder\EnvEditor\EnvEditor;
use Illuminate\Database\Seeder;

class ItemCategoryTableSeeder extends Seeder
{
    public array $categories = [
        [
            'name'        => 'High-Protein Rice & Millet Bowls',
            'slug'        => 'fitpanther-rice-millet-bowls',
            'description' => 'Signature brown rice, jeera, and millet bowls paired with chef-weighed chicken & lean proteins.',
            'image'       => 'hot_chicken_entrees.png',
        ],
        [
            'name'        => 'Pure Veg & Paneer Power Meals',
            'slug'        => 'fitpanther-veg-paneer-meals',
            'description' => '100% Vegetarian balanced paneer, soya, rajma, and heirloom millet thalis cooked in cold-pressed oil.',
            'image'       => 'house_special_salads.png',
        ],
        [
            'name'        => 'Guilt-Free Dinner Tiffins',
            'slug'        => 'fitpanther-dinner-tiffins',
            'description' => 'Light dinner-prepped Ragi Idly, Pasiparupu Idly, Ragi Dosa, and Palak Dosa bowls for clean evening macros.',
            'image'       => 'side_orders.png',
        ],
        [
            'name'        => 'Clean Chapathi & Chettinad Plates',
            'slug'        => 'fitpanther-chapathi-plates',
            'description' => 'Whole-wheat, Palak, and Beetroot Chapathi meals with Chettinad & Spinach protein gravies.',
            'image'       => 'beef_entrees.png',
        ],
        [
            'name'        => 'Global Bowls, Wraps & Salads',
            'slug'        => 'fitpanther-wraps-salads',
            'description' => 'Zaatar Shawarma rolls, Thai Curry noodles, Californian burrito bowls, and creamy protein salads.',
            'image'       => 'sandwich_from_the_grill.png',
        ],
        [
            'name'        => 'Fit Panther Meal Plans',
            'slug'        => 'meal-subscriptions',
            'description' => 'Trial, Weekly, and Monthly healthy meal subscriptions with 4-week rotating chef menus in Erode.',
            'image'       => 'seafood_entrees.png',
        ],
    ];

    public function run(): void
    {
        $envService = new EnvEditor();
        if ($envService->getValue('DEMO')) {
            foreach ($this->categories as $idx => $cat) {
                $itemCategory = ItemCategory::updateOrCreate(
                    ['slug' => $cat['slug']],
                    [
                        'name'        => $cat['name'],
                        'description' => $cat['description'],
                        'status'      => Status::ACTIVE,
                        'sort'        => $idx + 1,
                    ]
                );

                $imgPath = public_path('/images/seeder/item-category/' . $cat['image']);
                if ($itemCategory->getMedia('item-category')->isEmpty() && file_exists($imgPath)) {
                    $itemCategory->addMedia($imgPath)->preservingOriginal()->toMediaCollection('item-category');
                }
            }
        }
    }
}
