<?php

namespace Tests\Feature;

use App\Enums\Status;
use App\Models\Branch;
use App\Models\MealSubscription;
use App\Models\SubscriptionSetting;
use App\Models\User;
use App\Services\MealSubscriptionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MealSubscriptionFlowTest extends TestCase
{
    use RefreshDatabase;

    private string $apiKey;
    private User $admin;
    private User $driver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->apiKey = (string) env('VITE_API_KEY', 'b6d68vy2-m7g5-20r0-5275-h103w73453q120');

        if (!file_exists(storage_path('installed'))) {
            file_put_contents(storage_path('installed'), 'test');
        }

        Branch::create([
            'name'      => 'Erode Main',
            'email'     => 'erode@food.animazon.in',
            'phone'     => '+919842212345',
            'latitude'  => '11.3410',
            'longitude' => '77.7172',
            'zone'      => '[]',
            'city'      => 'Erode',
            'state'     => 'Tamil Nadu',
            'zip_code'  => '638001',
            'address'   => 'Perundurai Road, Erode',
            'status'    => Status::ACTIVE,
        ]);

        SubscriptionSetting::create([
            'branch_id'              => 1,
            'lunch_cutoff_time'      => '09:30:00',
            'dinner_cutoff_time'     => '16:00:00',
            'default_trial_days'     => 4,
            'default_trial_meals'    => 4,
            'default_trial_price'    => 1000,
            'delivery_days_mask'     => '1,2,3,4,5,6,7',
            'upi_id'                 => 'fitpanther@upi',
        ]);

        $adminRole = Role::create(['name' => 'Admin', 'guard_name' => 'sanctum']);
        Role::create(['name' => 'Customer', 'guard_name' => 'sanctum']);
        $driverRole = Role::create(['name' => 'Delivery Boy', 'guard_name' => 'sanctum']);

        $perm = Permission::create([
            'title'      => 'Meal Subscriptions',
            'name'       => 'meal-subscriptions',
            'guard_name' => 'sanctum',
            'url'        => 'meal-subscriptions',
            'parent'     => 0,
        ]);
        $adminRole->givePermissionTo($perm);

        $this->admin = User::create([
            'name'     => 'Admin',
            'email'    => 'admin@example.com',
            'username' => 'admin',
            'phone'    => '9000000001',
            'password' => Hash::make('123456'),
            'status'   => Status::ACTIVE,
        ]);
        $this->admin->assignRole($adminRole);

        $this->driver = User::create([
            'name'     => 'Rider',
            'email'    => 'deliveryboy@example.com',
            'username' => 'rider',
            'phone'    => '9000000002',
            'password' => Hash::make('123456'),
            'status'   => Status::ACTIVE,
        ]);
        $this->driver->assignRole($driverRole);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_google_form_webhook_ingests_14_fields_and_is_idempotent(): void
    {
        $payload = [
            'google_form_response_id'        => 'gf-resp-1001',
            'Name'                           => 'Kavin Raj',
            'Age'                            => '29',
            'Fitness Goal'                   => 'Hitting my daily protein requirement',
            'GENDER'                         => 'MALE',
            'Height & Weight'                => '178 cm / 75 kg',
            'Meal Preference'                => 'Non-Veg',
            'Any Allergies & Foods to Avoid' => 'Peanuts, Shellfish',
            'Medical Conditions'             => 'Nothing',
            'Starting Date'                  => '2026-12-14',
            'Meal Plan'                      => '1 Meal/Day',
            'Duration'                       => '4 Days',
            'Meal Type'                      => 'Lunch',
            'Delivery Address:'              => '15, VOC Park Street, Erode 638001',
            'Phone Number'                   => '+91 98422 99887',
        ];

        $res1 = $this->postJson('/api/webhooks/google-form-lead', $payload);
        $res1->assertStatus(201)->assertJsonPath('data.is_trial', true);

        $res2 = $this->postJson('/api/webhooks/google-form-lead', $payload);
        $res2->assertStatus(201);

        $this->assertDatabaseCount('meal_subscriptions', 1);
        $this->assertDatabaseHas('customer_health_profiles', [
            'fitness_goal'    => 'Hitting my daily protein requirement',
            'allergies_avoid' => 'Peanuts, Shellfish',
        ]);
    }

    public function test_upi_qr_proof_and_admin_verify_activate_and_rider_delivery_decrement(): void
    {
        $headers = ['x-api-key' => $this->apiKey];

        // Customer onboard via Customer Portal
        $onboard = $this->postJson('/api/frontend/meal-subscriptions/onboard', [
            'name'             => 'Meera Devi',
            'phone'            => '9842255443',
            'age'              => 26,
            'gender'           => 'FEMALE',
            'fitness_goal'     => 'Weight Loss',
            'height_weight'    => '160 cm / 64 kg',
            'meal_preference'  => 'Veg',
            'allergies_avoid'  => 'None',
            'medical_conditions' => 'Nothing',
            'start_date'       => '2026-12-14',
            'meals_per_day'    => '1 Meal/Day',
            'duration_days'    => 7,
            'meal_slot'        => 'Lunch',
            'delivery_address' => '21, Perundurai Rd, Erode',
            'payment_method'   => 'upi_qr',
        ], $headers);
        $onboard->assertStatus(201);
        $subId = $onboard->json('data.id');
        $customer = User::findOrFail($onboard->json('data.user_id'));

        // Customer submits UPI UTR proof
        $proofRes = $this->actingAs($customer, 'sanctum')->postJson(
            "/api/frontend/meal-subscriptions/{$subId}/payment",
            ['payment_method' => 'upi_qr', 'utr_reference' => 'UTR99887766'],
            $headers
        );
        $proofRes->assertStatus(200)->assertJsonPath('data.payment_status', 'verification_pending');

        // Admin verifies and activates
        $verifyRes = $this->actingAs($this->admin, 'sanctum')->postJson(
            "/api/admin/meal-subscriptions/{$subId}/verify-activate",
            ['amount_paid' => 1540],
            $headers
        );
        $verifyRes->assertStatus(200)
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.meals_remaining', 7);

        $sub = MealSubscription::with('dailyDeliveries')->findOrFail($subId);
        $firstDelivery = $sub->dailyDeliveries->first();
        $this->assertNotNull($firstDelivery);

        // Rider marks delivery as delivered -> decrements meals_remaining to 6
        $delivRes = $this->actingAs($this->driver, 'sanctum')->postJson(
            "/api/frontend/meal-subscriptions/delivery-partner/{$firstDelivery->id}/status",
            ['status' => 'delivered'],
            $headers
        );
        $delivRes->assertStatus(200)->assertJsonPath('data.status', 'delivered');

        $sub->refresh();
        $this->assertSame(1, $sub->meals_consumed);
        $this->assertSame(6, $sub->meals_remaining);
    }

    public function test_per_slot_cutoff_and_per_lead_override_precedence(): void
    {
        $headers = ['x-api-key' => $this->apiKey];
        Carbon::setTestNow(Carbon::create(2026, 12, 14, 8, 30, 0, MealSubscriptionService::TZ));

        $onboard = $this->postJson('/api/frontend/meal-subscriptions/onboard', [
            'name'             => 'Surya Prakash',
            'phone'            => '9842277665',
            'age'              => 30,
            'gender'           => 'MALE',
            'fitness_goal'     => 'Eating Healthy',
            'height_weight'    => '174 cm / 70 kg',
            'meal_preference'  => 'Non-Veg',
            'allergies_avoid'  => 'None',
            'medical_conditions' => 'Nothing',
            'start_date'       => '2026-12-14',
            'meals_per_day'    => '1 Meal/Day',
            'duration_days'    => 7,
            'meal_slot'        => 'Lunch',
            'delivery_address' => '88, Thindal, Erode',
        ], $headers);
        $subId = $onboard->json('data.id');
        $customer = User::findOrFail($onboard->json('data.user_id'));

        $this->actingAs($this->admin, 'sanctum')->postJson(
            "/api/admin/meal-subscriptions/{$subId}/verify-activate",
            [],
            $headers
        )->assertStatus(200);

        $beforeEnd = MealSubscription::findOrFail($subId)->end_date->toDateString();

        // 8:30 AM IST < 9:30 AM global Lunch cutoff -> succeeds and extends end_date
        $skipOk = $this->actingAs($customer, 'sanctum')->postJson(
            "/api/frontend/meal-subscriptions/{$subId}/skip",
            ['skip_date' => '2026-12-14', 'meal_slot' => 'Lunch', 'reason' => 'Travel'],
            $headers
        );
        $skipOk->assertStatus(200);
        $afterEnd = MealSubscription::findOrFail($subId)->end_date->toDateString();
        $this->assertGreaterThan($beforeEnd, $afterEnd);

        // Move clock to 10:15 AM IST (> 9:30 AM global cutoff) for Dec 15
        Carbon::setTestNow(Carbon::create(2026, 12, 15, 10, 15, 0, MealSubscriptionService::TZ));
        $skipFail = $this->actingAs($customer, 'sanctum')->postJson(
            "/api/frontend/meal-subscriptions/{$subId}/skip",
            ['skip_date' => '2026-12-15', 'meal_slot' => 'Lunch'],
            $headers
        );
        $skipFail->assertStatus(422);

        // Apply per-lead custom_lunch_cutoff = 11:00:00 -> now 10:15 AM succeeds
        $this->actingAs($this->admin, 'sanctum')->putJson(
            "/api/admin/meal-subscriptions/{$subId}/overrides",
            ['custom_lunch_cutoff' => '11:00:00'],
            $headers
        )->assertStatus(200);

        $skipCustomOk = $this->actingAs($customer, 'sanctum')->postJson(
            "/api/frontend/meal-subscriptions/{$subId}/skip",
            ['skip_date' => '2026-12-15', 'meal_slot' => 'Lunch'],
            $headers
        );
        $skipCustomOk->assertStatus(200);
    }

    public function test_admin_customizer_plans_and_promo_code_calculation(): void
    {
        $headers = ['x-api-key' => $this->apiKey];

        // Admin configures calculator bounds, rates, promo code & custom plan cards
        $updateRes = $this->actingAs($this->admin, 'sanctum')->postJson(
            '/api/admin/meal-subscriptions/settings',
            [
                'trial_rate_per_meal'    => 250,
                'weekly_rate_per_meal'   => 220,
                'biweekly_rate_per_meal' => 210,
                'monthly_rate_per_meal'  => 200,
                'slider_min_days'        => 1,
                'slider_max_days'        => 90,
                'delivery_radius_km'     => 20,
                'promo_code'             => 'PURPLE15',
                'promo_discount_percent' => 15,
                'custom_plans_json'      => json_encode([
                    [
                        'code'          => 'monthly',
                        'name'          => 'Monthly Plan',
                        'days'          => 24,
                        'rate_per_meal' => 200,
                        'badge'         => 'Best Value',
                        'description'   => 'Fit Panther Monthly Plan',
                        'enabled'       => true,
                    ],
                ]),
            ],
            $headers
        );
        $updateRes->assertStatus(200)
            ->assertJsonPath('data.slider_max_days', 90)
            ->assertJsonPath('data.promo_code', 'PURPLE15');

        // Public config serves Fit Panther custom plans & settings
        $configRes = $this->getJson('/api/frontend/meal-subscriptions/config', $headers);
        $configRes->assertStatus(200)
            ->assertJsonPath('data.settings.promo_code', 'PURPLE15')
            ->assertJsonPath('data.plans.0.code', 'monthly');

        // Customer onboards for 24 days @ 200/meal = 4800 - 15% (PURPLE15) = 4080
        $onboardRes = $this->postJson('/api/frontend/meal-subscriptions/onboard', [
            'name'               => 'Arjun Karthik',
            'phone'              => '9842211223',
            'age'                => 27,
            'gender'             => 'MALE',
            'fitness_goal'       => 'Lean Muscle Growth',
            'height_weight'      => '176 cm / 74 kg',
            'meal_preference'    => 'Non-Veg',
            'allergies_avoid'    => 'None',
            'medical_conditions' => 'Nothing',
            'start_date'         => '2026-12-14',
            'meals_per_day'      => '1 Meal/Day',
            'duration_days'      => 24,
            'plan_code'          => 'monthly',
            'meal_slot'          => 'Lunch',
            'delivery_address'   => '789 Perundurai Road, Erode',
            'promo_code'         => 'PURPLE15',
        ], $headers);
        $onboardRes->assertStatus(201);
        $this->assertEquals(4080.0, (float) $onboardRes->json('data.total_amount'));
    }

    public function test_admin_can_create_subscriber_and_edit_rotating_menu(): void
    {
        $headers = ['x-api-key' => $this->apiKey];

        $createRes = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/meal-subscriptions', [
            'name'             => 'Tamilarasan Mani',
            'phone'            => '9842288776',
            'plan_code'        => 'weekly_7d',
            'duration_days'    => 7,
            'meal_preference'  => 'Veg',
            'meal_slot'        => 'Lunch',
            'start_date'       => '2026-12-14',
            'delivery_address' => '789 Perundurai Road, Erode',
            'activate_now'     => true,
        ], $headers);

        $createRes->assertStatus(201)->assertJsonPath('data.status', 'active');

        $menuRow = \App\Models\RotatingMenuSchedule::create([
            'week_number'     => 1,
            'day_of_week'     => 1,
            'meal_slot'       => 'Lunch',
            'meal_preference' => 'Veg',
            'meal_name'       => 'Millet Pulao',
            'calories_kcal'   => 480,
            'protein_g'       => 24,
            'carbs_g'         => 56,
            'fat_g'           => 12,
            'status'          => Status::ACTIVE,
        ]);

        $menuRes = $this->actingAs($this->admin, 'sanctum')->putJson(
            "/api/admin/meal-subscriptions/rotating-menu/{$menuRow->id}",
            [
                'meal_name'     => 'Foxtail Millet Pulao & Paneer',
                'calories_kcal' => 520,
                'protein_g'     => 28,
                'carbs_g'       => 54,
                'fat_g'         => 16,
                'fiber_g'       => 9,
            ],
            $headers
        );

        $menuRes->assertStatus(200)
            ->assertJsonPath('data.meal_name', 'Foxtail Millet Pulao & Paneer')
            ->assertJsonPath('data.protein_g', 28);
    }

    public function test_meal_planner_dish_swap_cutoff_and_goal_auto_plan(): void
    {
        $headers = ['x-api-key' => $this->apiKey];

        $defaultDish = \App\Models\RotatingMenuSchedule::create([
            'week_number'     => 1,
            'day_of_week'     => 1,
            'meal_slot'       => 'Lunch',
            'meal_preference' => 'Non-Veg',
            'meal_name'       => 'Chettinad Chicken & Red Rice',
            'calories_kcal'   => 480,
            'protein_g'       => 32,
            'carbs_g'         => 48,
            'fat_g'           => 14,
            'fiber_g'         => 7,
            'status'          => Status::ACTIVE,
        ]);

        $swapDish = \App\Models\RotatingMenuSchedule::create([
            'week_number'     => 2,
            'day_of_week'     => 3,
            'meal_slot'       => 'Lunch',
            'meal_preference' => 'Non-Veg',
            'meal_name'       => 'Peri Peri Chicken & Foxtail Millet',
            'calories_kcal'   => 510,
            'protein_g'       => 44,
            'carbs_g'         => 42,
            'fat_g'           => 13,
            'fiber_g'         => 8,
            'status'          => Status::ACTIVE,
        ]);

        // Force past-cutoff timestamp today in IST (10:15 AM > 09:30 AM default lunch cutoff)
        Carbon::setTestNow(Carbon::parse('2026-12-14 10:15:00', MealSubscriptionService::TZ));

        $customer = User::create([
            'name'     => 'Karthik Raja',
            'email'    => 'karthik@example.com',
            'username' => 'karthik99',
            'phone'    => '9842209988',
            'password' => Hash::make('123456'),
            'status'   => Status::ACTIVE,
        ]);
        $customer->assignRole('Customer');

        $onboardRes = $this->actingAs($customer, 'sanctum')->postJson('/api/frontend/meal-subscriptions/onboard', [
            'name'             => 'Karthik Raja',
            'email'            => 'karthik@example.com',
            'phone'            => '9842209988',
            'plan_code'        => 'trial',
            'meal_preference'  => 'Non-Veg',
            'meals_per_day'    => 1,
            'duration_days'    => 4,
            'meal_slot'        => 'Lunch',
            'start_date'       => '2026-12-14',
            'delivery_address' => 'Perundurai Road, Erode',
            'payment_method'   => 'gateway',
            'utr_reference'    => 'TEST-PLANNER-01',
        ], $headers);

        $onboardRes->assertStatus(201);
        $subId = (int) $onboardRes->json('data.id');
        $deliveries = $onboardRes->json('data.daily_deliveries');
        $this->assertNotEmpty($deliveries);

        $todayDelivery = collect($deliveries)->firstWhere('delivery_date', '2026-12-14');
        $futureDelivery = collect($deliveries)->firstWhere('delivery_date', '2026-12-15');
        $this->assertNotNull($todayDelivery);
        $this->assertNotNull($futureDelivery);
        $this->assertNotEmpty($futureDelivery['planned_meal_name']);

        // 1. Customer cannot swap today's lunch after 09:30 AM cutoff
        $cutoffFail = $this->actingAs($customer, 'sanctum')->postJson(
            "/api/frontend/meal-subscriptions/{$subId}/planner/customize",
            [
                'delivery_id'      => $todayDelivery['id'],
                'rotating_menu_id' => $swapDish->id,
            ],
            $headers
        );
        $cutoffFail->assertStatus(422);

        // 2. Customer CAN swap tomorrow's meal + attach cooking note
        $swapRes = $this->actingAs($customer, 'sanctum')->postJson(
            "/api/frontend/meal-subscriptions/{$subId}/planner/customize",
            [
                'delivery_id'         => $futureDelivery['id'],
                'rotating_menu_id'    => $swapDish->id,
                'customization_notes' => 'Less spice, extra lime',
            ],
            $headers
        );
        $swapRes->assertStatus(200);
        $updatedFuture = collect($swapRes->json('data.daily_deliveries'))->firstWhere('id', $futureDelivery['id']);
        $this->assertSame('Peri Peri Chicken & Foxtail Millet', $updatedFuture['planned_meal_name']);
        $this->assertSame('Less spice, extra lime', $updatedFuture['customization_notes']);
        $this->assertTrue((bool) $updatedFuture['is_customized']);

        // 3. Customer 1-click Auto-Plan (high_protein) rotates across top high-protein dishes for future days
        $autoRes = $this->actingAs($customer, 'sanctum')->postJson(
            "/api/frontend/meal-subscriptions/{$subId}/planner/auto-plan",
            ['strategy' => 'high_protein'],
            $headers
        );
        $autoRes->assertStatus(200);
        $autoDeliveries = collect($autoRes->json('data.daily_deliveries'));
        $autoDay2 = $autoDeliveries->firstWhere('delivery_date', '2026-12-15');
        $autoDay3 = $autoDeliveries->firstWhere('delivery_date', '2026-12-16');
        $this->assertSame('Goal Planner: High Protein', $autoDay2['customization_notes']);
        $this->assertSame('Peri Peri Chicken & Foxtail Millet', $autoDay3['planned_meal_name']);
        $this->assertSame('Goal Planner: High Protein', $autoDay3['customization_notes']);

        // 4. Admin can override even today's past-cutoff box & swap dish + note
        $adminSwap = $this->actingAs($this->admin, 'sanctum')->postJson(
            "/api/admin/meal-subscriptions/{$subId}/planner/customize",
            [
                'delivery_id'         => $todayDelivery['id'],
                'rotating_menu_id'    => $defaultDish->id,
                'customization_notes' => 'Pack lukewarm per trainer call',
            ],
            $headers
        );
        $adminSwap->assertStatus(200);
        $updatedToday = collect($adminSwap->json('data.daily_deliveries'))->firstWhere('id', $todayDelivery['id']);
        $this->assertSame('Chettinad Chicken & Red Rice', $updatedToday['planned_meal_name']);
        $this->assertSame('Pack lukewarm per trainer call', $updatedToday['customization_notes']);

        Carbon::setTestNow();
    }

    public function test_admin_can_add_recipe_with_macros_and_micros_and_plan_week_slot(): void
    {
        $headers = ['x-api-key' => $this->apiKey];

        $createRes = $this->actingAs($this->admin, 'sanctum')->postJson(
            '/api/admin/meal-subscriptions/rotating-menu',
            [
                'week_number'     => 1,
                'day_of_week'     => 4,
                'meal_slot'       => 'Lunch',
                'meal_preference' => 'Veg',
                'meal_name'       => 'Kambu Millet Khichdi, Paneer Tikka & Palak',
                'calories_kcal'   => 540,
                'protein_g'       => 30,
                'carbs_g'         => 52,
                'fat_g'           => 15,
                'fiber_g'         => 11,
                'micronutrients'  => [
                    'iron_mg'         => 6.4,
                    'calcium_mg'      => 240,
                    'vitamin_c_mg'    => 36,
                    'magnesium_mg'    => 110,
                    'vitamin_b12_mcg' => 0.9,
                ],
                'dietary_tags'    => 'High Fiber • Iron Rich',
            ],
            $headers
        );

        $createRes->assertStatus(201)
            ->assertJsonPath('data.meal_name', 'Kambu Millet Khichdi, Paneer Tikka & Palak')
            ->assertJsonPath('data.micronutrients.iron_mg', 6.4)
            ->assertJsonPath('data.micronutrients.calcium_mg', 240);

        $recipeId = (int) $createRes->json('data.id');

        // Drag & drop recipe onto Week 2 Day 5 Dinner Veg slot
        $dropRes = $this->actingAs($this->admin, 'sanctum')->postJson(
            '/api/admin/meal-subscriptions/rotating-menu/plan-slot',
            [
                'week_number'     => 2,
                'day_of_week'     => 5,
                'meal_slot'       => 'Dinner',
                'meal_preference' => 'Veg',
                'source_menu_id'  => $recipeId,
            ],
            $headers
        );

        $dropRes->assertStatus(200)
            ->assertJsonPath('data.week_number', 2)
            ->assertJsonPath('data.day_of_week', 5)
            ->assertJsonPath('data.meal_slot', 'Dinner')
            ->assertJsonPath('data.meal_name', 'Kambu Millet Khichdi, Paneer Tikka & Palak')
            ->assertJsonPath('data.micronutrients.vitamin_c_mg', 36);
    }

    public function test_individual_recipes_mix_and_match_auto_calculates_per_meal_macros_and_micros(): void
    {
        $headers = ['x-api-key' => $this->apiKey];

        // 1. Admin creates two standalone walk-in-orderable recipes with full macros + micros
        $chickenRes = $this->actingAs($this->admin, 'sanctum')->postJson(
            '/api/admin/meal-subscriptions/recipes',
            [
                'name'            => 'Herb Grilled Chicken 150g',
                'price'           => 199,
                'meal_preference' => 'Non-Veg',
                'recipe_role'     => 'protein',
                'serving_size'    => '150g',
                'calories_kcal'   => 260,
                'protein_g'       => 36,
                'carbs_g'         => 2,
                'fat_g'           => 10,
                'fiber_g'         => 0,
                'micronutrients'  => [
                    'iron_mg'         => 1.8,
                    'vitamin_b12_mcg' => 0.7,
                ],
                'allergen_info'   => 'High Protein',
            ],
            $headers
        );
        $chickenRes->assertStatus(201)->assertJsonPath('data.is_recipe', true);
        $chickenId = (int) $chickenRes->json('data.id');

        $milletRes = $this->actingAs($this->admin, 'sanctum')->postJson(
            '/api/admin/meal-subscriptions/recipes',
            [
                'name'            => 'Foxtail Millet Bowl 150g',
                'price'           => 79,
                'meal_preference' => 'Veg',
                'recipe_role'     => 'base',
                'serving_size'    => '150g',
                'calories_kcal'   => 180,
                'protein_g'       => 6,
                'carbs_g'         => 34,
                'fat_g'           => 2,
                'fiber_g'         => 5,
                'micronutrients'  => [
                    'magnesium_mg' => 42,
                    'calcium_mg'   => 30,
                ],
                'allergen_info'   => 'Gluten-Free Millet',
            ],
            $headers
        );
        $milletRes->assertStatus(201)->assertJsonPath('data.is_recipe', true);
        $milletId = (int) $milletRes->json('data.id');

        // Verify individual recipes appear in walk-in catalog & subscription config
        $catalogRes = $this->getJson('/api/frontend/item', $headers);
        $catalogRes->assertStatus(200);
        $catalogNames = collect($catalogRes->json('data'))->pluck('name')->all();
        $this->assertContains('Herb Grilled Chicken 150g', $catalogNames);
        $this->assertContains('Foxtail Millet Bowl 150g', $catalogNames);

        $cfgRes = $this->getJson('/api/frontend/meal-subscriptions/config', $headers);
        $cfgRes->assertStatus(200);
        $cfgRecipeNames = collect($cfgRes->json('data.recipes'))->pluck('name')->all();
        $this->assertContains('Herb Grilled Chicken 150g', $cfgRecipeNames);
        $this->assertContains('Foxtail Millet Bowl 150g', $cfgRecipeNames);

        // 2. Admin adds both recipes to Week 1 Day 1 Lunch Non-Veg and increases chicken qty to 2
        $step1 = $this->actingAs($this->admin, 'sanctum')->postJson(
            '/api/admin/meal-subscriptions/rotating-menu/plan-slot',
            [
                'week_number'     => 1,
                'day_of_week'     => 1,
                'meal_slot'       => 'Lunch',
                'meal_preference' => 'Non-Veg',
                'action'          => 'add_recipe',
                'item_id'         => $chickenId,
            ],
            $headers
        );
        $step1->assertStatus(200)->assertJsonPath('data.calories_kcal', 260);

        $step2 = $this->actingAs($this->admin, 'sanctum')->postJson(
            '/api/admin/meal-subscriptions/rotating-menu/plan-slot',
            [
                'week_number'     => 1,
                'day_of_week'     => 1,
                'meal_slot'       => 'Lunch',
                'meal_preference' => 'Non-Veg',
                'action'          => 'add_recipe',
                'item_id'         => $milletId,
            ],
            $headers
        );
        $step2->assertStatus(200)
            ->assertJsonPath('data.calories_kcal', 440)
            ->assertJsonPath('data.protein_g', 42);

        $step3 = $this->actingAs($this->admin, 'sanctum')->postJson(
            '/api/admin/meal-subscriptions/rotating-menu/plan-slot',
            [
                'week_number'     => 1,
                'day_of_week'     => 1,
                'meal_slot'       => 'Lunch',
                'meal_preference' => 'Non-Veg',
                'action'          => 'set_qty',
                'item_id'         => $chickenId,
                'qty'             => 2,
            ],
            $headers
        );
        $step3->assertStatus(200)
            ->assertJsonPath('data.calories_kcal', 700)
            ->assertJsonPath('data.protein_g', 78)
            ->assertJsonPath('data.carbs_g', 38)
            ->assertJsonPath('data.fat_g', 22)
            ->assertJsonPath('data.fiber_g', 5)
            ->assertJsonPath('data.micronutrients.iron_mg', 3.6)
            ->assertJsonPath('data.micronutrients.vitamin_b12_mcg', 1.4)
            ->assertJsonPath('data.micronutrients.magnesium_mg', 42)
            ->assertJsonPath('data.micronutrients.calcium_mg', 30);

        // 3. Customer onboards, mixes & matches recipes on future slot, and hits cutoff + last-recipe guards
        Carbon::setTestNow(Carbon::parse('2026-12-14 10:15:00', MealSubscriptionService::TZ));
        $customer = User::create([
            'name'     => 'Selva Kumar',
            'email'    => 'selva@example.com',
            'username' => 'selva99',
            'phone'    => '9842207711',
            'password' => Hash::make('123456'),
            'status'   => Status::ACTIVE,
        ]);
        $customer->assignRole('Customer');

        $onboardRes = $this->actingAs($customer, 'sanctum')->postJson('/api/frontend/meal-subscriptions/onboard', [
            'name'             => 'Selva Kumar',
            'email'            => 'selva@example.com',
            'phone'            => '9842207711',
            'plan_code'        => 'trial',
            'meal_preference'  => 'Non-Veg',
            'meals_per_day'    => 1,
            'duration_days'    => 4,
            'meal_slot'        => 'Lunch',
            'start_date'       => '2026-12-14',
            'delivery_address' => 'Perundurai Road, Erode',
            'payment_method'   => 'gateway',
            'utr_reference'    => 'TEST-MIX-01',
        ], $headers);
        $onboardRes->assertStatus(201);
        $subId = (int) $onboardRes->json('data.id');
        $deliveries = collect($onboardRes->json('data.daily_deliveries'));
        $todayDelivery = $deliveries->firstWhere('delivery_date', '2026-12-14');
        $futureDelivery = $deliveries->firstWhere('delivery_date', '2026-12-15');
        $this->assertNotEmpty($futureDelivery['recipe_items']);

        // Past cutoff today rejected
        $this->actingAs($customer, 'sanctum')->postJson(
            "/api/frontend/meal-subscriptions/{$subId}/planner/customize",
            [
                'delivery_id' => $todayDelivery['id'],
                'action'      => 'add_recipe',
                'item_id'     => $chickenId,
            ],
            $headers
        )->assertStatus(422);

        // Future slot add_recipe adds on top of existing recipes & sums macros
        $custAdd = $this->actingAs($customer, 'sanctum')->postJson(
            "/api/frontend/meal-subscriptions/{$subId}/planner/customize",
            [
                'delivery_id' => $futureDelivery['id'],
                'action'      => 'add_recipe',
                'item_id'     => $milletId,
            ],
            $headers
        );
        $custAdd->assertStatus(200);
        $updatedFuture = collect($custAdd->json('data.daily_deliveries'))->firstWhere('id', $futureDelivery['id']);
        $this->assertSame(880, (int) $updatedFuture['calories_kcal']);

        // Remove millet works, then removing remaining chicken succeeds -> try removing last recipe if only 1 left
        $this->actingAs($customer, 'sanctum')->postJson(
            "/api/frontend/meal-subscriptions/{$subId}/planner/customize",
            [
                'delivery_id' => $futureDelivery['id'],
                'action'      => 'remove_recipe',
                'item_id'     => $milletId,
            ],
            $headers
        )->assertStatus(200);

        $this->actingAs($customer, 'sanctum')->postJson(
            "/api/frontend/meal-subscriptions/{$subId}/planner/customize",
            [
                'delivery_id' => $futureDelivery['id'],
                'action'      => 'remove_recipe',
                'item_id'     => $chickenId,
            ],
            $headers
        )->assertStatus(422);
    }

    public function test_target_nutrition_and_unified_item_form_sync_weekly_planner(): void
    {
        $headers = ['x-api-key' => $this->apiKey];

        // Grant items permissions so admin can invoke unified ItemController endpoints
        $adminRole = Role::where('name', 'Admin')->where('guard_name', 'sanctum')->first();
        foreach (['items', 'items_create', 'items_edit'] as $pName) {
            $perm = Permission::firstOrCreate(
                ['name' => $pName, 'guard_name' => 'sanctum'],
                ['title' => $pName, 'url' => 'items', 'parent' => 0]
            );
            $adminRole->givePermissionTo($perm);
        }

        $category = \App\Models\ItemCategory::create([
            'name'        => 'Individual Recipes & Mix-Match',
            'slug'        => 'fitpanther-individual-recipes',
            'description' => 'Recipes',
            'status'      => Status::ACTIVE,
            'sort'        => 99,
        ]);

        // 1. Create an individual recipe via unified /api/admin/item endpoint
        $createItemRes = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/item', [
            'name'             => 'Unified Pepper Chicken 150g',
            'price'            => 185,
            'item_category_id' => $category->id,
            'item_type'        => \App\Enums\ItemType::NON_VEG,
            'is_featured'      => \App\Enums\Ask::NO,
            'is_recipe'        => 1,
            'recipe_role'      => 'protein',
            'serving_size'     => '150g',
            'calories_kcal'    => 250,
            'protein_g'        => 35,
            'carbs_g'          => 3,
            'fat_g'            => 9,
            'fiber_g'          => 1,
            'micronutrients'   => json_encode(['iron_mg' => 2.1, 'magnesium_mg' => 45]),
            'status'           => Status::ACTIVE,
            'order'            => 1,
        ], $headers);

        $createItemRes->assertStatus(201)->assertJsonPath('data.is_recipe', true);
        $itemId = (int) $createItemRes->json('data.id');

        // 2. Plan Week 1 Day 1 & Day 2 Lunch Non-Veg with this item
        foreach ([1, 2] as $day) {
            $this->actingAs($this->admin, 'sanctum')->postJson(
                '/api/admin/meal-subscriptions/rotating-menu/plan-slot',
                [
                    'week_number'     => 1,
                    'day_of_week'     => $day,
                    'meal_slot'       => 'Lunch',
                    'meal_preference' => 'Non-Veg',
                    'action'          => 'add_recipe',
                    'item_id'         => $itemId,
                ],
                $headers
            )->assertStatus(200);
        }

        // 3. Set target nutrition with apply_to_week=true -> both Day 1 & Day 2 updated
        $targetRes = $this->actingAs($this->admin, 'sanctum')->postJson(
            '/api/admin/meal-subscriptions/rotating-menu/plan-slot',
            [
                'week_number'      => 1,
                'day_of_week'      => 1,
                'meal_slot'        => 'Lunch',
                'meal_preference'  => 'Non-Veg',
                'action'           => 'set_targets',
                'apply_to_week'    => true,
                'target_nutrition' => [
                    'calories_kcal' => 650,
                    'protein_g'     => 48,
                    'carbs_g'       => 62,
                    'fat_g'         => 18,
                    'fiber_g'       => 12,
                    'iron_mg'       => 7.0,
                ],
            ],
            $headers
        );
        $targetRes->assertStatus(200)
            ->assertJsonPath('data.target_nutrition.calories_kcal', 650)
            ->assertJsonPath('data.target_nutrition.protein_g', 48);

        $day2 = \App\Models\RotatingMenuSchedule::where([
            'week_number'     => 1,
            'day_of_week'     => 2,
            'meal_slot'       => 'Lunch',
            'meal_preference' => 'Non-Veg',
        ])->first();
        $this->assertNotNull($day2);
        $this->assertSame(650, (int) ($day2->target_nutrition['calories_kcal'] ?? 0));

        // 4. Update recipe nutrition via unified /api/admin/item/{id} -> weekly slots recalculate automatically
        $updateItemRes = $this->actingAs($this->admin, 'sanctum')->postJson("/api/admin/item/{$itemId}", [
            'name'             => 'Unified Pepper Chicken 150g',
            'price'            => 195,
            'item_category_id' => $category->id,
            'item_type'        => \App\Enums\ItemType::NON_VEG,
            'is_featured'      => \App\Enums\Ask::NO,
            'is_recipe'        => 1,
            'recipe_role'      => 'protein',
            'serving_size'     => '180g',
            'calories_kcal'    => 310,
            'protein_g'        => 42,
            'carbs_g'          => 3,
            'fat_g'            => 11,
            'fiber_g'          => 1,
            'micronutrients'   => json_encode(['iron_mg' => 2.8, 'magnesium_mg' => 52]),
            'status'           => Status::ACTIVE,
            'order'            => 1,
        ], $headers);
        $updateItemRes->assertStatus(200);

        $day2Fresh = $day2->fresh();
        $this->assertSame(310, (int) $day2Fresh->calories_kcal);
        $this->assertSame(42, (int) $day2Fresh->protein_g);
        $this->assertSame(650, (int) ($day2Fresh->target_nutrition['calories_kcal'] ?? 0));

        // 5. Edit portion size fractionally (1.5x of 180g -> 270g) to meet nutritional targets
        $portionRes = $this->actingAs($this->admin, 'sanctum')->postJson(
            '/api/admin/meal-subscriptions/rotating-menu/plan-slot',
            [
                'week_number'     => 1,
                'day_of_week'     => 2,
                'meal_slot'       => 'Lunch',
                'meal_preference' => 'Non-Veg',
                'action'          => 'set_qty',
                'item_id'         => $itemId,
                'qty'             => 1.5,
            ],
            $headers
        );
        $portionRes->assertStatus(200)
            ->assertJsonPath('data.calories_kcal', 465)
            ->assertJsonPath('data.protein_g', 63)
            ->assertJsonPath('data.recipe_items.0.portion_label', '270g');
    }

    public function test_cost_price_menu_order_and_trial_planner_generation(): void
    {
        $headers = ['x-api-key' => $this->apiKey];

        $adminRole = Role::where('name', 'Admin')->where('guard_name', 'sanctum')->first();
        foreach (['items', 'items_create', 'items_edit'] as $pName) {
            $perm = Permission::firstOrCreate(
                ['name' => $pName, 'guard_name' => 'sanctum'],
                ['title' => $pName, 'url' => 'items', 'parent' => 0]
            );
            $adminRole->givePermissionTo($perm);
        }

        $category = \App\Models\ItemCategory::create([
            'name'   => 'Individual Recipes & Mix-Match',
            'slug'   => 'fitpanther-individual-recipes',
            'status' => Status::ACTIVE,
            'sort'   => 99,
        ]);

        // 1. Item cost_price is saved & propagated into recipe_items
        $itemRes = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/item', [
            'name'             => 'Costed Chettinad Roast',
            'price'            => 160,
            'cost_price'       => 72,
            'item_category_id' => $category->id,
            'item_type'        => \App\Enums\ItemType::NON_VEG,
            'is_featured'      => \App\Enums\Ask::NO,
            'is_recipe'        => 1,
            'recipe_role'      => 'protein',
            'serving_size'     => '140g',
            'calories_kcal'    => 240,
            'protein_g'        => 29,
            'carbs_g'          => 6,
            'fat_g'            => 10,
            'fiber_g'          => 1,
            'status'           => Status::ACTIVE,
            'order'            => 1,
        ], $headers);
        $itemRes->assertStatus(201)->assertJsonPath('data.cost_price', '72.00');
        $itemId = (int) $itemRes->json('data.id');

        $slotRes = $this->actingAs($this->admin, 'sanctum')->postJson(
            '/api/admin/meal-subscriptions/rotating-menu/plan-slot',
            [
                'week_number'     => 1,
                'day_of_week'     => 1,
                'meal_slot'       => 'Lunch',
                'meal_preference' => 'Non-Veg',
                'action'          => 'add_recipe',
                'item_id'         => $itemId,
            ],
            $headers
        );
        $slotRes->assertStatus(200);
        $this->assertEquals(72.0, (float) $slotRes->json('data.recipe_items.0.cost_price'));

        // 2. Trial / Pending webhook lead auto-generates schedule in admin planner & accepts target_nutrition override
        $leadRes = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/meal-subscriptions', [
            'name'             => 'Trial Lead Planner',
            'phone'            => '9842211223',
            'plan_code'        => 'trial_3d',
            'duration_days'    => 3,
            'meal_preference'  => 'Non-Veg',
            'meal_slot'        => 'Lunch',
            'start_date'       => '2026-12-15',
            'delivery_address' => 'Erode Bus Stand',
            'activate_now'     => false,
        ], $headers);
        $leadRes->assertStatus(201);
        $subId = (int) $leadRes->json('data.id');

        $showRes = $this->actingAs($this->admin, 'sanctum')->getJson("/api/admin/meal-subscriptions/{$subId}", $headers);
        $showRes->assertStatus(200);
        $deliveries = $showRes->json('data.daily_deliveries');
        $this->assertNotEmpty($deliveries);

        $firstDeliveryId = (int) $deliveries[0]['id'];
        $overrideTargetRes = $this->actingAs($this->admin, 'sanctum')->postJson(
            "/api/admin/meal-subscriptions/{$subId}/planner/customize",
            [
                'delivery_id'      => $firstDeliveryId,
                'target_nutrition' => ['calories_kcal' => 700, 'protein_g' => 50, 'carbs_g' => 60, 'fat_g' => 20, 'fiber_g' => 12],
            ],
            $headers
        );
        $overrideTargetRes->assertStatus(200)
            ->assertJsonPath('data.daily_deliveries.0.target_nutrition.calories_kcal', 700)
            ->assertJsonPath('data.daily_deliveries.0.target_nutrition.protein_g', 50);

        // 3. MenuService hides dining-tables & subscribers and puts meal-subscriptions right after items
        \Illuminate\Support\Facades\DB::table('menus')->delete();
        $now = now();
        \Illuminate\Support\Facades\DB::table('menus')->insert([
            ['name' => 'Dashboard', 'language' => 'dashboard', 'url' => 'dashboard', 'icon' => 'lab lab-dashboard', 'status' => 1, 'parent' => 0, 'priority' => 5, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Items', 'language' => 'items', 'url' => 'items', 'icon' => 'lab lab-items', 'status' => 1, 'parent' => 0, 'priority' => 10, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Dining Tables', 'language' => 'dining_tables', 'url' => 'dining-tables', 'icon' => 'lab lab-dining-table', 'status' => 0, 'parent' => 0, 'priority' => 100, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Meal Subscriptions', 'language' => 'meal_subscriptions', 'url' => 'meal-subscriptions', 'icon' => 'lab lab-reserve-line', 'status' => 1, 'parent' => 0, 'priority' => 15, 'created_at' => $now, 'updated_at' => $now],
        ]);
        $commId = \Illuminate\Support\Facades\DB::table('menus')->insertGetId([
            'name' => 'Communications', 'language' => 'communications', 'url' => '#', 'icon' => 'lab lab-comm', 'status' => 1, 'parent' => 0, 'priority' => 70, 'created_at' => $now, 'updated_at' => $now,
        ]);
        \Illuminate\Support\Facades\DB::table('menus')->insert([
            ['name' => 'Push Notifications', 'language' => 'push_notifications', 'url' => 'push-notifications', 'icon' => 'lab lab-push', 'status' => 1, 'parent' => $commId, 'priority' => 100, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Subscribers', 'language' => 'subscribers', 'url' => 'subscribers', 'icon' => 'lab lab-subscribers', 'status' => 0, 'parent' => $commId, 'priority' => 100, 'created_at' => $now, 'updated_at' => $now],
        ]);

        $menuTree = app(\App\Services\MenuService::class)->menu($adminRole);
        $urls = array_column($menuTree, 'url');
        $this->assertSame(['dashboard', 'items', 'meal-subscriptions', '#'], $urls);
        $this->assertNotContains('dining-tables', $urls);
        $commNode = collect($menuTree)->firstWhere('url', '#');
        $commChildUrls = array_column($commNode['children'] ?? [], 'url');
        $this->assertSame(['push-notifications'], $commChildUrls);
        $this->assertNotContains('subscribers', $commChildUrls);
    }

    public function test_four_week_goal_templates_for_weight_loss_and_weight_gain(): void
    {
        $headers = ['x-api-key' => $this->apiKey];

        $category = \App\Models\ItemCategory::create([
            'name'   => 'Individual Recipes & Mix-Match',
            'slug'   => 'fitpanther-individual-recipes',
            'status' => Status::ACTIVE,
            'sort'   => 99,
        ]);

        $chicken = \App\Models\Item::create([
            'name' => 'Grilled Chicken', 'slug' => 'recipe-grilled-chicken', 'item_category_id' => $category->id,
            'item_type' => \App\Enums\ItemType::NON_VEG, 'price' => 150, 'cost_price' => 65,
            'calories_kcal' => 220, 'protein_g' => 32, 'carbs_g' => 4, 'fat_g' => 7, 'fiber_g' => 1,
            'is_recipe' => true, 'recipe_role' => 'protein', 'serving_size' => '140g', 'status' => Status::ACTIVE, 'order' => 1,
        ]);
        $rice = \App\Models\Item::create([
            'name' => 'Millet Rice', 'slug' => 'recipe-millet-rice', 'item_category_id' => $category->id,
            'item_type' => \App\Enums\ItemType::VEG, 'price' => 70, 'cost_price' => 25,
            'calories_kcal' => 190, 'protein_g' => 5, 'carbs_g' => 38, 'fat_g' => 2, 'fiber_g' => 4,
            'is_recipe' => true, 'recipe_role' => 'base', 'serving_size' => '150g', 'status' => Status::ACTIVE, 'order' => 2,
        ]);

        // Plan a Weight Loss slot and a Weight Gain slot independently on same Week 1 Day 1 Lunch Non-Veg
        $wlRes = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/meal-subscriptions/rotating-menu/plan-slot', [
            'week_number'     => 1,
            'day_of_week'     => 1,
            'meal_slot'       => 'Lunch',
            'meal_preference' => 'Non-Veg',
            'goal_type'       => 'weight_loss',
            'recipe_items'    => [['item_id' => $chicken->id, 'qty' => 1]],
        ], $headers);
        $wlRes->assertStatus(200)
            ->assertJsonPath('data.goal_type', 'weight_loss')
            ->assertJsonPath('data.calories_kcal', 220)
            ->assertJsonPath('data.target_nutrition.calories_kcal', 440);

        $wgRes = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/meal-subscriptions/rotating-menu/plan-slot', [
            'week_number'     => 1,
            'day_of_week'     => 1,
            'meal_slot'       => 'Lunch',
            'meal_preference' => 'Non-Veg',
            'goal_type'       => 'weight_gain',
            'recipe_items'    => [['item_id' => $chicken->id, 'qty' => 1.5], ['item_id' => $rice->id, 'qty' => 1.5]],
        ], $headers);
        $wgRes->assertStatus(200)
            ->assertJsonPath('data.goal_type', 'weight_gain')
            ->assertJsonPath('data.calories_kcal', 615)
            ->assertJsonPath('data.target_nutrition.calories_kcal', 780);

        // Onboarding a Weight Loss customer resolves the Weight Loss template automatically
        $lead = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/meal-subscriptions', [
            'name'             => 'Weight Loss Member',
            'phone'            => '9842233445',
            'plan_code'        => 'trial_3d',
            'duration_days'    => 3,
            'meal_preference'  => 'Non-Veg',
            'meal_slot'        => 'Lunch',
            'fitness_goal'     => 'Weight Loss',
            'start_date'       => '2026-12-14',
            'delivery_address' => 'Erode',
            'activate_now'     => true,
        ], $headers);
        $lead->assertStatus(201);
        $firstDelivery = \App\Models\SubscriptionDailyDelivery::where('subscription_id', $lead->json('data.id'))->orderBy('delivery_date')->first();
        $this->assertNotNull($firstDelivery);
        $this->assertSame(220, (int) $firstDelivery->calories_kcal);
        $this->assertSame(440, (int) ($firstDelivery->target_nutrition['calories_kcal'] ?? 0));

        // 4. Plan-wise customizable rates (Veg rate, 2-meal combo discount, per-plan min/max slider bounds)
        $settingsRes = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/meal-subscriptions/settings', [
            'custom_plans_json' => [
                [
                    'code'                      => 'lean_cut_10d',
                    'name'                      => '10-Day Lean Cut',
                    'subtitle'                  => 'Calorie deficit plan with custom slider bounds',
                    'badge'                     => 'Custom',
                    'days'                      => 10,
                    'min_days'                  => 5,
                    'max_days'                  => 20,
                    'rate_per_meal'             => 240,
                    'veg_rate_per_meal'         => 200,
                    'two_meal_discount_percent' => 10,
                    'allowed_slots'             => 'all',
                    'default_goal_type'         => 'weight_loss',
                    'is_trial'                  => false,
                    'enabled'                   => true,
                    'features'                  => ['Deficit tracked', 'Free chilled delivery'],
                ],
            ],
        ], $headers);
        $settingsRes->assertStatus(200);

        $customSub = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/meal-subscriptions', [
            'name'             => 'Veg Two Meal Saver',
            'phone'            => '9842255667',
            'plan_code'        => 'lean_cut_10d',
            'duration_days'    => 10,
            'meal_preference'  => 'Veg',
            'meal_slot'        => 'Lunch & Dinner',
            'fitness_goal'     => 'Weight Loss',
            'start_date'       => '2026-12-14',
            'delivery_address' => 'Erode',
            'activate_now'     => false,
        ], $headers);
        // 10 days * 2 meals = 20 meals; Veg rate 200 - 10% two-meal discount = 180/meal => 3600
        $customSub->assertStatus(201);
        $this->assertEquals(3600.0, (float) $customSub->json('data.total_amount'));
    }

    public function test_custom_dropdown_options_and_all_14_google_form_fields_in_create_and_override(): void
    {
        $headers = ['x-api-key' => $this->apiKey];

        // 1. Admin persists custom inline "+" options via subscription settings
        $optRes = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/meal-subscriptions/settings', [
            'custom_options_json' => [
                'fitness_goals'    => ['PCOS Management'],
                'meal_preferences' => ['Eggetarian'],
            ],
        ], $headers);
        $optRes->assertStatus(200);
        $goals = $optRes->json('data.form_options.fitness_goals');
        $prefs = $optRes->json('data.form_options.meal_preferences');
        $this->assertContains('Weight Loss', $goals);
        $this->assertContains('PCOS Management', $goals);
        $this->assertContains('Eggetarian', $prefs);

        // 2. Admin creates subscriber with all 14 Google Form fields
        $createRes = $this->actingAs($this->admin, 'sanctum')->postJson('/api/admin/meal-subscriptions', [
            'name'               => 'Anitha Murugan',
            'phone'              => '9842299001',
            'age'                => 29,
            'gender'             => 'FEMALE',
            'height_weight_raw'  => '162 cm / 64 kg',
            'fitness_goal'       => 'PCOS Management',
            'meal_preference'    => 'Eggetarian',
            'allergies_avoid'    => 'No Peanuts, Gluten',
            'medical_conditions' => 'Thyroid Issues',
            'start_date'         => '2026-12-16',
            'meals_per_day'      => '2 Meal/Day',
            'duration_days'      => 14,
            'meal_slot'          => 'Lunch & Dinner',
            'delivery_address'   => '12B Sathy Road, Erode 638001',
            'plan_code'          => 'biweekly_14d',
            'activate_now'       => true,
        ], $headers);
        $createRes->assertStatus(201);
        $subId = (int) $createRes->json('data.id');
        $this->assertSame(29, (int) $createRes->json('data.health_profile.age'));
        $this->assertSame('FEMALE', $createRes->json('data.health_profile.gender'));
        $this->assertEquals(162.0, (float) $createRes->json('data.health_profile.height_cm'));
        $this->assertEquals(64.0, (float) $createRes->json('data.health_profile.weight_kg'));
        $this->assertSame('PCOS Management', $createRes->json('data.health_profile.fitness_goal'));
        $this->assertSame('Thyroid Issues', $createRes->json('data.health_profile.medical_conditions'));
        $this->assertSame(2, (int) $createRes->json('data.meals_per_day'));

        // 3. Admin overrides all health + meal fields & normalizes '2 Meal/Day' string
        $overrideRes = $this->actingAs($this->admin, 'sanctum')->putJson("/api/admin/meal-subscriptions/{$subId}/overrides", [
            'age'                => 30,
            'gender'             => 'PREFER NOT TO SAY',
            'height_weight_raw'  => '164 cm / 60 kg',
            'fitness_goal'       => 'Weight Loss',
            'medical_conditions' => 'Diabetes (Sugar)',
            'allergies_avoid'    => 'Seafood',
            'meals_per_day'      => '2 Meal/Day',
        ], $headers);
        $overrideRes->assertStatus(200)
            ->assertJsonPath('data.meals_per_day', 2)
            ->assertJsonPath('data.health_profile.age', 30)
            ->assertJsonPath('data.health_profile.gender', 'PREFER NOT TO SAY')
            ->assertJsonPath('data.health_profile.fitness_goal', 'Weight Loss')
            ->assertJsonPath('data.health_profile.medical_conditions', 'Diabetes (Sugar)')
            ->assertJsonPath('data.health_profile.allergies_avoid', 'Seafood');
        $this->assertEquals(164.0, (float) $overrideRes->json('data.health_profile.height_cm'));
        $this->assertEquals(60.0, (float) $overrideRes->json('data.health_profile.weight_kg'));
    }

    public function test_public_form_onboarding_and_subscription_portal_menu_position(): void
    {
        $res = $this->withHeaders([
            'x-api-key' => $this->apiKey,
        ])->postJson('/api/frontend/meal-subscriptions/onboard', [
            'lead_source'        => 'public_form',
            'name'               => 'Priya Dharshini',
            'phone'              => '9842299011',
            'age'                => 26,
            'gender'             => 'FEMALE',
            'fitness_goal'       => 'Weight Loss',
            'height_weight_raw'  => '162 cm / 64 kg',
            'meal_preference'    => 'Veg',
            'medical_conditions' => 'Nothing',
            'allergies_avoid'    => 'Nuts',
            'start_date'         => now()->addDay()->toDateString(),
            'meals_per_day'      => '1 Meal/Day',
            'duration_days'      => 7,
            'meal_slot'          => 'Lunch',
            'delivery_address'   => 'Perundurai Road, Erode 638011',
            'payment_method'     => 'upi_qr',
        ]);

        $res->assertCreated()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.source', 'public_form')
            ->assertJsonPath('data.meal_preference', 'Veg');

        $this->seed(\Database\Seeders\MenuTableSeeder::class);

        $this->assertDatabaseHas('menus', [
            'language' => 'meal_subscriptions',
            'name'     => 'Meal Subscriptions',
            'url'      => '#',
            'priority' => 15,
            'status'   => 1,
        ]);

        foreach ([
            'meal-subscriptions/leads',
            'meal-subscriptions/subscribers',
            'meal-subscriptions/kitchen',
            'meal-subscriptions/meal-planning',
            'meal-subscriptions/plans',
        ] as $childUrl) {
            $this->assertDatabaseHas('menus', [
                'url'    => $childUrl,
                'status' => 1,
            ]);
        }

        $this->assertDatabaseHas('menus', [
            'url'    => 'dining-tables',
            'status' => 0,
        ]);

        // Verify MenuService groups all 5 children right after Items
        $adminRole = Role::where('name', 'Admin')->where('guard_name', 'sanctum')->first();
        $menuTree = app(\App\Services\MenuService::class)->menu($adminRole);
        $subGroup = collect($menuTree)->firstWhere('language', 'meal_subscriptions');
        $this->assertNotNull($subGroup);
        $childUrls = array_column($subGroup['children'] ?? [], 'url');
        $this->assertSame([
            'meal-subscriptions/leads',
            'meal-subscriptions/subscribers',
            'meal-subscriptions/kitchen',
            'meal-subscriptions/meal-planning',
            'meal-subscriptions/plans',
        ], $childUrls);

        // Verify Lead vs Subscriber segment split, Summary veg/non-veg counts, and Kitchen sheet dish summary
        $leadId = (int) $res->json('data.id');
        $activeDate = now()->addDay()->toDateString();

        $activeRes = $this->withHeaders([
            'x-api-key' => $this->apiKey,
        ])->postJson('/api/frontend/meal-subscriptions/onboard', [
            'lead_source'        => 'public_form',
            'name'               => 'Arjun Karthik',
            'phone'              => '9842299022',
            'age'                => 29,
            'gender'             => 'MALE',
            'fitness_goal'       => 'Hitting my daily protein requirement',
            'height_weight_raw'  => '176 cm / 74 kg',
            'meal_preference'    => 'Non-Veg',
            'medical_conditions' => 'Nothing',
            'allergies_avoid'    => 'None',
            'start_date'         => $activeDate,
            'meals_per_day'      => '1 Meal/Day',
            'duration_days'      => 7,
            'meal_slot'          => 'Lunch',
            'delivery_address'   => 'VOC Park, Erode 638001',
            'payment_method'     => 'upi_qr',
        ]);
        $activeRes->assertCreated();
        $activeId = (int) $activeRes->json('data.id');

        $headers = ['x-api-key' => $this->apiKey];
        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/admin/meal-subscriptions/{$activeId}/verify-activate", ['amount_paid' => 1540], $headers)
            ->assertOk();

        $leadsList = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/meal-subscriptions?segment=leads', $headers)
            ->assertOk();
        $this->assertContains($leadId, array_column($leadsList->json('data'), 'id'));
        $this->assertNotContains($activeId, array_column($leadsList->json('data'), 'id'));

        $subsList = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/meal-subscriptions?segment=subscribers', $headers)
            ->assertOk();
        $this->assertContains($activeId, array_column($subsList->json('data'), 'id'));
        $this->assertNotContains($leadId, array_column($subsList->json('data'), 'id'));

        $sumRes = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/meal-subscriptions/summary?date={$activeDate}", $headers)
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'today_total', 'today_veg', 'today_non_veg', 'today_allergy',
                    'dish_prep_summary', 'action_leads', 'expiring_subscribers', 'today_status_breakdown',
                ],
            ]);
        $this->assertSame(1, (int) $sumRes->json('data.today_total'));
        $this->assertSame(1, (int) $sumRes->json('data.today_non_veg'));
        $this->assertSame(0, (int) $sumRes->json('data.today_veg'));

        $kitchenRes = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/meal-subscriptions/kitchen-sheet?date={$activeDate}", $headers)
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'counts' => ['total_scheduled', 'veg_count', 'non_veg_count', 'paused_count'],
                    'dish_prep_summary',
                ],
            ]);
        $this->assertNotEmpty($kitchenRes->json('data.dish_prep_summary'));
    }
}
