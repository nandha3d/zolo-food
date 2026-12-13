<?php

namespace Tests\Feature;

use App\Enums\Status;
use App\Models\Branch;
use App\Models\SubscriptionDailyDelivery;
use App\Models\SubscriptionSetting;
use App\Models\User;
use App\Services\MealSubscriptionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LiveTrackingFlowTest extends TestCase
{
    use RefreshDatabase;

    private string $apiKey;

    protected function setUp(): void
    {
        parent::setUp();
        $this->apiKey = (string) env('VITE_API_KEY', 'b6d68vy2-m7g5-20r0-5275-h103w73453q120');

        if (!file_exists(storage_path('installed'))) {
            file_put_contents(storage_path('installed'), 'test');
        }

        Branch::create([
            'name'      => 'Erode VOC Park',
            'email'     => 'erode@food.animazon.in',
            'phone'     => '+919842212345',
            'latitude'  => '11.3410',
            'longitude' => '77.7172',
            'zone'      => '[]',
            'city'      => 'Erode',
            'state'     => 'Tamil Nadu',
            'zip_code'  => '638001',
            'address'   => 'VOC Park Road, Erode',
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
    }

    public function test_driver_updates_live_location_and_customer_tracks_subscription(): void
    {
        $driver = User::create([
            'name'         => 'Rider Ravi',
            'email'        => 'ravi.rider@fitpanther.in',
            'phone'        => '9842299900',
            'username'     => 'ravi_rider',
            'country_code' => '+91',
            'password'     => Hash::make('123456'),
            'branch_id'    => 1,
            'status'       => Status::ACTIVE,
        ]);

        $service = app(MealSubscriptionService::class);
        $sub = $service->ingestLead([
            'Name'              => 'Ananya',
            'Phone Number'      => '9842200112',
            'Starting Date'     => Carbon::now(MealSubscriptionService::TZ)->toDateString(),
            'Meal Plan'         => '1 Meal/Day',
            'Duration'          => '4 Days',
            'Meal Type'         => 'Lunch',
            'Delivery Address:' => 'Perundurai Road, Erode',
            'latitude'          => '11.3352',
            'longitude'         => '77.7018',
        ], 'customer_portal');
        $service->activateSubscription($sub, 1, ['payment_method' => 'gateway']);

        $delivery = SubscriptionDailyDelivery::where('subscription_id', $sub->id)->firstOrFail();
        $service->updateDeliveryStatus($delivery, 'out_for_delivery', $driver->id);

        $this->actingAs($driver, 'sanctum')
            ->withHeader('x-api-key', $this->apiKey)
            ->postJson('/api/frontend/delivery-boy-order/live-location', [
                'latitude'           => 11.3385,
                'longitude'          => 77.7099,
                'heading'            => 132.5,
                'speed_kmh'          => 29.4,
                'active_delivery_id' => $delivery->id,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.driver_id', $driver->id);

        $customer = $sub->user;
        $this->actingAs($customer, 'sanctum')
            ->withHeader('x-api-key', $this->apiKey)
            ->getJson('/api/frontend/tracking/live?subscription_id=' . $sub->id)
            ->assertStatus(200)
            ->assertJsonPath('data.type', 'meal_subscription')
            ->assertJsonPath('data.driver.name', 'Rider Ravi')
            ->assertJsonPath('data.destination.latitude', 11.3352)
            ->assertJsonPath('data.driver.latitude', 11.3385);
    }
}
