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

        // 3. Seed 4-week rotating menu (Weeks 1-4, Mon-Sat, Lunch & Dinner, Veg & Non-Veg)
        $nonVegMeals = [
            ['Royal Flank Steak', 610, 48, 38, 22],
            ['Berry Glazed Salmon', 520, 44, 34, 19],
            ['Wild Rice Chicken Bowl', 495, 45, 46, 12],
            ['Turkey Macro Lean Burger', 540, 40, 42, 16],
            ['Grilled Herb Chicken & Quinoa', 480, 46, 40, 11],
            ['Pepper Garlic Chicken Stir-Fry', 460, 43, 36, 13],
        ];
        $vegMeals = [
            ['Sesame Veggie Bowl', 410, 22, 52, 11],
            ['Lavender Tofu Salad', 410, 26, 30, 18],
            ['Paneer Tikka Quinoa Bowl', 470, 32, 38, 17],
            ['Edamame Chickpea Protein Box', 430, 25, 48, 12],
            ['Roasted Tofu & Broccoli Rice', 420, 28, 44, 13],
            ['Mediterranean Hummus & Falafel Bowl', 445, 21, 50, 16],
        ];

        for ($week = 1; $week <= 4; $week++) {
            for ($day = 1; $day <= 6; $day++) {
                $nvIdx = ($week + $day) % count($nonVegMeals);
                $nvDinnerIdx = ($week + $day + 2) % count($nonVegMeals);
                $vIdx = ($week + $day) % count($vegMeals);
                $vDinnerIdx = ($week + $day + 3) % count($vegMeals);

                $slots = [
                    ['Lunch', 'Non-Veg', $nonVegMeals[$nvIdx]],
                    ['Dinner', 'Non-Veg', $nonVegMeals[$nvDinnerIdx]],
                    ['Lunch', 'Veg', $vegMeals[$vIdx]],
                    ['Dinner', 'Veg', $vegMeals[$vDinnerIdx]],
                ];

                foreach ($slots as [$slot, $pref, $m]) {
                    RotatingMenuSchedule::updateOrCreate(
                        [
                            'week_number'     => $week,
                            'day_of_week'     => $day,
                            'meal_slot'       => $slot,
                            'meal_preference' => $pref,
                        ],
                        [
                            'meal_name'     => $m[0],
                            'calories_kcal' => $m[1],
                            'protein_g'     => $m[2],
                            'carbs_g'       => $m[3],
                            'fat_g'         => $m[4],
                            'status'        => Status::ACTIVE,
                        ]
                    );
                }
            }
        }

        // 4. Seed Admin sidebar menu & permissions
        $menu = Menu::firstOrCreate(
            ['url' => 'meal-subscriptions'],
            [
                'name'     => 'Meal Subscriptions',
                'language' => 'meal_subscriptions',
                'icon'     => 'lab lab-reserve-line',
                'priority' => 95,
                'status'   => 1,
                'parent'   => 0,
            ]
        );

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
