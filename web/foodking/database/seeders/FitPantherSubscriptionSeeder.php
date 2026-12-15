<?php

namespace Database\Seeders;

use App\Enums\Status;
use App\Models\Branch;
use App\Models\Menu;
use App\Models\RotatingMenuSchedule;
use App\Models\SubscriptionSetting;
use App\Services\MealSubscriptionService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class FitPantherSubscriptionSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(MealSubscriptionService::class);
        $branch = Branch::orderBy('id')->first();

        // 1. Ensure SVG Admin UPI QR code exists on public disk
        $qrDir = storage_path('app/public/subscription_qr');
        if (!File::exists($qrDir)) {
            File::makeDirectory($qrDir, 0775, true);
        }
        $qrRelPath = 'subscription_qr/fitpanther-upi-qr.svg';
        $qrFullPath = storage_path('app/public/' . $qrRelPath);
        if (!File::exists($qrFullPath)) {
            $upiUri = 'upi://pay?pa=fitpanther@upi&pn=FitPanther%20Erode&cu=INR';
            QrCode::format('svg')->size(260)->generate($upiUri, $qrFullPath);
        }

        // 2. Upsert global subscription settings
        $setting = SubscriptionSetting::first();
        $defaultPayload = [
            'branch_id'              => $branch?->id,
            'lunch_cutoff_time'      => '09:30:00',
            'dinner_cutoff_time'     => '16:00:00',
            'lunch_delivery_window'  => '12:00 PM - 2:00 PM',
            'dinner_delivery_window' => '7:00 PM - 9:00 PM',
            'default_trial_days'     => 4,
            'default_trial_meals'    => 4,
            'default_trial_price'    => 1000.00,
            'trial_rate_per_meal'    => 250.00,
            'weekly_rate_per_meal'   => 220.00,
            'biweekly_rate_per_meal' => 210.00,
            'monthly_rate_per_meal'  => 200.00,
            'slider_min_days'        => 1,
            'slider_max_days'        => 90,
            'delivery_radius_km'     => 20,
            'support_phone'          => '+91 91765 43210',
            'support_email'          => 'nutrition@fitpanther.com',
            'kitchen_address'        => '789 Perundurai Road, Erode, Tamil Nadu 638011',
            'promo_banner_text'      => 'Get 15% off your first order! Use code: PURPLE15',
            'promo_code'             => 'PURPLE15',
            'promo_discount_percent' => 15,
            'delivery_days_mask'     => '1,2,3,4,5,6,7',
            'upi_id'                 => 'fitpanther@upi',
            'upi_qr_image_path'      => $qrRelPath,
        ];
        if (!$setting) {
            $setting = SubscriptionSetting::create($defaultPayload);
            $setting->update(['custom_plans_json' => $setting->defaultPlansCatalog()]);
        } else {
            $updates = [];
            if (empty($setting->upi_qr_image_path)) {
                $updates['upi_qr_image_path'] = $qrRelPath;
            }
            if (empty($setting->upi_id)) {
                $updates['upi_id'] = 'fitpanther@upi';
            }
            foreach ([
                'trial_rate_per_meal',
                'weekly_rate_per_meal',
                'biweekly_rate_per_meal',
                'monthly_rate_per_meal',
                'slider_min_days',
                'slider_max_days',
                'delivery_radius_km',
                'support_phone',
                'support_email',
                'kitchen_address',
                'promo_banner_text',
                'promo_code',
                'promo_discount_percent',
            ] as $key) {
                if ($setting->{$key} === null || $setting->{$key} === '') {
                    $updates[$key] = $defaultPayload[$key];
                }
            }
            if (empty($setting->custom_plans_json)) {
                $updates['custom_plans_json'] = (new SubscriptionSetting($defaultPayload))->defaultPlansCatalog();
            }
            if (!empty($updates)) {
                $setting->update($updates);
            }
        }

        // 3. Seed official 4-week rotating menu (96 combinations from https://fitpanther.in/menu.html)
        $rotatingScheduleRows = [
            [
                'week_number' => 1, 'day_of_week' => 1, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Brown Rice Pulao, Home Style Chicken Curry, Kova Kai, Farm Spinach, Cucumber",
                'calories_kcal' => 580, 'protein_g' => 42, 'carbs_g' => 55, 'fat_g' => 18, 'fiber_g' => 8,
                'ingredients_list' => "Brown Rice Pulao, Home Style Chicken Curry, Kova Kai, Farm Spinach, Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel \u2022 Low-GI Complex Carbs",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 1, 'day_of_week' => 1, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "Brown Rice Pulao, Home Style Soya Curry, Kova Kai, Farm Spinach, Cucumber",
                'calories_kcal' => 510, 'protein_g' => 28, 'carbs_g' => 58, 'fat_g' => 14, 'fiber_g' => 8,
                'ingredients_list' => "Brown Rice Pulao, Home Style Soya Curry, Kova Kai, Farm Spinach, Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low-GI Complex Carbs",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Soy",
            ],
            [
                'week_number' => 1, 'day_of_week' => 2, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Jeera Rice, Peri Peri Chicken, Carrot Beans, Cucumber",
                'calories_kcal' => 540, 'protein_g' => 44, 'carbs_g' => 50, 'fat_g' => 16, 'fiber_g' => 7,
                'ingredients_list' => "Jeera Rice, Peri Peri Chicken, Carrot Beans, Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 1, 'day_of_week' => 2, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "Jeera Rice, Peri Peri Paneer, Carrot Beans, Cucumber",
                'calories_kcal' => 590, 'protein_g' => 24, 'carbs_g' => 52, 'fat_g' => 26, 'fiber_g' => 7,
                'ingredients_list' => "Jeera Rice, Peri Peri Paneer, Carrot Beans, Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available)",
            ],
            [
                'week_number' => 1, 'day_of_week' => 3, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Wheat Noodles, Thai Curry, Roasted Green Beans, Grilled Veggies with Chicken",
                'calories_kcal' => 560, 'protein_g' => 40, 'carbs_g' => 62, 'fat_g' => 17, 'fiber_g' => 9,
                'ingredients_list' => "Wheat Noodles, Thai Curry, Roasted Green Beans, Grilled Veggies with Chicken",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Whole Wheat Gluten | Contains Egg",
            ],
            [
                'week_number' => 1, 'day_of_week' => 3, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "Wheat Noodles, Thai Curry, Roasted Green Beans, Grilled Veggies with Soya",
                'calories_kcal' => 490, 'protein_g' => 26, 'carbs_g' => 64, 'fat_g' => 13, 'fiber_g' => 9,
                'ingredients_list' => "Wheat Noodles, Thai Curry, Roasted Green Beans, Grilled Veggies with Soya",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Whole Wheat Gluten | Contains Egg | Contains Soy",
            ],
            [
                'week_number' => 1, 'day_of_week' => 4, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Green Peas Pulao, Methi Chicken, Beetroot, Arai Keerai, Malabar Chicken",
                'calories_kcal' => 610, 'protein_g' => 46, 'carbs_g' => 54, 'fat_g' => 19, 'fiber_g' => 8,
                'ingredients_list' => "Green Peas Pulao, Methi Chicken, Beetroot, Arai Keerai, Malabar Chicken",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel \u2022 Tamil Homestyle Nutrition",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 1, 'day_of_week' => 4, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "Green Peas Pulao, Methi Paneer, Beetroot, Arai Keerai, Grilled Paneer",
                'calories_kcal' => 570, 'protein_g' => 25, 'carbs_g' => 56, 'fat_g' => 24, 'fiber_g' => 8,
                'ingredients_list' => "Green Peas Pulao, Methi Paneer, Beetroot, Arai Keerai, Grilled Paneer",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Tamil Homestyle Nutrition",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available)",
            ],
            [
                'week_number' => 1, 'day_of_week' => 5, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Hariyali Chicken, Veg Biryani, Turai Subzi, Mixed Veg Raita",
                'calories_kcal' => 590, 'protein_g' => 42, 'carbs_g' => 60, 'fat_g' => 16, 'fiber_g' => 8,
                'ingredients_list' => "Hariyali Chicken, Veg Biryani, Turai Subzi, Mixed Veg Raita",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 1, 'day_of_week' => 5, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "Hariyali Paneer, Veg Biryani, Turai Subzi, Mixed Veg Raita",
                'calories_kcal' => 620, 'protein_g' => 23, 'carbs_g' => 62, 'fat_g' => 25, 'fiber_g' => 9,
                'ingredients_list' => "Hariyali Paneer, Veg Biryani, Turai Subzi, Mixed Veg Raita",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available)",
            ],
            [
                'week_number' => 1, 'day_of_week' => 6, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Millet Rice, Thatta Parupu Kulambu, Chicken Curry, Carrot Beans, Cucumber",
                'calories_kcal' => 530, 'protein_g' => 38, 'carbs_g' => 58, 'fat_g' => 15, 'fiber_g' => 8,
                'ingredients_list' => "Millet Rice, Thatta Parupu Kulambu, Chicken Curry, Carrot Beans, Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel \u2022 Low-GI Complex Carbs \u2022 Tamil Homestyle Nutrition",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 1, 'day_of_week' => 6, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "Millet Rice, Thatta Parupu Kulambu, Soya Chunk Chukka, Carrot Beans, Cucumber",
                'calories_kcal' => 480, 'protein_g' => 26, 'carbs_g' => 60, 'fat_g' => 12, 'fiber_g' => 8,
                'ingredients_list' => "Millet Rice, Thatta Parupu Kulambu, Soya Chunk Chukka, Carrot Beans, Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low-GI Complex Carbs \u2022 Tamil Homestyle Nutrition",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Soy",
            ],
            [
                'week_number' => 1, 'day_of_week' => 1, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Ragi Idly, Mint Chutney, Egg Curry, Carrot and Cucumber",
                'calories_kcal' => 460, 'protein_g' => 24, 'carbs_g' => 48, 'fat_g' => 14, 'fiber_g' => 7,
                'ingredients_list' => "Ragi Idly, Mint Chutney, Egg Curry, Carrot and Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Low-GI Complex Carbs",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Egg",
            ],
            [
                'week_number' => 1, 'day_of_week' => 1, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Ragi Idly, Mint Chutney, Rajma Curry, Carrot and Cucumber",
                'calories_kcal' => 440, 'protein_g' => 18, 'carbs_g' => 52, 'fat_g' => 10, 'fiber_g' => 7,
                'ingredients_list' => "Ragi Idly, Mint Chutney, Rajma Curry, Carrot and Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low-GI Complex Carbs",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 1, 'day_of_week' => 2, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Spinach Cooker Chicken Curry with Chapathi, Channa Masala, Carrot and Cucumber",
                'calories_kcal' => 520, 'protein_g' => 38, 'carbs_g' => 54, 'fat_g' => 15, 'fiber_g' => 8,
                'ingredients_list' => "Spinach Cooker Chicken Curry with Chapathi, Channa Masala, Carrot and Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Whole Wheat Gluten",
            ],
            [
                'week_number' => 1, 'day_of_week' => 2, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Spinach Cooker Paneer Curry with Chapathi, Channa Masala, Carrot and Cucumber",
                'calories_kcal' => 580, 'protein_g' => 24, 'carbs_g' => 56, 'fat_g' => 24, 'fiber_g' => 8,
                'ingredients_list' => "Spinach Cooker Paneer Curry with Chapathi, Channa Masala, Carrot and Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available) | Contains Whole Wheat Gluten",
            ],
            [
                'week_number' => 1, 'day_of_week' => 3, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Vegetable Loaded Chicken Sandwich with Dip",
                'calories_kcal' => 480, 'protein_g' => 34, 'carbs_g' => 44, 'fat_g' => 13, 'fiber_g' => 6,
                'ingredients_list' => "Vegetable Loaded Chicken Sandwich with Dip",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Whole Wheat Gluten",
            ],
            [
                'week_number' => 1, 'day_of_week' => 3, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Vegetable Loaded Paneer Sandwich with Dip",
                'calories_kcal' => 520, 'protein_g' => 20, 'carbs_g' => 46, 'fat_g' => 22, 'fiber_g' => 6,
                'ingredients_list' => "Vegetable Loaded Paneer Sandwich with Dip",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available) | Contains Whole Wheat Gluten",
            ],
            [
                'week_number' => 1, 'day_of_week' => 4, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Chettinad Chicken Curry with Palak Chapathi, Green Peas Kuruma, Sprouts Salad",
                'calories_kcal' => 550, 'protein_g' => 40, 'carbs_g' => 52, 'fat_g' => 16, 'fiber_g' => 7,
                'ingredients_list' => "Chettinad Chicken Curry with Palak Chapathi, Green Peas Kuruma, Sprouts Salad",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel \u2022 Low Carb Fat Burn \u2022 Tamil Homestyle Nutrition",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Whole Wheat Gluten",
            ],
            [
                'week_number' => 1, 'day_of_week' => 4, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Chettinad Paneer Curry with Palak Chapathi, Green Peas Kuruma, Sprouts Salad",
                'calories_kcal' => 590, 'protein_g' => 22, 'carbs_g' => 54, 'fat_g' => 25, 'fiber_g' => 8,
                'ingredients_list' => "Chettinad Paneer Curry with Palak Chapathi, Green Peas Kuruma, Sprouts Salad",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low Carb Fat Burn \u2022 Tamil Homestyle Nutrition",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available) | Contains Whole Wheat Gluten",
            ],
            [
                'week_number' => 1, 'day_of_week' => 5, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Ragi Dosa, Soya Gravy, Chicken Fry, Carrot & Cucumber",
                'calories_kcal' => 510, 'protein_g' => 36, 'carbs_g' => 46, 'fat_g' => 18, 'fiber_g' => 6,
                'ingredients_list' => "Ragi Dosa, Soya Gravy, Chicken Fry, Carrot & Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Low-GI Complex Carbs",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Soy",
            ],
            [
                'week_number' => 1, 'day_of_week' => 5, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Ragi Dosa, Soya Gravy, Carrot & Cucumber",
                'calories_kcal' => 410, 'protein_g' => 16, 'carbs_g' => 50, 'fat_g' => 12, 'fiber_g' => 7,
                'ingredients_list' => "Ragi Dosa, Soya Gravy, Carrot & Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low-GI Complex Carbs",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Soy",
            ],
            [
                'week_number' => 1, 'day_of_week' => 6, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Chicken Shawarma Roll with Zaatar Tossed Veggies",
                'calories_kcal' => 490, 'protein_g' => 38, 'carbs_g' => 42, 'fat_g' => 15, 'fiber_g' => 6,
                'ingredients_list' => "Chicken Shawarma Roll with Zaatar Tossed Veggies",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Whole Wheat Gluten | Contains Egg",
            ],
            [
                'week_number' => 1, 'day_of_week' => 6, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Paneer Shawarma Roll with Zaatar Tossed Veggies",
                'calories_kcal' => 530, 'protein_g' => 22, 'carbs_g' => 44, 'fat_g' => 24, 'fiber_g' => 6,
                'ingredients_list' => "Paneer Shawarma Roll with Zaatar Tossed Veggies",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available) | Contains Whole Wheat Gluten | Contains Egg",
            ],
            [
                'week_number' => 2, 'day_of_week' => 1, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "FitPanther Special Chicken Dum Biryani (70g chicken + 3 half egg) with curd, onion & cucumber raitha",
                'calories_kcal' => 680, 'protein_g' => 48, 'carbs_g' => 68, 'fat_g' => 20, 'fiber_g' => 10,
                'ingredients_list' => "FitPanther Special Chicken Dum Biryani (70g chicken + 3 half egg) with curd, onion & cucumber raitha",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available) | Contains Egg",
            ],
            [
                'week_number' => 2, 'day_of_week' => 1, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "FitPanther Special Soya/Paneer Dum Biryani (70g soya/paneer) with curd, onion & cucumber raitha",
                'calories_kcal' => 610, 'protein_g' => 26, 'carbs_g' => 72, 'fat_g' => 22, 'fiber_g' => 10,
                'ingredients_list' => "FitPanther Special Soya/Paneer Dum Biryani (70g soya/paneer) with curd, onion & cucumber raitha",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available) | Contains Soy",
            ],
            [
                'week_number' => 2, 'day_of_week' => 2, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Millet Curd Rice with pomegranate, Chicken Tikka (130g), Beetroot, Kova",
                'calories_kcal' => 520, 'protein_g' => 42, 'carbs_g' => 46, 'fat_g' => 14, 'fiber_g' => 6,
                'ingredients_list' => "Millet Curd Rice with pomegranate, Chicken Tikka (130g), Beetroot, Kova",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel \u2022 Low-GI Complex Carbs",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available)",
            ],
            [
                'week_number' => 2, 'day_of_week' => 2, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "Millet Curd Rice with pomegranate, Paneer Tikka, Beetroot, Kova",
                'calories_kcal' => 560, 'protein_g' => 22, 'carbs_g' => 48, 'fat_g' => 24, 'fiber_g' => 7,
                'ingredients_list' => "Millet Curd Rice with pomegranate, Paneer Tikka, Beetroot, Kova",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low-GI Complex Carbs",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available)",
            ],
            [
                'week_number' => 2, 'day_of_week' => 3, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Sweet Potato Mash, Stir Fry Chicken, Mixed Veggies",
                'calories_kcal' => 490, 'protein_g' => 36, 'carbs_g' => 48, 'fat_g' => 12, 'fiber_g' => 7,
                'ingredients_list' => "Sweet Potato Mash, Stir Fry Chicken, Mixed Veggies",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Low-GI Complex Carbs",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Egg",
            ],
            [
                'week_number' => 2, 'day_of_week' => 3, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "Sweet Potato Mash, Stir Fry Paneer, Mixed Veggies",
                'calories_kcal' => 530, 'protein_g' => 18, 'carbs_g' => 50, 'fat_g' => 22, 'fiber_g' => 7,
                'ingredients_list' => "Sweet Potato Mash, Stir Fry Paneer, Mixed Veggies",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low-GI Complex Carbs",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available) | Contains Egg",
            ],
            [
                'week_number' => 2, 'day_of_week' => 4, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Schezwan Fried Rice, Baby Corn & Carrot Salad, Chicken Manchurian, Cucumber",
                'calories_kcal' => 570, 'protein_g' => 38, 'carbs_g' => 62, 'fat_g' => 16, 'fiber_g' => 9,
                'ingredients_list' => "Schezwan Fried Rice, Baby Corn & Carrot Salad, Chicken Manchurian, Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel \u2022 Low Carb Fat Burn",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 2, 'day_of_week' => 4, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "Schezwan Fried Rice, Baby Corn & Carrot Salad, Soya Chunk Manchurian, Cucumber",
                'calories_kcal' => 510, 'protein_g' => 22, 'carbs_g' => 65, 'fat_g' => 11, 'fiber_g' => 9,
                'ingredients_list' => "Schezwan Fried Rice, Baby Corn & Carrot Salad, Soya Chunk Manchurian, Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low Carb Fat Burn",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Soy",
            ],
            [
                'week_number' => 2, 'day_of_week' => 5, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Californian Burrito Bowl Chicken",
                'calories_kcal' => 590, 'protein_g' => 40, 'carbs_g' => 58, 'fat_g' => 18, 'fiber_g' => 8,
                'ingredients_list' => "Californian Burrito Bowl Chicken",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Whole Wheat Gluten",
            ],
            [
                'week_number' => 2, 'day_of_week' => 5, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "Californian Burrito Bowl Paneer",
                'calories_kcal' => 560, 'protein_g' => 22, 'carbs_g' => 60, 'fat_g' => 22, 'fiber_g' => 8,
                'ingredients_list' => "Californian Burrito Bowl Paneer",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available) | Contains Whole Wheat Gluten",
            ],
            [
                'week_number' => 2, 'day_of_week' => 6, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Millet Rice, Parupu Urunda Kulambu, Paruppu Urad Dal Kulambu, Carrot Beans, Keerai Poriyal, Chettinad Chicken",
                'calories_kcal' => 580, 'protein_g' => 42, 'carbs_g' => 60, 'fat_g' => 16, 'fiber_g' => 8,
                'ingredients_list' => "Millet Rice, Parupu Urunda Kulambu, Paruppu Urad Dal Kulambu, Carrot Beans, Keerai Poriyal, Chettinad Chicken",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel \u2022 Low-GI Complex Carbs \u2022 Tamil Homestyle Nutrition",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 2, 'day_of_week' => 6, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "Millet Rice, Parupu Urunda Kulambu, Paruppu Urad Dal Kulambu, Carrot Beans, Keerai Poriyal, Chettinad Rajma",
                'calories_kcal' => 510, 'protein_g' => 25, 'carbs_g' => 64, 'fat_g' => 12, 'fiber_g' => 9,
                'ingredients_list' => "Millet Rice, Parupu Urunda Kulambu, Paruppu Urad Dal Kulambu, Carrot Beans, Keerai Poriyal, Chettinad Rajma",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low-GI Complex Carbs \u2022 Tamil Homestyle Nutrition",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 2, 'day_of_week' => 1, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Pasiparupu Idly, Mint Chutney, Chicken Fry, Carrot & Cucumber, Dal Curry",
                'calories_kcal' => 520, 'protein_g' => 35, 'carbs_g' => 48, 'fat_g' => 17, 'fiber_g' => 7,
                'ingredients_list' => "Pasiparupu Idly, Mint Chutney, Chicken Fry, Carrot & Cucumber, Dal Curry",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Low-GI Complex Carbs",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 2, 'day_of_week' => 1, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Pasiparupu Idly, Mint Chutney, Dal Curry, Carrot & Cucumber",
                'calories_kcal' => 410, 'protein_g' => 16, 'carbs_g' => 52, 'fat_g' => 10, 'fiber_g' => 7,
                'ingredients_list' => "Pasiparupu Idly, Mint Chutney, Dal Curry, Carrot & Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low-GI Complex Carbs",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 2, 'day_of_week' => 2, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Beetroot Chapathi with Beans Mushroom Salad, Chicken Semi Gravy, Cucumber",
                'calories_kcal' => 480, 'protein_g' => 36, 'carbs_g' => 44, 'fat_g' => 14, 'fiber_g' => 6,
                'ingredients_list' => "Beetroot Chapathi with Beans Mushroom Salad, Chicken Semi Gravy, Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Low Carb Fat Burn",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Whole Wheat Gluten",
            ],
            [
                'week_number' => 2, 'day_of_week' => 2, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Beetroot Chapathi with Beans Mushroom Salad, Paneer Semi Gravy, Cucumber",
                'calories_kcal' => 530, 'protein_g' => 20, 'carbs_g' => 46, 'fat_g' => 24, 'fiber_g' => 6,
                'ingredients_list' => "Beetroot Chapathi with Beans Mushroom Salad, Paneer Semi Gravy, Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low Carb Fat Burn",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available) | Contains Whole Wheat Gluten",
            ],
            [
                'week_number' => 2, 'day_of_week' => 3, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Creamy Chicken Salad",
                'calories_kcal' => 420, 'protein_g' => 38, 'carbs_g' => 12, 'fat_g' => 22, 'fiber_g' => 6,
                'ingredients_list' => "Creamy Chicken Salad",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel \u2022 Low Carb Fat Burn",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available)",
            ],
            [
                'week_number' => 2, 'day_of_week' => 3, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Creamy Paneer Salad",
                'calories_kcal' => 490, 'protein_g' => 20, 'carbs_g' => 14, 'fat_g' => 38, 'fiber_g' => 6,
                'ingredients_list' => "Creamy Paneer Salad",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low Carb Fat Burn",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available)",
            ],
            [
                'week_number' => 2, 'day_of_week' => 4, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Ragi Idly, Carrot Chutney, Egg Curry, Vegetable Salad",
                'calories_kcal' => 450, 'protein_g' => 24, 'carbs_g' => 48, 'fat_g' => 13, 'fiber_g' => 7,
                'ingredients_list' => "Ragi Idly, Carrot Chutney, Egg Curry, Vegetable Salad",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Low-GI Complex Carbs \u2022 Low Carb Fat Burn",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Egg",
            ],
            [
                'week_number' => 2, 'day_of_week' => 4, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Ragi Idly, Carrot Chutney, Rajma Curry, Vegetable Salad",
                'calories_kcal' => 430, 'protein_g' => 18, 'carbs_g' => 52, 'fat_g' => 10, 'fiber_g' => 7,
                'ingredients_list' => "Ragi Idly, Carrot Chutney, Rajma Curry, Vegetable Salad",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low-GI Complex Carbs \u2022 Low Carb Fat Burn",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 2, 'day_of_week' => 5, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Palak Dosa, Soya Gravy, Chicken Fry, Carrot & Cucumber",
                'calories_kcal' => 530, 'protein_g' => 38, 'carbs_g' => 46, 'fat_g' => 19, 'fiber_g' => 6,
                'ingredients_list' => "Palak Dosa, Soya Gravy, Chicken Fry, Carrot & Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Soy",
            ],
            [
                'week_number' => 2, 'day_of_week' => 5, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Palak Dosa, Soya Gravy, Carrot & Cucumber",
                'calories_kcal' => 420, 'protein_g' => 16, 'carbs_g' => 50, 'fat_g' => 13, 'fiber_g' => 7,
                'ingredients_list' => "Palak Dosa, Soya Gravy, Carrot & Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Soy",
            ],
            [
                'week_number' => 2, 'day_of_week' => 6, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Chicken Shawarma with lots of vegetables",
                'calories_kcal' => 480, 'protein_g' => 36, 'carbs_g' => 38, 'fat_g' => 16, 'fiber_g' => 6,
                'ingredients_list' => "Chicken Shawarma with lots of vegetables",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Whole Wheat Gluten",
            ],
            [
                'week_number' => 2, 'day_of_week' => 6, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Paneer Shawarma with lots of vegetables",
                'calories_kcal' => 520, 'protein_g' => 20, 'carbs_g' => 40, 'fat_g' => 26, 'fiber_g' => 6,
                'ingredients_list' => "Paneer Shawarma with lots of vegetables",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available) | Contains Whole Wheat Gluten",
            ],
            [
                'week_number' => 3, 'day_of_week' => 1, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Brown Rice Pulao, Home Style Chicken Curry, Kova Kai, Farm Spinach, Sprouts Salad",
                'calories_kcal' => 590, 'protein_g' => 43, 'carbs_g' => 54, 'fat_g' => 18, 'fiber_g' => 8,
                'ingredients_list' => "Brown Rice Pulao, Home Style Chicken Curry, Kova Kai, Farm Spinach, Sprouts Salad",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel \u2022 Low-GI Complex Carbs \u2022 Low Carb Fat Burn",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 3, 'day_of_week' => 1, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "Brown Rice Pulao, Home Style Soya Curry, Kova Kai, Farm Spinach, Sprouts Salad",
                'calories_kcal' => 520, 'protein_g' => 28, 'carbs_g' => 56, 'fat_g' => 14, 'fiber_g' => 8,
                'ingredients_list' => "Brown Rice Pulao, Home Style Soya Curry, Kova Kai, Farm Spinach, Sprouts Salad",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low-GI Complex Carbs \u2022 Low Carb Fat Burn",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Soy",
            ],
            [
                'week_number' => 3, 'day_of_week' => 2, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Jeera Rice, Peri Peri Chicken, Veg Poriyal, Keerai Poriyal, Cucumber",
                'calories_kcal' => 550, 'protein_g' => 42, 'carbs_g' => 52, 'fat_g' => 15, 'fiber_g' => 7,
                'ingredients_list' => "Jeera Rice, Peri Peri Chicken, Veg Poriyal, Keerai Poriyal, Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel \u2022 Tamil Homestyle Nutrition",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 3, 'day_of_week' => 2, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "Jeera Rice, Peri Peri Paneer, Veg Poriyal, Keerai Poriyal, Cucumber",
                'calories_kcal' => 600, 'protein_g' => 22, 'carbs_g' => 54, 'fat_g' => 25, 'fiber_g' => 8,
                'ingredients_list' => "Jeera Rice, Peri Peri Paneer, Veg Poriyal, Keerai Poriyal, Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Tamil Homestyle Nutrition",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available)",
            ],
            [
                'week_number' => 3, 'day_of_week' => 3, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Wheat Noodles, Thai Curry, Roasted Green Beans, Grilled Veggies with Chicken, Tropical Amaranth with Green Moong",
                'calories_kcal' => 590, 'protein_g' => 44, 'carbs_g' => 64, 'fat_g' => 18, 'fiber_g' => 9,
                'ingredients_list' => "Wheat Noodles, Thai Curry, Roasted Green Beans, Grilled Veggies with Chicken, Tropical Amaranth with Green Moong",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Whole Wheat Gluten | Contains Egg",
            ],
            [
                'week_number' => 3, 'day_of_week' => 3, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "Wheat Noodles, Thai Curry, Roasted Green Beans, Grilled Veggies with Soya, Tropical Amaranth with Green Moong",
                'calories_kcal' => 510, 'protein_g' => 28, 'carbs_g' => 66, 'fat_g' => 13, 'fiber_g' => 9,
                'ingredients_list' => "Wheat Noodles, Thai Curry, Roasted Green Beans, Grilled Veggies with Soya, Tropical Amaranth with Green Moong",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Whole Wheat Gluten | Contains Egg | Contains Soy",
            ],
            [
                'week_number' => 3, 'day_of_week' => 4, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Green Peas Pulao, Methi Chicken, Beetroot Poriyal, Red Amaranth Salad, Malabar Chicken",
                'calories_kcal' => 620, 'protein_g' => 48, 'carbs_g' => 52, 'fat_g' => 19, 'fiber_g' => 7,
                'ingredients_list' => "Green Peas Pulao, Methi Chicken, Beetroot Poriyal, Red Amaranth Salad, Malabar Chicken",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel \u2022 Low Carb Fat Burn",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 3, 'day_of_week' => 4, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "Green Peas Pulao, Methi Paneer, Beetroot Poriyal, Red Amaranth Salad, Grilled Paneer",
                'calories_kcal' => 580, 'protein_g' => 26, 'carbs_g' => 54, 'fat_g' => 24, 'fiber_g' => 8,
                'ingredients_list' => "Green Peas Pulao, Methi Paneer, Beetroot Poriyal, Red Amaranth Salad, Grilled Paneer",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low Carb Fat Burn",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available)",
            ],
            [
                'week_number' => 3, 'day_of_week' => 5, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Hariyali Chicken, Veg Biryani, Turai Subzi, Mixed Veg Raita",
                'calories_kcal' => 590, 'protein_g' => 42, 'carbs_g' => 60, 'fat_g' => 16, 'fiber_g' => 8,
                'ingredients_list' => "Hariyali Chicken, Veg Biryani, Turai Subzi, Mixed Veg Raita",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 3, 'day_of_week' => 5, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "Hariyali Paneer, Veg Biryani, Turai Subzi, Mixed Veg Raita",
                'calories_kcal' => 620, 'protein_g' => 23, 'carbs_g' => 62, 'fat_g' => 25, 'fiber_g' => 9,
                'ingredients_list' => "Hariyali Paneer, Veg Biryani, Turai Subzi, Mixed Veg Raita",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available)",
            ],
            [
                'week_number' => 3, 'day_of_week' => 6, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Millet Rice, Thatta Parupu Kulambu, Chicken Curry, Veg Poriyal, Keerai Poriyal",
                'calories_kcal' => 540, 'protein_g' => 39, 'carbs_g' => 56, 'fat_g' => 16, 'fiber_g' => 8,
                'ingredients_list' => "Millet Rice, Thatta Parupu Kulambu, Chicken Curry, Veg Poriyal, Keerai Poriyal",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel \u2022 Low-GI Complex Carbs \u2022 Tamil Homestyle Nutrition",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 3, 'day_of_week' => 6, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "Millet Rice, Thatta Parupu Kulambu, Soya Chunk Chukka, Veg Poriyal, Keerai Poriyal",
                'calories_kcal' => 490, 'protein_g' => 25, 'carbs_g' => 58, 'fat_g' => 12, 'fiber_g' => 8,
                'ingredients_list' => "Millet Rice, Thatta Parupu Kulambu, Soya Chunk Chukka, Veg Poriyal, Keerai Poriyal",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low-GI Complex Carbs \u2022 Tamil Homestyle Nutrition",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Soy",
            ],
            [
                'week_number' => 3, 'day_of_week' => 1, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Ragi Idly, Mint Chutney, Egg Curry, Carrot and Cucumber",
                'calories_kcal' => 460, 'protein_g' => 24, 'carbs_g' => 48, 'fat_g' => 14, 'fiber_g' => 7,
                'ingredients_list' => "Ragi Idly, Mint Chutney, Egg Curry, Carrot and Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Low-GI Complex Carbs",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Egg",
            ],
            [
                'week_number' => 3, 'day_of_week' => 1, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Ragi Idly, Mint Chutney, Rajma Curry, Carrot and Cucumber",
                'calories_kcal' => 440, 'protein_g' => 18, 'carbs_g' => 52, 'fat_g' => 10, 'fiber_g' => 7,
                'ingredients_list' => "Ragi Idly, Mint Chutney, Rajma Curry, Carrot and Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low-GI Complex Carbs",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 3, 'day_of_week' => 2, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Spinach Cooker Chicken Curry with Chapathi, Channa Masala, Carrot and Cucumber",
                'calories_kcal' => 520, 'protein_g' => 38, 'carbs_g' => 54, 'fat_g' => 15, 'fiber_g' => 8,
                'ingredients_list' => "Spinach Cooker Chicken Curry with Chapathi, Channa Masala, Carrot and Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Whole Wheat Gluten",
            ],
            [
                'week_number' => 3, 'day_of_week' => 2, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Spinach Cooker Paneer Curry with Chapathi, Channa Masala, Carrot and Cucumber",
                'calories_kcal' => 580, 'protein_g' => 24, 'carbs_g' => 56, 'fat_g' => 24, 'fiber_g' => 8,
                'ingredients_list' => "Spinach Cooker Paneer Curry with Chapathi, Channa Masala, Carrot and Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available) | Contains Whole Wheat Gluten",
            ],
            [
                'week_number' => 3, 'day_of_week' => 3, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Vegetable Loaded Chicken Sandwich with Dip",
                'calories_kcal' => 480, 'protein_g' => 34, 'carbs_g' => 44, 'fat_g' => 13, 'fiber_g' => 6,
                'ingredients_list' => "Vegetable Loaded Chicken Sandwich with Dip",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Whole Wheat Gluten",
            ],
            [
                'week_number' => 3, 'day_of_week' => 3, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Vegetable Loaded Paneer Sandwich with Dip",
                'calories_kcal' => 520, 'protein_g' => 20, 'carbs_g' => 46, 'fat_g' => 22, 'fiber_g' => 6,
                'ingredients_list' => "Vegetable Loaded Paneer Sandwich with Dip",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available) | Contains Whole Wheat Gluten",
            ],
            [
                'week_number' => 3, 'day_of_week' => 4, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Chettinad Chicken Curry with Palak Chapathi, Green Peas Kuruma, Sprouts Salad",
                'calories_kcal' => 550, 'protein_g' => 40, 'carbs_g' => 52, 'fat_g' => 16, 'fiber_g' => 7,
                'ingredients_list' => "Chettinad Chicken Curry with Palak Chapathi, Green Peas Kuruma, Sprouts Salad",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel \u2022 Low Carb Fat Burn \u2022 Tamil Homestyle Nutrition",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Whole Wheat Gluten",
            ],
            [
                'week_number' => 3, 'day_of_week' => 4, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Chettinad Paneer Curry with Palak Chapathi, Green Peas Kuruma, Sprouts Salad",
                'calories_kcal' => 590, 'protein_g' => 22, 'carbs_g' => 54, 'fat_g' => 25, 'fiber_g' => 8,
                'ingredients_list' => "Chettinad Paneer Curry with Palak Chapathi, Green Peas Kuruma, Sprouts Salad",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low Carb Fat Burn \u2022 Tamil Homestyle Nutrition",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available) | Contains Whole Wheat Gluten",
            ],
            [
                'week_number' => 3, 'day_of_week' => 5, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Ragi Dosa, Soya Gravy, Chicken Fry, Carrot & Cucumber",
                'calories_kcal' => 510, 'protein_g' => 36, 'carbs_g' => 46, 'fat_g' => 18, 'fiber_g' => 6,
                'ingredients_list' => "Ragi Dosa, Soya Gravy, Chicken Fry, Carrot & Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Low-GI Complex Carbs",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Soy",
            ],
            [
                'week_number' => 3, 'day_of_week' => 5, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Ragi Dosa, Soya Gravy, Carrot & Cucumber",
                'calories_kcal' => 410, 'protein_g' => 16, 'carbs_g' => 50, 'fat_g' => 12, 'fiber_g' => 7,
                'ingredients_list' => "Ragi Dosa, Soya Gravy, Carrot & Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low-GI Complex Carbs",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Soy",
            ],
            [
                'week_number' => 3, 'day_of_week' => 6, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Chicken Shawarma Roll with Zaatar Tossed Veggies",
                'calories_kcal' => 490, 'protein_g' => 38, 'carbs_g' => 42, 'fat_g' => 15, 'fiber_g' => 6,
                'ingredients_list' => "Chicken Shawarma Roll with Zaatar Tossed Veggies",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Whole Wheat Gluten | Contains Egg",
            ],
            [
                'week_number' => 3, 'day_of_week' => 6, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Paneer Shawarma Roll with Zaatar Tossed Veggies",
                'calories_kcal' => 530, 'protein_g' => 22, 'carbs_g' => 44, 'fat_g' => 24, 'fiber_g' => 6,
                'ingredients_list' => "Paneer Shawarma Roll with Zaatar Tossed Veggies",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available) | Contains Whole Wheat Gluten | Contains Egg",
            ],
            [
                'week_number' => 4, 'day_of_week' => 1, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "FitPanther Special Chicken Dum Biryani (70g chicken + 3 half egg) with curd, onion & cucumber raitha",
                'calories_kcal' => 680, 'protein_g' => 48, 'carbs_g' => 68, 'fat_g' => 20, 'fiber_g' => 10,
                'ingredients_list' => "FitPanther Special Chicken Dum Biryani (70g chicken + 3 half egg) with curd, onion & cucumber raitha",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available) | Contains Egg",
            ],
            [
                'week_number' => 4, 'day_of_week' => 1, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "FitPanther Special Soya/Paneer Dum Biryani (70g soya/paneer) with curd, onion & cucumber raitha",
                'calories_kcal' => 610, 'protein_g' => 26, 'carbs_g' => 72, 'fat_g' => 22, 'fiber_g' => 10,
                'ingredients_list' => "FitPanther Special Soya/Paneer Dum Biryani (70g soya/paneer) with curd, onion & cucumber raitha",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available) | Contains Soy",
            ],
            [
                'week_number' => 4, 'day_of_week' => 2, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Millet Curd Rice with pomegranate, Chicken Tikka (130g), Carrot Beans Poriyal, Beetroot Poriyal",
                'calories_kcal' => 530, 'protein_g' => 43, 'carbs_g' => 45, 'fat_g' => 14, 'fiber_g' => 6,
                'ingredients_list' => "Millet Curd Rice with pomegranate, Chicken Tikka (130g), Carrot Beans Poriyal, Beetroot Poriyal",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel \u2022 Low-GI Complex Carbs",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available)",
            ],
            [
                'week_number' => 4, 'day_of_week' => 2, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "Millet Curd Rice with pomegranate, Paneer Tikka, Carrot Beans Poriyal, Beetroot Poriyal",
                'calories_kcal' => 550, 'protein_g' => 21, 'carbs_g' => 48, 'fat_g' => 23, 'fiber_g' => 7,
                'ingredients_list' => "Millet Curd Rice with pomegranate, Paneer Tikka, Carrot Beans Poriyal, Beetroot Poriyal",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low-GI Complex Carbs",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available)",
            ],
            [
                'week_number' => 4, 'day_of_week' => 3, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Sweet Potato Mash, Stir Fry Chicken, Mixed Veggies",
                'calories_kcal' => 490, 'protein_g' => 36, 'carbs_g' => 48, 'fat_g' => 12, 'fiber_g' => 7,
                'ingredients_list' => "Sweet Potato Mash, Stir Fry Chicken, Mixed Veggies",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Low-GI Complex Carbs",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Egg",
            ],
            [
                'week_number' => 4, 'day_of_week' => 3, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "Sweet Potato Mash, Stir Fry Paneer, Mixed Veggies",
                'calories_kcal' => 530, 'protein_g' => 18, 'carbs_g' => 50, 'fat_g' => 22, 'fiber_g' => 7,
                'ingredients_list' => "Sweet Potato Mash, Stir Fry Paneer, Mixed Veggies",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low-GI Complex Carbs",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available) | Contains Egg",
            ],
            [
                'week_number' => 4, 'day_of_week' => 4, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Schezwan Fried Rice, Baby Corn & Carrot Salad, Chicken Manchurian, Cucumber",
                'calories_kcal' => 570, 'protein_g' => 38, 'carbs_g' => 62, 'fat_g' => 16, 'fiber_g' => 9,
                'ingredients_list' => "Schezwan Fried Rice, Baby Corn & Carrot Salad, Chicken Manchurian, Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel \u2022 Low Carb Fat Burn",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 4, 'day_of_week' => 4, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "Schezwan Fried Rice, Baby Corn & Carrot Salad, Soya Chunk Manchurian, Cucumber",
                'calories_kcal' => 510, 'protein_g' => 22, 'carbs_g' => 65, 'fat_g' => 11, 'fiber_g' => 9,
                'ingredients_list' => "Schezwan Fried Rice, Baby Corn & Carrot Salad, Soya Chunk Manchurian, Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low Carb Fat Burn",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Soy",
            ],
            [
                'week_number' => 4, 'day_of_week' => 5, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Californian Burrito Bowl (70g chicken + 3 half egg)",
                'calories_kcal' => 600, 'protein_g' => 42, 'carbs_g' => 56, 'fat_g' => 18, 'fiber_g' => 8,
                'ingredients_list' => "Californian Burrito Bowl (70g chicken + 3 half egg)",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Whole Wheat Gluten | Contains Egg",
            ],
            [
                'week_number' => 4, 'day_of_week' => 5, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "Californian Burrito Bowl",
                'calories_kcal' => 510, 'protein_g' => 20, 'carbs_g' => 58, 'fat_g' => 16, 'fiber_g' => 8,
                'ingredients_list' => "Californian Burrito Bowl",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Whole Wheat Gluten",
            ],
            [
                'week_number' => 4, 'day_of_week' => 6, 'meal_slot' => 'Lunch', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Millet Rice, Parupu Urunda Kulambu, Veg Poriyal, Keerai Poriyal, Chettinad Chicken",
                'calories_kcal' => 560, 'protein_g' => 40, 'carbs_g' => 58, 'fat_g' => 15, 'fiber_g' => 8,
                'ingredients_list' => "Millet Rice, Parupu Urunda Kulambu, Veg Poriyal, Keerai Poriyal, Chettinad Chicken",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel \u2022 Low-GI Complex Carbs \u2022 Tamil Homestyle Nutrition",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 4, 'day_of_week' => 6, 'meal_slot' => 'Lunch', 'meal_preference' => 'Veg',
                'meal_name' => "Millet Rice, Parupu Urunda Kulambu, Veg Poriyal, Keerai Poriyal, Chettinad Rajma",
                'calories_kcal' => 500, 'protein_g' => 24, 'carbs_g' => 60, 'fat_g' => 12, 'fiber_g' => 8,
                'ingredients_list' => "Millet Rice, Parupu Urunda Kulambu, Veg Poriyal, Keerai Poriyal, Chettinad Rajma",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low-GI Complex Carbs \u2022 Tamil Homestyle Nutrition",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 4, 'day_of_week' => 1, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Pasiparupu Idly, Mint Chutney, Chicken Fry, Carrot & Cucumber, Dal Curry",
                'calories_kcal' => 520, 'protein_g' => 35, 'carbs_g' => 48, 'fat_g' => 17, 'fiber_g' => 7,
                'ingredients_list' => "Pasiparupu Idly, Mint Chutney, Chicken Fry, Carrot & Cucumber, Dal Curry",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Low-GI Complex Carbs",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 4, 'day_of_week' => 1, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Pasiparupu Idly, Mint Chutney, Dal Curry, Carrot & Cucumber",
                'calories_kcal' => 410, 'protein_g' => 16, 'carbs_g' => 52, 'fat_g' => 10, 'fiber_g' => 7,
                'ingredients_list' => "Pasiparupu Idly, Mint Chutney, Dal Curry, Carrot & Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low-GI Complex Carbs",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 4, 'day_of_week' => 2, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Beetroot Chapathi with Beans Mushroom Salad, Chicken Semi Gravy, Cucumber",
                'calories_kcal' => 480, 'protein_g' => 36, 'carbs_g' => 44, 'fat_g' => 14, 'fiber_g' => 6,
                'ingredients_list' => "Beetroot Chapathi with Beans Mushroom Salad, Chicken Semi Gravy, Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Low Carb Fat Burn",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Whole Wheat Gluten",
            ],
            [
                'week_number' => 4, 'day_of_week' => 2, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Beetroot Chapathi with Beans Mushroom Salad, Paneer Semi Gravy, Cucumber",
                'calories_kcal' => 530, 'protein_g' => 20, 'carbs_g' => 46, 'fat_g' => 24, 'fiber_g' => 6,
                'ingredients_list' => "Beetroot Chapathi with Beans Mushroom Salad, Paneer Semi Gravy, Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low Carb Fat Burn",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available) | Contains Whole Wheat Gluten",
            ],
            [
                'week_number' => 4, 'day_of_week' => 3, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Creamy Chicken Salad",
                'calories_kcal' => 420, 'protein_g' => 38, 'carbs_g' => 12, 'fat_g' => 22, 'fiber_g' => 6,
                'ingredients_list' => "Creamy Chicken Salad",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel \u2022 Low Carb Fat Burn",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available)",
            ],
            [
                'week_number' => 4, 'day_of_week' => 3, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Creamy Paneer Salad",
                'calories_kcal' => 490, 'protein_g' => 20, 'carbs_g' => 14, 'fat_g' => 38, 'fiber_g' => 6,
                'ingredients_list' => "Creamy Paneer Salad",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low Carb Fat Burn",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available)",
            ],
            [
                'week_number' => 4, 'day_of_week' => 4, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Ragi Idly, Carrot Chutney, Egg Curry, Vegetable Salad",
                'calories_kcal' => 450, 'protein_g' => 24, 'carbs_g' => 48, 'fat_g' => 13, 'fiber_g' => 7,
                'ingredients_list' => "Ragi Idly, Carrot Chutney, Egg Curry, Vegetable Salad",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Low-GI Complex Carbs \u2022 Low Carb Fat Burn",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Egg",
            ],
            [
                'week_number' => 4, 'day_of_week' => 4, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Ragi Idly, Carrot Chutney, Rajma Curry, Vegetable Salad",
                'calories_kcal' => 430, 'protein_g' => 18, 'carbs_g' => 52, 'fat_g' => 10, 'fiber_g' => 7,
                'ingredients_list' => "Ragi Idly, Carrot Chutney, Rajma Curry, Vegetable Salad",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy \u2022 Low-GI Complex Carbs \u2022 Low Carb Fat Burn",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Gluten-Free & Dairy-Free Friendly",
            ],
            [
                'week_number' => 4, 'day_of_week' => 5, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Palak Dosa, Soya Gravy, Chicken Fry, Carrot & Cucumber",
                'calories_kcal' => 530, 'protein_g' => 38, 'carbs_g' => 46, 'fat_g' => 19, 'fiber_g' => 6,
                'ingredients_list' => "Palak Dosa, Soya Gravy, Chicken Fry, Carrot & Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 High Protein Muscle Fuel",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Soy",
            ],
            [
                'week_number' => 4, 'day_of_week' => 5, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Palak Dosa, Soya Gravy, Carrot & Cucumber",
                'calories_kcal' => 420, 'protein_g' => 16, 'carbs_g' => 50, 'fat_g' => 13, 'fiber_g' => 7,
                'ingredients_list' => "Palak Dosa, Soya Gravy, Carrot & Cucumber",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Soy",
            ],
            [
                'week_number' => 4, 'day_of_week' => 6, 'meal_slot' => 'Dinner', 'meal_preference' => 'Non-Veg',
                'meal_name' => "Chicken Shawarma with lots of vegetables",
                'calories_kcal' => 480, 'protein_g' => 36, 'carbs_g' => 38, 'fat_g' => 16, 'fiber_g' => 6,
                'ingredients_list' => "Chicken Shawarma with lots of vegetables",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Whole Wheat Gluten",
            ],
            [
                'week_number' => 4, 'day_of_week' => 6, 'meal_slot' => 'Dinner', 'meal_preference' => 'Veg',
                'meal_name' => "Paneer Shawarma with lots of vegetables",
                'calories_kcal' => 520, 'protein_g' => 20, 'carbs_g' => 40, 'fat_g' => 26, 'fiber_g' => 6,
                'ingredients_list' => "Paneer Shawarma with lots of vegetables",
                'dietary_tags' => "Macro-Counted \u2022 Zero Refined Sugar \u2022 Plant & Dairy Clean Energy",
                'prep_notes' => "Prepared fresh in Fit Panther Erode cloud kitchen using cold-pressed groundnut/olive oil, weighed protein portions, flash-chilled & sealed for safe delivery.",
                'allergen_info' => "Contains Dairy (Paneer/Curd \u2014 Dairy-Free Swap Available) | Contains Whole Wheat Gluten",
            ],
        ];

        foreach ($rotatingScheduleRows as $row) {
            RotatingMenuSchedule::updateOrCreate(
                [
                    'week_number'     => $row['week_number'],
                    'day_of_week'     => $row['day_of_week'],
                    'meal_slot'       => $row['meal_slot'],
                    'meal_preference' => $row['meal_preference'],
                ],
                [
                    'meal_name'        => $row['meal_name'],
                    'calories_kcal'    => $row['calories_kcal'],
                    'protein_g'        => $row['protein_g'],
                    'carbs_g'          => $row['carbs_g'],
                    'fat_g'            => $row['fat_g'],
                    'fiber_g'          => $row['fiber_g'],
                    'ingredients_list' => $row['ingredients_list'],
                    'dietary_tags'     => $row['dietary_tags'],
                    'prep_notes'       => $row['prep_notes'],
                    'allergen_info'    => $row['allergen_info'],
                    'status'           => Status::ACTIVE,
                ]
            );
        }

        // 4. Seed Admin sidebar sub-menus & permissions (placed at top right after Items)
        Menu::where('url', 'dashboard')->update(['priority' => 5, 'status' => 1]);
        Menu::where('url', 'items')->update(['priority' => 10, 'status' => 1]);
        Menu::whereIn('url', [
            'dining-tables',
            'subscribers',
            'meal-subscriptions',
            'meal-subscriptions/leads',
            'meal-subscriptions/subscribers',
            'meal-subscriptions/kitchen',
            'meal-subscriptions/meal-planning',
            'meal-subscriptions/plans',
        ])->update(['status' => 0, 'priority' => 999]);
        Menu::where('language', 'meal_subscriptions')->where('url', '#')->update(['status' => 0, 'priority' => 999]);

        $parentMenu = Menu::create([
            'name'     => 'Meal Subscriptions',
            'language' => 'meal_subscriptions',
            'url'      => '#',
            'icon'     => 'lab lab-reserve-line',
            'priority' => 15,
            'status'   => 1,
            'parent'   => 0,
        ]);

        foreach ([
            ['name' => 'New Leads (CRM)', 'language' => 'meal_subscription_leads', 'url' => 'meal-subscriptions/leads', 'icon' => 'fa-solid fa-user-plus'],
            ['name' => 'Active Subscribers', 'language' => 'meal_subscription_subscribers', 'url' => 'meal-subscriptions/subscribers', 'icon' => 'fa-solid fa-users'],
            ['name' => 'Kitchen Dashboard', 'language' => 'meal_subscription_kitchen', 'url' => 'meal-subscriptions/kitchen', 'icon' => 'fa-solid fa-fire-burner'],
            ['name' => 'Meal Planning', 'language' => 'meal_subscription_planning', 'url' => 'meal-subscriptions/meal-planning', 'icon' => 'fa-regular fa-calendar-days'],
            ['name' => 'Subscription Plans', 'language' => 'meal_subscription_plans', 'url' => 'meal-subscriptions/plans', 'icon' => 'fa-solid fa-sliders'],
        ] as $childRow) {
            Menu::create(array_merge($childRow, [
                'priority' => 15,
                'status'   => 1,
                'parent'   => $parentMenu->id,
            ]));
        }

        $perm = Permission::firstOrCreate(
            ['name' => 'meal-subscriptions', 'guard_name' => 'sanctum'],
            [
                'title'  => 'Meal Subscriptions',
                'url'    => 'meal-subscriptions',
                'parent' => 0,
            ]
        );

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (['Admin', 'Branch Manager', 'Chef'] as $roleName) {
            $role = Role::where('name', $roleName)->where('guard_name', 'sanctum')->first();
            if ($role && !$role->hasPermissionTo($perm)) {
                $role->givePermissionTo($perm);
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 5. Seed 5 realistic Erode subscribers (idempotent via google_form_response_id)
        $today = Carbon::now(MealSubscriptionService::TZ)->toDateString();
        $yesterday = Carbon::yesterday(MealSubscriptionService::TZ)->toDateString();
        $fiveDaysAgo = Carbon::now(MealSubscriptionService::TZ)->subDays(5)->toDateString();

        // Lead 1: Google Form Trial lead with UPI QR verification pending
        $service->ingestLead([
            'google_form_response_id'        => 'seed-fp-trial-01',
            'Name'                           => 'Arjun Karthik',
            'Age'                            => '27',
            'Fitness Goal'                   => 'Hitting my daily protein requirement',
            'GENDER'                         => 'MALE',
            'Height & Weight'                => '176 cm / 74 kg',
            'Meal Preference'                => 'Non-Veg',
            'Any Allergies & Foods to Avoid' => 'None',
            'Medical Conditions'             => 'Nothing',
            'Starting Date'                  => Carbon::tomorrow(MealSubscriptionService::TZ)->toDateString(),
            'Meal Plan'                      => '1 Meal/Day',
            'Duration'                       => '4 Days',
            'Meal Type'                      => 'Lunch',
            'Delivery Address:'              => '42, VOC Park Road, Near Bus Stand, Erode 638001',
            'latitude'                       => '11.3428',
            'longitude'                      => '77.7219',
            'Phone Number'                   => '9842201101',
            'is_trial'                       => true,
            'payment_method'                 => 'upi_qr',
            'utr_reference'                  => 'UTR435190882311',
        ], 'google_form');

        // Lead 2: Customer Portal Monthly Lunch & Dinner active subscriber with Allergy Flag
        $sub2 = $service->ingestLead([
            'google_form_response_id'        => 'seed-fp-monthly-allergy-02',
            'Name'                           => 'Priya Dharshini',
            'Age'                            => '31',
            'Fitness Goal'                   => 'Weight Loss',
            'GENDER'                         => 'FEMALE',
            'Height & Weight'                => '162 cm / 68 kg',
            'Meal Preference'                => 'Veg',
            'Any Allergies & Foods to Avoid' => 'Peanuts, Cashews, Spicy Red Chilli',
            'Medical Conditions'             => 'Lactose Intolerance / Milk Allergy',
            'Starting Date'                  => $today,
            'Meal Plan'                      => '2 Meal/Day',
            'Duration'                       => '30  Days',
            'Meal Type'                      => 'Lunch & Dinner',
            'Delivery Address:'              => '18, Perundurai Road, Collectorate Opp, Erode 638011',
            'latitude'                       => '11.3352',
            'longitude'                      => '77.7018',
            'Phone Number'                   => '9842202202',
            'payment_method'                 => 'gateway',
        ], 'customer_portal');
        if ($sub2->status !== 'active') {
            $service->activateSubscription($sub2, 1, ['payment_method' => 'gateway', 'payment_reference' => 'RZP_DEMO_9902']);
        }

        // Lead 3: Weekly Non-Veg with per-lead custom 10:00 AM Lunch cutoff override
        $sub3 = $service->ingestLead([
            'google_form_response_id'        => 'seed-fp-weekly-custom-03',
            'Name'                           => 'Vikram Senthil',
            'Age'                            => '29',
            'Fitness Goal'                   => 'Gaining weight / Bulking',
            'GENDER'                         => 'MALE',
            'Height & Weight'                => '180 cm / 78 kg',
            'Meal Preference'                => 'Non-Veg',
            'Any Allergies & Foods to Avoid' => 'No Mushroom',
            'Medical Conditions'             => 'Nothing',
            'Starting Date'                  => $today,
            'Meal Plan'                      => '1 Meal/Day',
            'Duration'                       => '7  Days',
            'Meal Type'                      => 'Lunch',
            'Delivery Address:'              => '77, Nasiyanur Road, Manickampalayam, Erode 638011',
            'latitude'                       => '11.3621',
            'longitude'                      => '77.7052',
            'Phone Number'                   => '9842203303',
        ], 'google_form');
        if ($sub3->status !== 'active') {
            $sub3 = $service->activateSubscription($sub3, 1, ['payment_method' => 'upi_qr', 'utr_reference' => 'UTR435112009911']);
            $service->updateLeadOverrides($sub3, [
                'custom_lunch_cutoff'    => '10:00:00',
                'custom_delivery_window' => '12:30 PM - 1:30 PM',
            ]);
        }

        // Lead 4: Expiring Soon subscriber (2 meals remaining)
        $sub4 = $service->ingestLead([
            'google_form_response_id'        => 'seed-fp-expiring-04',
            'Name'                           => 'Divya Bharathi',
            'Age'                            => '26',
            'Fitness Goal'                   => 'Eating Healthy',
            'GENDER'                         => 'FEMALE',
            'Height & Weight'                => '165 cm / 58 kg',
            'Meal Preference'                => 'Both',
            'Any Allergies & Foods to Avoid' => 'None',
            'Medical Conditions'             => 'Thyroid Issues',
            'Starting Date'                  => $fiveDaysAgo,
            'Meal Plan'                      => '1 Meal/Day',
            'Duration'                       => '7  Days',
            'Meal Type'                      => 'Dinner',
            'Delivery Address:'              => '104, Thindal Medu, Perundurai Road, Erode 638012',
            'latitude'                       => '11.3218',
            'longitude'                      => '77.6749',
            'Phone Number'                   => '9842204404',
        ], 'customer_portal');
        if ($sub4->status !== 'active') {
            $sub4 = $service->activateSubscription($sub4, 1, ['payment_method' => 'gateway', 'payment_reference' => 'RZP_DEMO_9904']);
            $pastRows = $sub4->dailyDeliveries()->orderBy('delivery_date')->take(5)->get();
            foreach ($pastRows as $row) {
                $service->updateDeliveryStatus($row, 'delivered', 4);
            }
        }

        // Lead 5: Active subscriber with today's Lunch skipped & end_date extended
        $sub5 = $service->ingestLead([
            'google_form_response_id'        => 'seed-fp-skipped-05',
            'Name'                           => 'Sathish Kumar',
            'Age'                            => '34',
            'Fitness Goal'                   => 'Weight Loss',
            'GENDER'                         => 'MALE',
            'Height & Weight'                => '172 cm / 84 kg',
            'Meal Preference'                => 'Non-Veg',
            'Any Allergies & Foods to Avoid' => 'None',
            'Medical Conditions'             => 'Diabetes (Sugar)',
            'Starting Date'                  => $yesterday,
            'Meal Plan'                      => '1 Meal/Day',
            'Duration'                       => '14 Days',
            'Meal Type'                      => 'Lunch',
            'Delivery Address:'              => '9, Brough Road, Erode Fort, Erode 638001',
            'latitude'                       => '11.3442',
            'longitude'                      => '77.7279',
            'Phone Number'                   => '9842205505',
        ], 'google_form');
        if ($sub5->status !== 'active') {
            $sub5 = $service->activateSubscription($sub5, 1, ['payment_method' => 'upi_qr', 'utr_reference' => 'UTR435188812345']);
            try {
                $service->requestSkip($sub5, $today, 'Lunch', 'Out of town in Salem today', true);
            } catch (\Throwable) {
                // ignore if non-delivery day
            }
        }
    }
}
