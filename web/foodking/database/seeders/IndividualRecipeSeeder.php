<?php

namespace Database\Seeders;

use App\Enums\Ask;
use App\Enums\ItemType;
use App\Enums\Status;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\RotatingMenuSchedule;
use App\Models\SubscriptionDailyDelivery;
use App\Services\MealSubscriptionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class IndividualRecipeSeeder extends Seeder
{
    public function run(): void
    {
        $category = ItemCategory::updateOrCreate(
            ['slug' => 'fitpanther-individual-recipes'],
            [
                'name'        => 'Individual Recipes & Mix-Match',
                'description' => 'Single-serving macro & micro nutrient recipes available for walk-in ordering or weekly meal mixing.',
                'status'      => Status::ACTIVE,
                'sort'        => 99,
            ]
        );

        $recipes = [
            // Protein Mains (14)
            [
                'name' => 'Home Style Chicken Curry', 'pref' => 'Non-Veg', 'role' => 'protein', 'serving' => '150g', 'price' => 140,
                'kcal' => 230, 'pro' => 29, 'carb' => 6, 'fat' => 9, 'fib' => 1,
                'micros' => ['iron_mg' => 1.8, 'calcium_mg' => 35, 'potassium_mg' => 320, 'sodium_mg' => 240, 'magnesium_mg' => 38, 'zinc_mg' => 1.9, 'vitamin_c_mg' => 4, 'vitamin_d_iu' => 45, 'vitamin_b12_mcg' => 0.9],
                'allergen' => 'Gluten-Free & Dairy-Free', 'keywords' => ['home style chicken', 'homestyle chicken'],
            ],
            [
                'name' => 'Peri Peri Chicken', 'pref' => 'Non-Veg', 'role' => 'protein', 'serving' => '130g', 'price' => 150,
                'kcal' => 215, 'pro' => 32, 'carb' => 4, 'fat' => 7, 'fib' => 1,
                'micros' => ['iron_mg' => 1.6, 'calcium_mg' => 28, 'potassium_mg' => 340, 'sodium_mg' => 230, 'magnesium_mg' => 42, 'zinc_mg' => 2.1, 'vitamin_c_mg' => 8, 'vitamin_d_iu' => 50, 'vitamin_b12_mcg' => 1.1],
                'allergen' => 'Gluten-Free & Dairy-Free', 'keywords' => ['peri peri chicken'],
            ],
            [
                'name' => 'Chicken Tikka', 'pref' => 'Non-Veg', 'role' => 'protein', 'serving' => '130g', 'price' => 160,
                'kcal' => 225, 'pro' => 31, 'carb' => 5, 'fat' => 8, 'fib' => 1,
                'micros' => ['iron_mg' => 1.7, 'calcium_mg' => 42, 'potassium_mg' => 330, 'sodium_mg' => 240, 'magnesium_mg' => 40, 'zinc_mg' => 2.0, 'vitamin_c_mg' => 6, 'vitamin_d_iu' => 48, 'vitamin_b12_mcg' => 1.0],
                'allergen' => 'Contains Dairy (Curd Marinade)', 'keywords' => ['chicken tikka'],
            ],
            [
                'name' => 'Hariyali Chicken', 'pref' => 'Non-Veg', 'role' => 'protein', 'serving' => '140g', 'price' => 150,
                'kcal' => 220, 'pro' => 30, 'carb' => 5, 'fat' => 8, 'fib' => 2,
                'micros' => ['iron_mg' => 2.2, 'calcium_mg' => 46, 'potassium_mg' => 350, 'sodium_mg' => 220, 'magnesium_mg' => 44, 'zinc_mg' => 1.9, 'vitamin_c_mg' => 14, 'vitamin_d_iu' => 42, 'vitamin_b12_mcg' => 0.9],
                'allergen' => 'Gluten-Free', 'keywords' => ['hariyali chicken'],
            ],
            [
                'name' => 'Spinach Cooker Chicken Curry', 'pref' => 'Non-Veg', 'role' => 'protein', 'serving' => '150g', 'price' => 145,
                'kcal' => 235, 'pro' => 29, 'carb' => 6, 'fat' => 9, 'fib' => 2,
                'micros' => ['iron_mg' => 3.1, 'calcium_mg' => 85, 'potassium_mg' => 390, 'sodium_mg' => 230, 'magnesium_mg' => 55, 'zinc_mg' => 2.0, 'vitamin_c_mg' => 12, 'vitamin_d_iu' => 45, 'vitamin_b12_mcg' => 0.9],
                'allergen' => 'Gluten-Free & Dairy-Free', 'keywords' => ['spinach cooker chicken', 'spinach chicken'],
            ],
            [
                'name' => 'Methi Malabar Chicken', 'pref' => 'Non-Veg', 'role' => 'protein', 'serving' => '150g', 'price' => 155,
                'kcal' => 245, 'pro' => 30, 'carb' => 6, 'fat' => 10, 'fib' => 2,
                'micros' => ['iron_mg' => 2.4, 'calcium_mg' => 52, 'potassium_mg' => 340, 'sodium_mg' => 240, 'magnesium_mg' => 46, 'zinc_mg' => 2.2, 'vitamin_c_mg' => 5, 'vitamin_d_iu' => 46, 'vitamin_b12_mcg' => 1.0],
                'allergen' => 'Gluten-Free', 'keywords' => ['methi', 'malabar chicken'],
            ],
            [
                'name' => 'Chettinad Chicken Roast', 'pref' => 'Non-Veg', 'role' => 'protein', 'serving' => '140g', 'price' => 155,
                'kcal' => 240, 'pro' => 29, 'carb' => 6, 'fat' => 10, 'fib' => 1,
                'micros' => ['iron_mg' => 2.1, 'calcium_mg' => 36, 'potassium_mg' => 335, 'sodium_mg' => 250, 'magnesium_mg' => 41, 'zinc_mg' => 2.1, 'vitamin_c_mg' => 4, 'vitamin_d_iu' => 44, 'vitamin_b12_mcg' => 0.9],
                'allergen' => 'Gluten-Free & Dairy-Free', 'keywords' => ['chettinad chicken', 'pepper chicken'],
            ],
            [
                'name' => 'Boiled Eggs (2 pcs)', 'pref' => 'Non-Veg', 'role' => 'protein', 'serving' => '2 eggs', 'price' => 40,
                'kcal' => 145, 'pro' => 13, 'carb' => 1, 'fat' => 10, 'fib' => 0,
                'micros' => ['iron_mg' => 1.4, 'calcium_mg' => 50, 'potassium_mg' => 126, 'sodium_mg' => 124, 'magnesium_mg' => 12, 'zinc_mg' => 1.1, 'vitamin_c_mg' => 0, 'vitamin_d_iu' => 82, 'vitamin_b12_mcg' => 1.1],
                'allergen' => 'Contains Egg', 'keywords' => ['egg', '3 half egg'],
            ],
            [
                'name' => 'Home Style Soya Curry', 'pref' => 'Veg', 'role' => 'protein', 'serving' => '150g', 'price' => 110,
                'kcal' => 195, 'pro' => 22, 'carb' => 14, 'fat' => 5, 'fib' => 4,
                'micros' => ['iron_mg' => 3.4, 'calcium_mg' => 110, 'potassium_mg' => 360, 'sodium_mg' => 220, 'magnesium_mg' => 62, 'zinc_mg' => 1.6, 'vitamin_c_mg' => 5, 'vitamin_d_iu' => 0, 'vitamin_b12_mcg' => 0.0],
                'allergen' => 'Contains Soy', 'keywords' => ['soya curry', 'soya/paneer', 'soya chunks'],
            ],
            [
                'name' => 'Grilled Paneer Tikka', 'pref' => 'Veg', 'role' => 'protein', 'serving' => '120g', 'price' => 140,
                'kcal' => 255, 'pro' => 20, 'carb' => 6, 'fat' => 16, 'fib' => 1,
                'micros' => ['iron_mg' => 0.9, 'calcium_mg' => 240, 'potassium_mg' => 190, 'sodium_mg' => 230, 'magnesium_mg' => 28, 'zinc_mg' => 1.8, 'vitamin_c_mg' => 7, 'vitamin_d_iu' => 25, 'vitamin_b12_mcg' => 0.6],
                'allergen' => 'Contains Dairy', 'keywords' => ['paneer'],
            ],
            [
                'name' => 'Rajma Curry', 'pref' => 'Veg', 'role' => 'protein', 'serving' => '150g', 'price' => 95,
                'kcal' => 185, 'pro' => 12, 'carb' => 28, 'fat' => 3, 'fib' => 7,
                'micros' => ['iron_mg' => 2.8, 'calcium_mg' => 65, 'potassium_mg' => 410, 'sodium_mg' => 210, 'magnesium_mg' => 52, 'zinc_mg' => 1.4, 'vitamin_c_mg' => 4, 'vitamin_d_iu' => 0, 'vitamin_b12_mcg' => 0.0],
                'allergen' => 'Gluten-Free & Vegan', 'keywords' => ['rajma'],
            ],
            [
                'name' => 'Channa Masala', 'pref' => 'Veg', 'role' => 'protein', 'serving' => '150g', 'price' => 95,
                'kcal' => 195, 'pro' => 11, 'carb' => 30, 'fat' => 4, 'fib' => 7,
                'micros' => ['iron_mg' => 2.6, 'calcium_mg' => 60, 'potassium_mg' => 370, 'sodium_mg' => 220, 'magnesium_mg' => 48, 'zinc_mg' => 1.5, 'vitamin_c_mg' => 6, 'vitamin_d_iu' => 0, 'vitamin_b12_mcg' => 0.0],
                'allergen' => 'Gluten-Free & Vegan', 'keywords' => ['channa masala', 'chana'],
            ],
            [
                'name' => 'Dal Tadka Curry', 'pref' => 'Veg', 'role' => 'protein', 'serving' => '150g', 'price' => 85,
                'kcal' => 165, 'pro' => 10, 'carb' => 24, 'fat' => 3, 'fib' => 5,
                'micros' => ['iron_mg' => 2.2, 'calcium_mg' => 40, 'potassium_mg' => 330, 'sodium_mg' => 200, 'magnesium_mg' => 44, 'zinc_mg' => 1.2, 'vitamin_c_mg' => 3, 'vitamin_d_iu' => 0, 'vitamin_b12_mcg' => 0.0],
                'allergen' => 'Gluten-Free & Vegan', 'keywords' => ['dal curry', 'dal tadka'],
            ],
            [
                'name' => 'Thatta Parupu Kulambu', 'pref' => 'Veg', 'role' => 'protein', 'serving' => '150g', 'price' => 90,
                'kcal' => 170, 'pro' => 11, 'carb' => 25, 'fat' => 3, 'fib' => 6,
                'micros' => ['iron_mg' => 2.5, 'calcium_mg' => 48, 'potassium_mg' => 360, 'sodium_mg' => 205, 'magnesium_mg' => 50, 'zinc_mg' => 1.3, 'vitamin_c_mg' => 4, 'vitamin_d_iu' => 0, 'vitamin_b12_mcg' => 0.0],
                'allergen' => 'Gluten-Free & Vegan', 'keywords' => ['thatta parupu', 'parupu'],
            ],

            // Grain & Millet Bases (9)
            [
                'name' => 'Brown Rice Pulao', 'pref' => 'Veg', 'role' => 'base', 'serving' => '180g', 'price' => 90,
                'kcal' => 225, 'pro' => 5, 'carb' => 42, 'fat' => 4, 'fib' => 4,
                'micros' => ['iron_mg' => 1.1, 'calcium_mg' => 24, 'potassium_mg' => 160, 'sodium_mg' => 150, 'magnesium_mg' => 48, 'zinc_mg' => 1.1, 'vitamin_c_mg' => 3, 'vitamin_d_iu' => 0, 'vitamin_b12_mcg' => 0.0],
                'allergen' => 'Gluten-Free & Vegan', 'keywords' => ['brown rice'],
            ],
            [
                'name' => 'Jeera Rice', 'pref' => 'Veg', 'role' => 'base', 'serving' => '180g', 'price' => 85,
                'kcal' => 220, 'pro' => 4, 'carb' => 43, 'fat' => 3, 'fib' => 2,
                'micros' => ['iron_mg' => 0.9, 'calcium_mg' => 18, 'potassium_mg' => 110, 'sodium_mg' => 145, 'magnesium_mg' => 24, 'zinc_mg' => 0.8, 'vitamin_c_mg' => 0, 'vitamin_d_iu' => 0, 'vitamin_b12_mcg' => 0.0],
                'allergen' => 'Gluten-Free & Vegan', 'keywords' => ['jeera rice'],
            ],
            [
                'name' => 'Foxtail Millet Rice', 'pref' => 'Veg', 'role' => 'base', 'serving' => '180g', 'price' => 95,
                'kcal' => 205, 'pro' => 6, 'carb' => 39, 'fat' => 2, 'fib' => 5,
                'micros' => ['iron_mg' => 1.8, 'calcium_mg' => 28, 'potassium_mg' => 190, 'sodium_mg' => 140, 'magnesium_mg' => 54, 'zinc_mg' => 1.2, 'vitamin_c_mg' => 0, 'vitamin_d_iu' => 0, 'vitamin_b12_mcg' => 0.0],
                'allergen' => 'Gluten-Free & Low-GI', 'keywords' => ['millet rice', 'foxtail millet'],
            ],
            [
                'name' => 'Veg Biryani Rice', 'pref' => 'Veg', 'role' => 'base', 'serving' => '200g', 'price' => 110,
                'kcal' => 260, 'pro' => 6, 'carb' => 46, 'fat' => 6, 'fib' => 4,
                'micros' => ['iron_mg' => 1.5, 'calcium_mg' => 34, 'potassium_mg' => 210, 'sodium_mg' => 190, 'magnesium_mg' => 36, 'zinc_mg' => 1.0, 'vitamin_c_mg' => 8, 'vitamin_d_iu' => 0, 'vitamin_b12_mcg' => 0.0],
                'allergen' => 'Gluten-Free', 'keywords' => ['veg biryani', 'dum biryani'],
            ],
            [
                'name' => 'Millet Curd Rice', 'pref' => 'Veg', 'role' => 'base', 'serving' => '200g', 'price' => 95,
                'kcal' => 215, 'pro' => 7, 'carb' => 36, 'fat' => 4, 'fib' => 4,
                'micros' => ['iron_mg' => 1.4, 'calcium_mg' => 130, 'potassium_mg' => 230, 'sodium_mg' => 160, 'magnesium_mg' => 46, 'zinc_mg' => 1.1, 'vitamin_c_mg' => 4, 'vitamin_d_iu' => 12, 'vitamin_b12_mcg' => 0.4],
                'allergen' => 'Contains Dairy (Probiotic Curd)', 'keywords' => ['millet curd rice', 'curd rice'],
            ],
            [
                'name' => 'Ragi Idly (3 pcs)', 'pref' => 'Veg', 'role' => 'base', 'serving' => '3 pcs', 'price' => 75,
                'kcal' => 195, 'pro' => 6, 'carb' => 38, 'fat' => 2, 'fib' => 4,
                'micros' => ['iron_mg' => 2.1, 'calcium_mg' => 145, 'potassium_mg' => 210, 'sodium_mg' => 165, 'magnesium_mg' => 52, 'zinc_mg' => 1.0, 'vitamin_c_mg' => 0, 'vitamin_d_iu' => 0, 'vitamin_b12_mcg' => 0.0],
                'allergen' => 'Gluten-Free & Vegan', 'keywords' => ['ragi idly'],
            ],
            [
                'name' => 'Pasiparupu Idly (3 pcs)', 'pref' => 'Veg', 'role' => 'base', 'serving' => '3 pcs', 'price' => 80,
                'kcal' => 205, 'pro' => 9, 'carb' => 36, 'fat' => 2, 'fib' => 4,
                'micros' => ['iron_mg' => 2.0, 'calcium_mg' => 45, 'potassium_mg' => 240, 'sodium_mg' => 160, 'magnesium_mg' => 48, 'zinc_mg' => 1.2, 'vitamin_c_mg' => 2, 'vitamin_d_iu' => 0, 'vitamin_b12_mcg' => 0.0],
                'allergen' => 'Gluten-Free & Vegan', 'keywords' => ['pasiparupu idly', 'ragi dosa', 'palak dosa'],
            ],
            [
                'name' => 'Whole Wheat Chapathi (2 pcs)', 'pref' => 'Veg', 'role' => 'base', 'serving' => '2 pcs', 'price' => 60,
                'kcal' => 185, 'pro' => 6, 'carb' => 34, 'fat' => 3, 'fib' => 4,
                'micros' => ['iron_mg' => 1.5, 'calcium_mg' => 22, 'potassium_mg' => 140, 'sodium_mg' => 150, 'magnesium_mg' => 40, 'zinc_mg' => 0.9, 'vitamin_c_mg' => 0, 'vitamin_d_iu' => 0, 'vitamin_b12_mcg' => 0.0],
                'allergen' => 'Contains Gluten', 'keywords' => ['chapathi'],
            ],
            [
                'name' => 'Palak Chapathi (2 pcs)', 'pref' => 'Veg', 'role' => 'base', 'serving' => '2 pcs', 'price' => 70,
                'kcal' => 190, 'pro' => 7, 'carb' => 33, 'fat' => 3, 'fib' => 5,
                'micros' => ['iron_mg' => 2.6, 'calcium_mg' => 55, 'potassium_mg' => 210, 'sodium_mg' => 150, 'magnesium_mg' => 52, 'zinc_mg' => 1.0, 'vitamin_c_mg' => 8, 'vitamin_d_iu' => 0, 'vitamin_b12_mcg' => 0.0],
                'allergen' => 'Contains Gluten', 'keywords' => ['palak chapathi', 'beetroot chapathi'],
            ],

            // Veggies & Greens (6)
            [
                'name' => 'Kova Kai Poriyal', 'pref' => 'Veg', 'role' => 'veggie', 'serving' => '100g', 'price' => 55,
                'kcal' => 65, 'pro' => 2, 'carb' => 9, 'fat' => 2, 'fib' => 3,
                'micros' => ['iron_mg' => 0.8, 'calcium_mg' => 36, 'potassium_mg' => 165, 'sodium_mg' => 90, 'magnesium_mg' => 22, 'zinc_mg' => 0.4, 'vitamin_c_mg' => 14, 'vitamin_d_iu' => 0, 'vitamin_b12_mcg' => 0.0],
                'allergen' => 'Gluten-Free & Vegan', 'keywords' => ['kova kai'],
            ],
            [
                'name' => 'Farm Spinach Stir-Fry', 'pref' => 'Veg', 'role' => 'veggie', 'serving' => '100g', 'price' => 60,
                'kcal' => 55, 'pro' => 4, 'carb' => 5, 'fat' => 2, 'fib' => 3,
                'micros' => ['iron_mg' => 2.9, 'calcium_mg' => 99, 'potassium_mg' => 340, 'sodium_mg' => 95, 'magnesium_mg' => 68, 'zinc_mg' => 0.6, 'vitamin_c_mg' => 22, 'vitamin_d_iu' => 0, 'vitamin_b12_mcg' => 0.0],
                'allergen' => 'Gluten-Free & Vegan', 'keywords' => ['farm spinach'],
            ],
            [
                'name' => 'Arai Keerai Greens', 'pref' => 'Veg', 'role' => 'veggie', 'serving' => '100g', 'price' => 60,
                'kcal' => 58, 'pro' => 4, 'carb' => 6, 'fat' => 2, 'fib' => 3,
                'micros' => ['iron_mg' => 3.2, 'calcium_mg' => 120, 'potassium_mg' => 350, 'sodium_mg' => 95, 'magnesium_mg' => 64, 'zinc_mg' => 0.6, 'vitamin_c_mg' => 24, 'vitamin_d_iu' => 0, 'vitamin_b12_mcg' => 0.0],
                'allergen' => 'Gluten-Free & Vegan', 'keywords' => ['arai keerai'],
            ],
            [
                'name' => 'Carrot Beans Poriyal', 'pref' => 'Veg', 'role' => 'veggie', 'serving' => '100g', 'price' => 55,
                'kcal' => 68, 'pro' => 2, 'carb' => 10, 'fat' => 2, 'fib' => 3,
                'micros' => ['iron_mg' => 0.8, 'calcium_mg' => 38, 'potassium_mg' => 210, 'sodium_mg' => 85, 'magnesium_mg' => 22, 'zinc_mg' => 0.4, 'vitamin_c_mg' => 12, 'vitamin_d_iu' => 0, 'vitamin_b12_mcg' => 0.0],
                'allergen' => 'Gluten-Free & Vegan', 'keywords' => ['carrot beans'],
            ],
            [
                'name' => 'Turai Subzi', 'pref' => 'Veg', 'role' => 'veggie', 'serving' => '100g', 'price' => 55,
                'kcal' => 55, 'pro' => 2, 'carb' => 8, 'fat' => 2, 'fib' => 3,
                'micros' => ['iron_mg' => 0.7, 'calcium_mg' => 26, 'potassium_mg' => 160, 'sodium_mg' => 85, 'magnesium_mg' => 18, 'zinc_mg' => 0.3, 'vitamin_c_mg' => 10, 'vitamin_d_iu' => 0, 'vitamin_b12_mcg' => 0.0],
                'allergen' => 'Gluten-Free & Vegan', 'keywords' => ['turai'],
            ],
            [
                'name' => 'Beetroot Poriyal', 'pref' => 'Veg', 'role' => 'veggie', 'serving' => '100g', 'price' => 55,
                'kcal' => 70, 'pro' => 2, 'carb' => 12, 'fat' => 2, 'fib' => 3,
                'micros' => ['iron_mg' => 1.0, 'calcium_mg' => 24, 'potassium_mg' => 280, 'sodium_mg' => 95, 'magnesium_mg' => 26, 'zinc_mg' => 0.4, 'vitamin_c_mg' => 6, 'vitamin_d_iu' => 0, 'vitamin_b12_mcg' => 0.0],
                'allergen' => 'Gluten-Free & Vegan', 'keywords' => ['beetroot'],
            ],

            // Salads & Sides (3)
            [
                'name' => 'Fresh Cucumber Salad', 'pref' => 'Veg', 'role' => 'side', 'serving' => '80g', 'price' => 35,
                'kcal' => 22, 'pro' => 1, 'carb' => 4, 'fat' => 0, 'fib' => 1,
                'micros' => ['iron_mg' => 0.3, 'calcium_mg' => 16, 'potassium_mg' => 135, 'sodium_mg' => 12, 'magnesium_mg' => 12, 'zinc_mg' => 0.2, 'vitamin_c_mg' => 8, 'vitamin_d_iu' => 0, 'vitamin_b12_mcg' => 0.0],
                'allergen' => 'Gluten-Free & Vegan', 'keywords' => ['cucumber'],
            ],
            [
                'name' => 'Mint Chutney', 'pref' => 'Veg', 'role' => 'side', 'serving' => '50g', 'price' => 30,
                'kcal' => 35, 'pro' => 1, 'carb' => 5, 'fat' => 1, 'fib' => 1,
                'micros' => ['iron_mg' => 1.2, 'calcium_mg' => 28, 'potassium_mg' => 110, 'sodium_mg' => 85, 'magnesium_mg' => 18, 'zinc_mg' => 0.3, 'vitamin_c_mg' => 11, 'vitamin_d_iu' => 0, 'vitamin_b12_mcg' => 0.0],
                'allergen' => 'Gluten-Free & Vegan', 'keywords' => ['mint chutney', 'chutney'],
            ],
            [
                'name' => 'Mixed Veg Curd Raita', 'pref' => 'Veg', 'role' => 'side', 'serving' => '100g', 'price' => 45,
                'kcal' => 65, 'pro' => 4, 'carb' => 6, 'fat' => 3, 'fib' => 1,
                'micros' => ['iron_mg' => 0.3, 'calcium_mg' => 95, 'potassium_mg' => 145, 'sodium_mg' => 75, 'magnesium_mg' => 14, 'zinc_mg' => 0.5, 'vitamin_c_mg' => 4, 'vitamin_d_iu' => 10, 'vitamin_b12_mcg' => 0.3],
                'allergen' => 'Contains Dairy', 'keywords' => ['raita', 'raitha'],
            ],
        ];

        $keywordIndex = [];
        foreach ($recipes as $idx => $r) {
            $slug = 'recipe-' . Str::slug($r['name']);
            $existing = Item::where('slug', $slug)->first();
            $defaultCost = round(((float) $r['price']) * 0.45, 0);
            $item = Item::updateOrCreate(
                ['slug' => $slug],
                [
                    'name'             => $r['name'],
                    'item_category_id' => $category->id,
                    'item_type'        => $r['pref'] === 'Non-Veg' ? ItemType::NON_VEG : ItemType::VEG,
                    'price'            => $r['price'],
                    'cost_price'       => ($existing && $existing->cost_price !== null) ? $existing->cost_price : $defaultCost,
                    'is_featured'      => Ask::NO,
                    'description'      => "{$r['serving']} • {$r['kcal']} kcal | {$r['pro']}g Protein | {$r['carb']}g Carbs | {$r['fat']}g Fat | {$r['fib']}g Fiber — Single individual recipe available for walk-in ordering or weekly meal mix-and-match.",
                    'caution'          => $r['allergen'],
                    'calories_kcal'    => $r['kcal'],
                    'protein_g'        => $r['pro'],
                    'carbs_g'          => $r['carb'],
                    'fat_g'            => $r['fat'],
                    'fiber_g'          => $r['fib'],
                    'micronutrients'   => $r['micros'],
                    'is_recipe'        => true,
                    'recipe_role'      => $r['role'],
                    'serving_size'     => $r['serving'],
                    'status'           => Status::ACTIVE,
                    'order'            => $idx + 1,
                ]
            );
            $keywordIndex[] = ['item' => $item, 'keywords' => $r['keywords'], 'role' => $r['role'], 'pref' => $r['pref']];
        }

        // Backfill rotating_menu_schedules with structured recipe_items + summed macros/micros
        $service = app(MealSubscriptionService::class);
        $fallbackNv = collect($keywordIndex)->firstWhere('role', 'protein')['item'] ?? null;
        $fallbackVeg = collect($keywordIndex)->firstWhere('item.name', 'Home Style Soya Curry')['item'] ?? $fallbackNv;
        $fallbackBase = collect($keywordIndex)->firstWhere('item.name', 'Foxtail Millet Rice')['item'] ?? $fallbackNv;
        $fallbackVeggie = collect($keywordIndex)->firstWhere('role', 'veggie')['item'] ?? null;
        $fallbackSide = collect($keywordIndex)->firstWhere('role', 'side')['item'] ?? null;

        RotatingMenuSchedule::whereNull('recipe_items')->get()->each(function (RotatingMenuSchedule $rm) use ($keywordIndex, $service, $fallbackNv, $fallbackVeg, $fallbackBase, $fallbackVeggie, $fallbackSide) {
            $lower = strtolower((string) $rm->meal_name);
            $matchedIds = [];
            foreach ($keywordIndex as $entry) {
                if ($rm->meal_preference === 'Veg' && $entry['pref'] === 'Non-Veg') {
                    continue;
                }
                foreach ($entry['keywords'] as $kw) {
                    if (str_contains($lower, $kw)) {
                        $matchedIds[$entry['item']->id] = true;
                        break;
                    }
                }
            }

            if (count($matchedIds) < 2) {
                $main = $rm->meal_preference === 'Non-Veg' ? $fallbackNv : $fallbackVeg;
                if ($main) {
                    $matchedIds[$main->id] = true;
                }
                if ($fallbackBase) {
                    $matchedIds[$fallbackBase->id] = true;
                }
                if ($fallbackVeggie) {
                    $matchedIds[$fallbackVeggie->id] = true;
                }
                if ($fallbackSide) {
                    $matchedIds[$fallbackSide->id] = true;
                }
            }

            $entries = array_map(fn ($id) => ['item_id' => $id, 'qty' => 1], array_keys($matchedIds));
            $composed = $service->composeMealFromRecipes($entries);
            if (!empty($composed['recipe_items'])) {
                $rm->update([
                    'recipe_items'     => $composed['recipe_items'],
                    'meal_name'        => $composed['meal_name'],
                    'calories_kcal'    => $composed['calories_kcal'],
                    'protein_g'        => $composed['protein_g'],
                    'carbs_g'          => $composed['carbs_g'],
                    'fat_g'            => $composed['fat_g'],
                    'fiber_g'          => $composed['fiber_g'],
                    'micronutrients'   => $composed['micronutrients'],
                    'target_nutrition' => $rm->target_nutrition ?: $service->defaultTargetNutrition((string) $rm->meal_slot, (string) $rm->meal_preference),
                ]);
            }
        });

        // Ensure all rotating_menu_schedules rows have default target_nutrition when null
        RotatingMenuSchedule::whereNull('target_nutrition')->get()->each(function (RotatingMenuSchedule $rm) use ($service) {
            $rm->update([
                'target_nutrition' => $service->defaultTargetNutrition((string) $rm->meal_slot, (string) $rm->meal_preference, (string) ($rm->goal_type ?: 'high_protein')),
            ]);
        });

        // Seed 4-Week Goal Templates (weight_loss, weight_gain, eating_healthy) cloned & portion-tuned from base high_protein schedule
        $baseSchedules = RotatingMenuSchedule::where('goal_type', 'high_protein')->get();
        if ($baseSchedules->isNotEmpty()) {
            $eggItem = Item::where('slug', 'recipe-boiled-eggs-2-pcs')->first();
            $sideSalad = $fallbackSide;
            $baseVeg = $fallbackVeggie;

            foreach (['weight_loss', 'weight_gain', 'eating_healthy'] as $goalType) {
                $existingKeys = RotatingMenuSchedule::where('goal_type', $goalType)
                    ->get(['week_number', 'day_of_week', 'meal_slot', 'meal_preference'])
                    ->mapWithKeys(fn ($r) => ["{$r->week_number}-{$r->day_of_week}-{$r->meal_slot}-{$r->meal_preference}" => true]);

                foreach ($baseSchedules as $baseRow) {
                    $key = "{$baseRow->week_number}-{$baseRow->day_of_week}-{$baseRow->meal_slot}-{$baseRow->meal_preference}";
                    if ($existingKeys->has($key)) {
                        continue;
                    }

                    $entries = [];
                    $baseItems = is_array($baseRow->recipe_items) ? $baseRow->recipe_items : [];
                    foreach ($baseItems as $bi) {
                        $id = (int) ($bi['item_id'] ?? 0);
                        if ($id <= 0) {
                            continue;
                        }
                        $role = (string) ($bi['recipe_role'] ?? 'side');
                        $qty = (float) ($bi['qty'] ?? 1);

                        if ($goalType === 'weight_loss') {
                            if ($role === 'base') {
                                if (strcasecmp((string) $baseRow->meal_slot, 'Dinner') === 0) {
                                    continue; // Skip carb base at dinner for calorie deficit
                                }
                                $qty = 0.6;
                            } elseif ($role === 'veggie' || $role === 'side') {
                                $qty = 1.5;
                            }
                        } elseif ($goalType === 'weight_gain') {
                            if ($role === 'protein' || $role === 'base') {
                                $qty = 1.5;
                            }
                        } elseif ($goalType === 'eating_healthy') {
                            if ($role === 'veggie') {
                                $qty = 1.4;
                            } elseif ($role === 'base') {
                                $qty = 0.85;
                            }
                        }
                        $entries[] = ['item_id' => $id, 'qty' => $qty];
                    }

                    if ($goalType === 'weight_loss' && $baseVeg && !collect($entries)->contains('item_id', $baseVeg->id)) {
                        $entries[] = ['item_id' => $baseVeg->id, 'qty' => 1];
                    }
                    if ($goalType === 'weight_gain' && $baseRow->meal_preference === 'Non-Veg' && $eggItem && !collect($entries)->contains('item_id', $eggItem->id)) {
                        $entries[] = ['item_id' => $eggItem->id, 'qty' => 1];
                    }
                    if ($goalType === 'eating_healthy' && $sideSalad && !collect($entries)->contains('item_id', $sideSalad->id)) {
                        $entries[] = ['item_id' => $sideSalad->id, 'qty' => 1];
                    }

                    $composed = $service->composeMealFromRecipes($entries);
                    if (empty($composed['recipe_items'])) {
                        continue;
                    }

                    RotatingMenuSchedule::create([
                        'week_number'      => $baseRow->week_number,
                        'day_of_week'      => $baseRow->day_of_week,
                        'meal_slot'        => $baseRow->meal_slot,
                        'meal_preference'  => $baseRow->meal_preference,
                        'goal_type'        => $goalType,
                        'item_id'          => $composed['recipe_items'][0]['item_id'] ?? $baseRow->item_id,
                        'meal_name'        => $composed['meal_name'],
                        'recipe_items'     => $composed['recipe_items'],
                        'calories_kcal'    => $composed['calories_kcal'],
                        'protein_g'        => $composed['protein_g'],
                        'carbs_g'          => $composed['carbs_g'],
                        'fat_g'            => $composed['fat_g'],
                        'fiber_g'          => $composed['fiber_g'],
                        'micronutrients'   => $composed['micronutrients'],
                        'target_nutrition' => $service->defaultTargetNutrition((string) $baseRow->meal_slot, (string) $baseRow->meal_preference, $goalType),
                        'status'           => Status::ACTIVE,
                    ]);
                }
            }
        }

        // Backfill subscription_daily_deliveries missing recipe_items or target_nutrition
        SubscriptionDailyDelivery::where(function ($q) {
            $q->whereNull('recipe_items')->orWhereNull('target_nutrition');
        })->get()->each(function (SubscriptionDailyDelivery $d) use ($service) {
            $rm = $d->rotating_menu_id ? RotatingMenuSchedule::find($d->rotating_menu_id) : null;
            $patch = [];
            if ($d->recipe_items === null && $rm && !empty($rm->recipe_items)) {
                $patch['recipe_items']      = $rm->recipe_items;
                $patch['planned_meal_name'] = $rm->meal_name;
                $patch['calories_kcal']     = $rm->calories_kcal;
                $patch['protein_g']         = $rm->protein_g;
                $patch['carbs_g']           = $rm->carbs_g;
                $patch['fat_g']             = $rm->fat_g;
                $patch['fiber_g']           = $rm->fiber_g;
                $patch['micronutrients']    = $rm->micronutrients;
            }
            if (!$d->target_nutrition) {
                $patch['target_nutrition'] = ($rm && $rm->target_nutrition)
                    ? $rm->target_nutrition
                    : $service->defaultTargetNutrition((string) $d->meal_slot, (string) ($d->meal_preference ?: 'Non-Veg'));
            }
            if (!empty($patch)) {
                $d->update($patch);
            }
        });
    }
}
