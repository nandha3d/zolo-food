<?php

namespace App\Services;

use App\Enums\Ask;
use App\Enums\ItemType;
use App\Enums\Status;
use App\Models\Address;
use App\Models\Branch;
use App\Models\CustomerHealthProfile;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\MealSkipRequest;
use App\Models\MealSubscription;
use App\Models\RotatingMenuSchedule;
use App\Models\SubscriptionDailyDelivery;
use App\Models\SubscriptionSetting;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class MealSubscriptionService
{
    public const TZ = 'Asia/Kolkata';

    public const MICRO_KEYS = [
        'iron_mg',
        'calcium_mg',
        'potassium_mg',
        'sodium_mg',
        'magnesium_mg',
        'zinc_mg',
        'vitamin_c_mg',
        'vitamin_d_iu',
        'vitamin_b12_mcg',
    ];

    public function getSettings(): SubscriptionSetting
    {
        $setting = SubscriptionSetting::first();
        if ($setting) {
            return $setting;
        }

        $branch = Branch::orderBy('id')->first();
        return SubscriptionSetting::create([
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
        ]);
    }

    public function updateSettings(array $data, ?UploadedFile $qrFile = null, ?int $userId = null): SubscriptionSetting
    {
        $setting = $this->getSettings();

        $fillable = array_intersect_key($data, array_flip([
            'branch_id',
            'lunch_cutoff_time',
            'dinner_cutoff_time',
            'lunch_delivery_window',
            'dinner_delivery_window',
            'default_trial_days',
            'default_trial_meals',
            'default_trial_price',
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
            'custom_plans_json',
            'custom_options_json',
            'delivery_days_mask',
            'upi_id',
            'webhook_secret',
        ]));

        if (isset($fillable['custom_plans_json']) && is_string($fillable['custom_plans_json'])) {
            $decodedPlans = json_decode($fillable['custom_plans_json'], true);
            $fillable['custom_plans_json'] = is_array($decodedPlans) ? $decodedPlans : null;
        }
        if (isset($fillable['custom_options_json']) && is_string($fillable['custom_options_json'])) {
            $decodedOpts = json_decode($fillable['custom_options_json'], true);
            $fillable['custom_options_json'] = is_array($decodedOpts) ? $decodedOpts : null;
        }

        if ($qrFile) {
            $path = Storage::disk('public')->putFile('subscription_qr', $qrFile);
            $fillable['upi_qr_image_path'] = $path;
        }

        if ($userId) {
            $fillable['updated_by'] = $userId;
        }

        $setting->update($fillable);
        return $setting->fresh();
    }

    /**
     * Normalize and ingest a customer onboarding payload from either the
     * Google Form webhook (14 fields) or the Zolo Food Customer Portal.
     */
    public function ingestLead(array $payload, string $source = 'customer_portal', ?User $authUser = null): MealSubscription
    {
        return DB::transaction(function () use ($payload, $source, $authUser) {
            $settings = $this->getSettings();
            $gFormId = $this->pick($payload, ['google_form_response_id', 'response_id', 'responseId']);

            if ($gFormId) {
                $existing = MealSubscription::where('google_form_response_id', $gFormId)->first();
                if ($existing) {
                    return $existing->load(['user', 'healthProfile', 'dailyDeliveries', 'skipRequests']);
                }
            }

            $name = trim((string) $this->pick($payload, ['Name', 'name', 'full_name'], $authUser?->name ?? 'FitPanther Guest'));
            $rawPhone = (string) $this->pick($payload, ['Phone Number', 'phone', 'phone_number'], $authUser?->phone ?? '');
            $phone = $this->normalizePhone($rawPhone);
            $email = trim((string) $this->pick($payload, ['Email', 'email', 'email_address'], $authUser?->email ?? ''));

            if ($authUser) {
                $user = $authUser;
                if ($phone && empty($user->phone)) {
                    $user->update(['phone' => $phone, 'country_code' => '+91']);
                }
            } else {
                $user = null;
                if ($phone !== '') {
                    $user = User::where('phone', $phone)->first();
                }
                if (!$user && $email !== '') {
                    $user = User::where('email', $email)->first();
                }
                if (!$user) {
                    $usernameBase = Str::slug($name ?: 'customer', '') ?: 'customer';
                    $user = User::create([
                        'name'              => $name,
                        'email'             => $email ?: ($usernameBase . '_' . Str::lower(Str::random(5)) . '@fitpanther.local'),
                        'phone'             => $phone ?: ('9' . random_int(100000000, 999999999)),
                        'username'          => $usernameBase . '_' . Str::lower(Str::random(4)),
                        'country_code'      => '+91',
                        'password'          => Hash::make('123456'),
                        'branch_id'         => $settings->branch_id ?? 1,
                        'status'            => Status::ACTIVE,
                        'is_guest'          => Ask::NO,
                        'email_verified_at' => now(),
                    ]);
                    $customerRole = Role::where('name', 'Customer')->first();
                    if ($customerRole) {
                        $user->assignRole($customerRole);
                    }
                }
            }

            $age = (int) $this->pick($payload, ['Age', 'age'], 28);
            $gender = (string) $this->pick($payload, ['GENDER', 'Gender', 'gender'], 'PREFER NOT TO SAY');
            $fitnessGoal = (string) $this->pick($payload, ['Fitness Goal', 'fitness_goal', 'goal'], 'Eating Healthy');
            $hwRaw = (string) $this->pick($payload, ['Height & Weight', 'height_weight_raw', 'height_weight'], '');
            [$heightCm, $weightKg] = $this->parseHeightWeight($hwRaw);

            $allergiesKey = 'Any Allergies & Foods to Avoid Please list any food allergies or foods you want to avoid (e.g., nuts, milk, gluten, seafood, eggs, spicy foods):';
            $allergies = (string) $this->pick($payload, [
                $allergiesKey,
                'Any Allergies & Foods to Avoid',
                'allergies_avoid',
                'allergies',
            ], 'None');

            $medical = (string) $this->pick($payload, ['Medical Conditions', 'medical_conditions'], 'Nothing');
            if (is_array($medical)) {
                $medical = implode(', ', $medical);
            }

            CustomerHealthProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'age'                => $age ?: null,
                    'gender'             => Str::limit($gender, 40, ''),
                    'fitness_goal'       => Str::limit($fitnessGoal, 120, ''),
                    'height_weight_raw'  => Str::limit($hwRaw, 120, ''),
                    'height_cm'          => $heightCm,
                    'weight_kg'          => $weightKg,
                    'allergies_avoid'    => $allergies,
                    'medical_conditions' => Str::limit($medical, 190, ''),
                ]
            );

            $addressText = trim((string) $this->pick($payload, ['Delivery Address:', 'Delivery Address', 'delivery_address', 'address'], 'Erode, Tamil Nadu'));
            $lat = (string) $this->pick($payload, ['latitude'], '11.3410');
            $lng = (string) $this->pick($payload, ['longitude'], '77.7172');
            if ($addressText !== '') {
                Address::updateOrCreate(
                    ['user_id' => $user->id, 'label' => 'FitPanther Delivery'],
                    [
                        'address'   => Str::limit($addressText, 188, ''),
                        'latitude'  => $lat,
                        'longitude' => $lng,
                    ]
                );
            }

            $mealPreference = (string) $this->pick($payload, ['Meal Preference', 'meal_preference'], 'Non-Veg');
            $mealPlanRaw = (string) $this->pick($payload, ['Meal Plan', 'meals_per_day', 'meal_plan'], '1 Meal/Day');
            $mealsPerDay = (str_contains($mealPlanRaw, '2')) ? 2 : 1;

            $durationRaw = (string) $this->pick($payload, ['Duration', 'duration_days', 'duration'], '7 Days');
            $durationDays = $this->parseDurationDays($durationRaw, $settings->default_trial_days);

            $mealTypeRaw = (string) $this->pick($payload, ['Meal Type', 'meal_slot', 'meal_type'], $mealsPerDay === 2 ? 'Lunch & Dinner' : 'Lunch');
            $mealSlot = $this->normalizeMealSlot($mealTypeRaw, $mealsPerDay);
            if ($mealSlot === 'Lunch & Dinner') {
                $mealsPerDay = 2;
            }

            $isTrialInput = $this->pick($payload, ['is_trial']);
            $planCodeInput = (string) $this->pick($payload, ['plan_code'], '');
            $isTrial = filter_var($isTrialInput, FILTER_VALIDATE_BOOLEAN)
                || $planCodeInput === 'trial'
                || $durationDays <= (int) $settings->default_trial_days;

            $planCode = $planCodeInput ?: match (true) {
                $isTrial             => 'trial',
                $durationDays <= 7   => 'weekly_7d',
                $durationDays <= 14  => 'biweekly_14d',
                default              => 'monthly_30d',
            };

            $totalMeals = $isTrial && !$this->pick($payload, ['Duration', 'duration_days'])
                ? (int) $settings->default_trial_meals
                : ($durationDays * $mealsPerDay);

            $pricePerMeal = $this->resolveRateForPlan($planCode, $durationDays, $isTrial, $settings, $mealPreference, $mealsPerDay);
            $totalAmount = round($totalMeals * $pricePerMeal, 2);

            $promoCodeInput = strtoupper(trim((string) $this->pick($payload, ['promo_code'], '')));
            if (
                $promoCodeInput !== '' &&
                !empty($settings->promo_code) &&
                $promoCodeInput === strtoupper(trim((string) $settings->promo_code)) &&
                (int) $settings->promo_discount_percent > 0
            ) {
                $discountRatio = min(50, max(0, (int) $settings->promo_discount_percent)) / 100;
                $totalAmount = round($totalAmount * (1 - $discountRatio), 2);
            }

            $startDateRaw = (string) $this->pick($payload, ['Starting Date', 'start_date'], Carbon::tomorrow(self::TZ)->toDateString());
            try {
                $startDate = Carbon::parse($startDateRaw, self::TZ)->toDateString();
            } catch (Exception) {
                $startDate = Carbon::tomorrow(self::TZ)->toDateString();
            }

            $paymentMethod = (string) $this->pick($payload, ['payment_method'], 'upi_qr');
            $planTier = (!in_array(strtolower(trim($allergies)), ['', 'none', 'nil', 'no', 'na'], true)
                || !in_array(strtolower(trim($medical)), ['', 'nothing', 'none'], true))
                ? 'Custom'
                : 'Standard';

            $subscription = MealSubscription::create([
                'user_id'                 => $user->id,
                'branch_id'               => (int) $this->pick($payload, ['branch_id'], $settings->branch_id ?? 1),
                'source'                  => $source,
                'google_form_response_id' => $gFormId ?: null,
                'is_trial'                => $isTrial,
                'plan_code'               => $planCode,
                'plan_tier'               => $planTier,
                'meal_preference'         => $mealPreference,
                'meals_per_day'           => $mealsPerDay,
                'duration_days'           => $durationDays,
                'meal_slot'               => $mealSlot,
                'total_meals'             => $totalMeals,
                'meals_consumed'          => 0,
                'meals_remaining'         => $totalMeals,
                'payment_method'          => $paymentMethod,
                'total_amount'            => $totalAmount,
                'amount_paid'             => 0,
                'payment_status'          => 'pending',
                'delivery_address'        => $addressText,
                'latitude'                => $lat,
                'longitude'               => $lng,
                'start_date'              => $startDate,
                'end_date'                => Carbon::parse($startDate)->addDays($durationDays - 1)->toDateString(),
                'status'                  => 'lead',
            ]);

            if (!empty($payload['utr_reference'])) {
                $subscription->update([
                    'utr_reference'  => (string) $payload['utr_reference'],
                    'payment_status' => 'verification_pending',
                ]);
            }

            if ($paymentMethod === 'gateway' && !empty($payload['payment_reference'])) {
                $this->activateSubscription($subscription, null, [
                    'payment_method'    => 'gateway',
                    'payment_reference' => (string) $payload['payment_reference'],
                    'amount_paid'       => $totalAmount,
                ]);
            }

            return $subscription->fresh(['user', 'healthProfile', 'dailyDeliveries', 'skipRequests']);
        });
    }

    public function activateSubscription(MealSubscription $sub, ?int $verifierId = null, array $paymentMeta = []): MealSubscription
    {
        return DB::transaction(function () use ($sub, $verifierId, $paymentMeta) {
            $amountPaid = isset($paymentMeta['amount_paid']) ? (float) $paymentMeta['amount_paid'] : (float) $sub->total_amount;
            $sub->update([
                'payment_method'    => $paymentMeta['payment_method'] ?? $sub->payment_method,
                'payment_reference' => $paymentMeta['payment_reference'] ?? $sub->payment_reference,
                'utr_reference'     => $paymentMeta['utr_reference'] ?? $sub->utr_reference,
                'amount_paid'       => $amountPaid,
                'payment_status'    => 'paid',
                'verified_by'       => $verifierId,
                'verified_at'       => now(),
                'status'            => 'active',
            ]);

            if ($sub->dailyDeliveries()->count() === 0) {
                $this->generateDailySchedule($sub->fresh());
            }

            return $sub->fresh(['user', 'healthProfile', 'dailyDeliveries', 'skipRequests']);
        });
    }

    public function submitPaymentProof(
        MealSubscription $sub,
        string $method,
        ?string $utr = null,
        ?UploadedFile $proofFile = null,
        ?string $gatewayRef = null
    ): MealSubscription {
        if ($method === 'gateway') {
            $ref = $gatewayRef ?: ('GW-' . strtoupper(Str::random(10)));
            return $this->activateSubscription($sub, null, [
                'payment_method'    => 'gateway',
                'payment_reference' => $ref,
                'amount_paid'       => $sub->total_amount,
            ]);
        }

        $updates = [
            'payment_method' => 'upi_qr',
            'utr_reference'  => $utr ?: $sub->utr_reference,
            'payment_status' => 'verification_pending',
        ];
        if ($proofFile) {
            $updates['payment_proof_path'] = Storage::disk('public')->putFile('subscription_proofs', $proofFile);
        }

        $sub->update($updates);
        return $sub->fresh(['user', 'healthProfile', 'dailyDeliveries', 'skipRequests']);
    }

    public function generateDailySchedule(MealSubscription $sub): void
    {
        $settings = $this->getSettings();
        $allowedDays = array_filter(array_map('intval', explode(',', $settings->delivery_days_mask ?: '1,2,3,4,5,6')));
        if (empty($allowedDays)) {
            $allowedDays = [1, 2, 3, 4, 5, 6];
        }

        $sub->dailyDeliveries()->where('status', 'scheduled')->delete();
        $existingActiveOrDone = $sub->dailyDeliveries()->whereIn('status', ['kitchen_prep', 'packed', 'out_for_delivery', 'delivered'])->count();
        $slotsNeeded = max(0, (int) $sub->total_meals - $existingActiveOrDone);

        if ($slotsNeeded === 0) {
            return;
        }

        $slotsPerDay = $this->slotsForMealSlot($sub->meal_slot);
        $hasAllergy = $sub->hasAllergyOrMedicalFlag();
        $cursor = Carbon::parse($sub->start_date, self::TZ);
        $lastDate = $sub->dailyDeliveries()->max('delivery_date');
        if ($lastDate && Carbon::parse($lastDate)->gte($cursor)) {
            $cursor = Carbon::parse($lastDate, self::TZ)->addDay();
        }

        $created = 0;
        $endDate = $cursor->copy();
        $safety = 0;

        while ($created < $slotsNeeded && $safety < 365) {
            $safety++;
            $isoDay = (int) $cursor->dayOfWeekIso; // 1=Mon..7=Sun
            if (in_array($isoDay, $allowedDays, true)) {
                foreach ($slotsPerDay as $slot) {
                    if ($created >= $slotsNeeded) {
                        break;
                    }
                    $exists = SubscriptionDailyDelivery::where([
                        'subscription_id' => $sub->id,
                        'delivery_date'   => $cursor->toDateString(),
                        'meal_slot'       => $slot,
                    ])->exists();

                    if (!$exists) {
                        $mealAttrs = $this->resolveDefaultMenuForDate($sub, $cursor, $slot);
                        SubscriptionDailyDelivery::create(array_merge([
                            'subscription_id'  => $sub->id,
                            'user_id'          => $sub->user_id,
                            'delivery_date'    => $cursor->toDateString(),
                            'meal_slot'        => $slot,
                            'delivery_address' => $sub->delivery_address,
                            'latitude'         => $sub->latitude,
                            'longitude'        => $sub->longitude,
                            'status'           => $sub->status === 'paused' ? 'paused' : 'scheduled',
                            'allergy_flag'     => $hasAllergy,
                        ], $mealAttrs));
                        $created++;
                        $endDate = $cursor->copy();
                    }
                }
            }
            $cursor->addDay();
        }

        $sub->update(['end_date' => $endDate->toDateString()]);
    }

    /**
     * Skip/cancel a specific meal slot on a given date respecting admin-configurable
     * Lunch & Dinner cutoffs, preserving remaining meal count and extending end_date.
     *
     * @throws Exception
     */
    public function requestSkip(
        MealSubscription $sub,
        string $date,
        string $slot,
        ?string $reason = null,
        bool $bypassCutoff = false
    ): array {
        if (!in_array($sub->status, ['active', 'paused'], true)) {
            throw new Exception('Only active subscriptions can skip meals.', 422);
        }

        $settings = $this->getSettings();
        $now = Carbon::now(self::TZ);
        $skipDate = Carbon::parse($date, self::TZ)->startOfDay();

        if ($skipDate->lt($now->copy()->startOfDay())) {
            throw new Exception('Cannot skip a meal in the past.', 422);
        }

        $requestedSlots = $slot === 'Both' ? ['Lunch', 'Dinner'] : [$slot];

        if (!$bypassCutoff && $skipDate->isToday()) {
            foreach ($requestedSlots as $s) {
                $cutoffStr = $s === 'Lunch'
                    ? $sub->effectiveLunchCutoff($settings)
                    : $sub->effectiveDinnerCutoff($settings);

                $cutoffAt = Carbon::parse($skipDate->toDateString() . ' ' . $cutoffStr, self::TZ);
                if ($now->gte($cutoffAt)) {
                    throw new Exception(
                        sprintf('%s cutoff (%s) has passed for today.', $s, $cutoffAt->format('h:i A')),
                        422
                    );
                }
            }
        }

        return DB::transaction(function () use ($sub, $skipDate, $requestedSlots, $reason, $settings) {
            $skippedCount = 0;
            foreach ($requestedSlots as $s) {
                $delivery = SubscriptionDailyDelivery::where([
                    'subscription_id' => $sub->id,
                    'delivery_date'   => $skipDate->toDateString(),
                    'meal_slot'       => $s,
                ])->first();

                if ($delivery && in_array($delivery->status, ['scheduled', 'paused'], true)) {
                    $delivery->update(['status' => 'skipped']);
                    MealSkipRequest::create([
                        'subscription_id'    => $sub->id,
                        'user_id'            => $sub->user_id,
                        'skip_date'          => $skipDate->toDateString(),
                        'meal_slot'          => $s,
                        'reason'             => $reason,
                        'requested_at'       => now(),
                        'approved_by_cutoff' => true,
                    ]);
                    $skippedCount++;
                }
            }

            if ($skippedCount === 0) {
                throw new Exception('No scheduled meal found for that date and slot.', 422);
            }

            // Extend end_date by appending replacement delivery slots
            $allowedDays = array_filter(array_map('intval', explode(',', $settings->delivery_days_mask ?: '1,2,3,4,5,6')));
            if (empty($allowedDays)) {
                $allowedDays = [1, 2, 3, 4, 5, 6];
            }

            $allSlots = $this->slotsForMealSlot($sub->meal_slot);
            $lastDate = $sub->dailyDeliveries()->max('delivery_date') ?: $sub->end_date?->toDateString() ?: $skipDate->toDateString();
            $cursor = Carbon::parse($lastDate, self::TZ);
            $added = 0;
            $newEnd = $cursor->copy();
            $safety = 0;

            while ($added < $skippedCount && $safety < 120) {
                $safety++;
                if (in_array((int) $cursor->dayOfWeekIso, $allowedDays, true)) {
                    foreach ($allSlots as $s) {
                        if ($added >= $skippedCount) {
                            break;
                        }
                        $exists = SubscriptionDailyDelivery::where([
                            'subscription_id' => $sub->id,
                            'delivery_date'   => $cursor->toDateString(),
                            'meal_slot'       => $s,
                        ])->exists();

                        if (!$exists) {
                            $mealAttrs = $this->resolveDefaultMenuForDate($sub, $cursor, $s);
                            SubscriptionDailyDelivery::create(array_merge([
                                'subscription_id'  => $sub->id,
                                'user_id'          => $sub->user_id,
                                'delivery_date'    => $cursor->toDateString(),
                                'meal_slot'        => $s,
                                'delivery_address' => $sub->delivery_address,
                                'latitude'         => $sub->latitude,
                                'longitude'        => $sub->longitude,
                                'status'           => $sub->status === 'paused' ? 'paused' : 'scheduled',
                                'allergy_flag'     => $sub->hasAllergyOrMedicalFlag(),
                            ], $mealAttrs));
                            $added++;
                            $newEnd = $cursor->copy();
                        }
                    }
                }
                $cursor->addDay();
            }

            $sub->update(['end_date' => $newEnd->toDateString()]);

            return [
                'skipped_count' => $skippedCount,
                'subscription'  => $sub->fresh(['user', 'healthProfile', 'dailyDeliveries', 'skipRequests']),
            ];
        });
    }

    public function togglePause(MealSubscription $sub, bool $pause): MealSubscription
    {
        return DB::transaction(function () use ($sub, $pause) {
            if ($pause) {
                $sub->update(['status' => 'paused']);
                $sub->dailyDeliveries()->where('status', 'scheduled')->update(['status' => 'paused']);
            } else {
                $sub->update(['status' => 'active']);
                $sub->dailyDeliveries()->where('status', 'paused')->update(['status' => 'scheduled']);
            }
            return $sub->fresh(['user', 'healthProfile', 'dailyDeliveries', 'skipRequests']);
        });
    }

    public function updateLeadOverrides(MealSubscription $sub, array $overrides): MealSubscription
    {
        return DB::transaction(function () use ($sub, $overrides) {
            $allowed = array_intersect_key($overrides, array_flip([
                'is_trial',
                'plan_code',
                'plan_tier',
                'meal_preference',
                'meals_per_day',
                'duration_days',
                'meal_slot',
                'start_date',
                'custom_lunch_cutoff',
                'custom_dinner_cutoff',
                'custom_delivery_window',
                'custom_duration_days',
                'custom_total_meals',
                'custom_price_per_meal',
                'delivery_address',
            ]));

            if (isset($allowed['custom_duration_days']) && $allowed['custom_duration_days'] > 0) {
                $allowed['duration_days'] = (int) $allowed['custom_duration_days'];
            }
            if (array_key_exists('meals_per_day', $allowed) && $allowed['meals_per_day'] !== null && $allowed['meals_per_day'] !== '') {
                $rawMpd = $allowed['meals_per_day'];
                $allowed['meals_per_day'] = (is_numeric($rawMpd) ? (int) $rawMpd : (str_contains((string) $rawMpd, '2') ? 2 : 1));
                $allowed['meals_per_day'] = $allowed['meals_per_day'] >= 2 ? 2 : 1;
            }
            if (($allowed['meal_slot'] ?? null) === 'Lunch & Dinner') {
                $allowed['meals_per_day'] = 2;
            } elseif (($allowed['meals_per_day'] ?? null) === 2) {
                $allowed['meal_slot'] = 'Lunch & Dinner';
            }

            $sub->fill($allowed);

            $effectiveMeals = $sub->custom_total_meals
                ?: ($sub->duration_days * $sub->meals_per_day);
            $sub->total_meals = $effectiveMeals;
            $sub->meals_remaining = max(0, $effectiveMeals - (int) $sub->meals_consumed);

            if ($sub->custom_price_per_meal !== null) {
                $sub->total_amount = round($effectiveMeals * (float) $sub->custom_price_per_meal, 2);
            }

            $sub->save();

            // Update Customer Health Profile fields if provided from Admin edit modal
            $hpAllowed = array_intersect_key($overrides, array_flip([
                'age',
                'gender',
                'fitness_goal',
                'allergies_avoid',
                'medical_conditions',
                'height_weight_raw',
                'dietitian_notes',
            ]));
            if (!empty($hpAllowed)) {
                $hpClean = [];
                foreach ($hpAllowed as $k => $v) {
                    if ($v !== null && $v !== '') {
                        if ($k === 'age') {
                            $hpClean['age'] = (int) $v;
                        } else {
                            $hpClean[$k] = (string) $v;
                        }
                    }
                }
                if (isset($hpClean['height_weight_raw'])) {
                    [$heightCm, $weightKg] = $this->parseHeightWeight($hpClean['height_weight_raw']);
                    $hpClean['height_cm'] = $heightCm;
                    $hpClean['weight_kg'] = $weightKg;
                }
                if (!empty($hpClean)) {
                    CustomerHealthProfile::updateOrCreate(
                        ['user_id' => $sub->user_id],
                        $hpClean
                    );
                }
            }

            if (in_array($sub->status, ['active', 'paused'], true)) {
                $this->generateDailySchedule($sub->fresh());
            }

            return $sub->fresh(['user', 'healthProfile', 'dailyDeliveries', 'skipRequests']);
        });
    }

    public function kitchenPrepSheet(string $date, ?string $slot = null): array
    {
        $query = SubscriptionDailyDelivery::with(['user', 'subscription.healthProfile', 'driver'])
            ->whereDate('delivery_date', $date);

        if ($slot && in_array($slot, ['Lunch', 'Dinner'], true)) {
            $query->where('meal_slot', $slot);
        }

        $deliveries = $query->orderBy('meal_slot')->orderBy('id')->get();
        foreach ($deliveries as $d) {
            if (empty($d->planned_meal_name) && $d->subscription) {
                $attrs = $this->resolveDefaultMenuForDate(
                    $d->subscription,
                    Carbon::parse($d->delivery_date, self::TZ),
                    (string) $d->meal_slot
                );
                $d->update($attrs);
            }
        }
        $activeDeliveries = $deliveries->whereNotIn('status', ['skipped', 'paused', 'cancelled']);
        $isVegFn = fn ($d) => strtolower((string) ($d->meal_preference ?: $d->subscription?->meal_preference)) === 'veg';

        $vegDeliveries = $activeDeliveries->filter($isVegFn);
        $nonVegDeliveries = $activeDeliveries->reject($isVegFn);

        return [
            'date'   => $date,
            'counts' => [
                'total_scheduled'        => $activeDeliveries->count(),
                'lunch_count'            => $activeDeliveries->where('meal_slot', 'Lunch')->count(),
                'dinner_count'           => $activeDeliveries->where('meal_slot', 'Dinner')->count(),
                'veg_count'              => $vegDeliveries->count(),
                'non_veg_count'          => $nonVegDeliveries->count(),
                'veg_lunch_count'        => $vegDeliveries->where('meal_slot', 'Lunch')->count(),
                'veg_dinner_count'       => $vegDeliveries->where('meal_slot', 'Dinner')->count(),
                'non_veg_lunch_count'    => $nonVegDeliveries->where('meal_slot', 'Lunch')->count(),
                'non_veg_dinner_count'   => $nonVegDeliveries->where('meal_slot', 'Dinner')->count(),
                'allergy_count'          => $activeDeliveries->where('allergy_flag', true)->count(),
                'skipped_count'          => $deliveries->where('status', 'skipped')->count(),
                'paused_count'           => $deliveries->where('status', 'paused')->count(),
                'pending_count'          => $activeDeliveries->where('status', 'scheduled')->count(),
                'prep_count'             => $activeDeliveries->where('status', 'kitchen_prep')->count(),
                'packed_count'           => $activeDeliveries->where('status', 'packed')->count(),
                'out_for_delivery_count' => $activeDeliveries->where('status', 'out_for_delivery')->count(),
                'delivered_count'        => $deliveries->where('status', 'delivered')->count(),
            ],
            'dish_prep_summary' => $this->groupDishPrepSummary($activeDeliveries),
            'deliveries'        => $deliveries->values(),
        ];
    }

    public function updateDeliveryStatus(SubscriptionDailyDelivery $delivery, string $newStatus, ?int $driverId = null): SubscriptionDailyDelivery
    {
        return DB::transaction(function () use ($delivery, $newStatus, $driverId) {
            $wasDelivered = $delivery->status === 'delivered';
            $updates = ['status' => $newStatus];
            if ($driverId !== null) {
                $updates['driver_id'] = $driverId;
            }
            if ($newStatus === 'delivered' && !$wasDelivered) {
                $updates['delivered_at'] = now();
            }

            $delivery->update($updates);

            if ($newStatus === 'delivered' && !$wasDelivered) {
                $sub = $delivery->subscription()->lockForUpdate()->first();
                if ($sub) {
                    $consumed = (int) $sub->meals_consumed + 1;
                    $remaining = max(0, (int) $sub->total_meals - $consumed);
                    $sub->update([
                        'meals_consumed'  => $consumed,
                        'meals_remaining' => $remaining,
                        'status'          => $remaining === 0 ? 'completed' : $sub->status,
                    ]);
                }
            }

            return $delivery->fresh(['user', 'subscription.healthProfile', 'driver']);
        });
    }

    private function groupDishPrepSummary($deliveries): array
    {
        $groups = [];
        foreach ($deliveries as $d) {
            $dishName = trim((string) ($d->planned_meal_name ?: 'Chef Daily Box'));
            $slot = (string) ($d->meal_slot ?: 'Lunch');
            $isVeg = strtolower((string) ($d->meal_preference ?: $d->subscription?->meal_preference)) === 'veg';
            $pref = $isVeg ? 'Veg' : 'Non-Veg';
            $key = $dishName . '|' . $slot . '|' . $pref;

            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'dish_name'       => $dishName,
                    'meal_slot'       => $slot,
                    'meal_preference' => $pref,
                    'count'           => 0,
                ];
            }
            $groups[$key]['count']++;
        }

        $list = array_values($groups);
        usort($list, function (array $a, array $b) {
            $cntCmp = $b['count'] <=> $a['count'];
            if ($cntCmp !== 0) {
                return $cntCmp;
            }
            return strcmp($a['dish_name'], $b['dish_name']);
        });

        return $list;
    }

    public function dashboardSummary(?string $date = null): array
    {
        $targetDate = $date ?: Carbon::now(self::TZ)->toDateString();
        $tomorrow = Carbon::parse($targetDate, self::TZ)->addDay()->toDateString();

        $todayDeliveries = SubscriptionDailyDelivery::with(['user', 'subscription.healthProfile'])
            ->whereDate('delivery_date', $targetDate)
            ->get();
        $activeToday = $todayDeliveries->whereNotIn('status', ['skipped', 'paused', 'cancelled']);

        $isVegFn = fn ($d) => strtolower((string) ($d->meal_preference ?: $d->subscription?->meal_preference)) === 'veg';
        $vegToday = $activeToday->filter($isVegFn);
        $nonVegToday = $activeToday->reject($isVegFn);

        $tomorrowAll = SubscriptionDailyDelivery::with('subscription')
            ->whereDate('delivery_date', $tomorrow)
            ->get();
        $tomorrowDeliveries = $tomorrowAll->whereNotIn('status', ['skipped', 'paused', 'cancelled']);
        $tomorrowVeg = $tomorrowDeliveries->filter($isVegFn);
        $tomorrowNonVeg = $tomorrowDeliveries->reject($isVegFn);

        $actionLeads = MealSubscription::with('user')
            ->where(function ($q) {
                $q->where('status', 'lead')
                    ->orWhereIn('payment_status', ['pending', 'verification_pending']);
            })
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (MealSubscription $s) => [
                'id'              => $s->id,
                'name'            => $s->user?->name ?? 'Guest Lead',
                'phone'           => $s->user?->phone ?? '',
                'plan_code'       => $s->plan_code,
                'meal_preference' => $s->meal_preference,
                'duration_days'   => (int) $s->duration_days,
                'total_amount'    => (float) $s->total_amount,
                'payment_status'  => $s->payment_status,
                'status'          => $s->status,
                'source'          => $s->source,
                'start_date'      => optional($s->start_date)->toDateString() ?: (string) $s->start_date,
            ])
            ->values();

        $expiringSubscribers = MealSubscription::with('user')
            ->where('status', 'active')
            ->where('meals_remaining', '<=', 3)
            ->orderBy('meals_remaining')
            ->limit(5)
            ->get()
            ->map(fn (MealSubscription $s) => [
                'id'              => $s->id,
                'name'            => $s->user?->name ?? 'Subscriber',
                'phone'           => $s->user?->phone ?? '',
                'plan_code'       => $s->plan_code,
                'meals_remaining' => (int) $s->meals_remaining,
                'total_meals'     => (int) $s->total_meals,
                'end_date'        => optional($s->end_date)->toDateString() ?: (string) $s->end_date,
            ])
            ->values();

        return [
            'date'                     => $targetDate,
            'active_subscriptions'     => MealSubscription::where('status', 'active')->count(),
            'paused_subscriptions'     => MealSubscription::where('status', 'paused')->count(),
            'completed_subscriptions'  => MealSubscription::where('status', 'completed')->count(),
            'trial_leads'              => MealSubscription::where('is_trial', true)->count(),
            'pending_qr_verifications' => MealSubscription::where('payment_status', 'verification_pending')->count(),
            'lead_count'               => MealSubscription::where('status', 'lead')->count(),
            'expiring_soon'            => MealSubscription::where('status', 'active')->where('meals_remaining', '<=', 3)->count(),
            'today_total'              => $activeToday->count(),
            'today_veg'                => $vegToday->count(),
            'today_non_veg'            => $nonVegToday->count(),
            'today_veg_lunch'          => $vegToday->where('meal_slot', 'Lunch')->count(),
            'today_veg_dinner'         => $vegToday->where('meal_slot', 'Dinner')->count(),
            'today_non_veg_lunch'      => $nonVegToday->where('meal_slot', 'Lunch')->count(),
            'today_non_veg_dinner'     => $nonVegToday->where('meal_slot', 'Dinner')->count(),
            'today_lunch'              => $activeToday->where('meal_slot', 'Lunch')->count(),
            'today_dinner'             => $activeToday->where('meal_slot', 'Dinner')->count(),
            'today_skipped'            => $todayDeliveries->where('status', 'skipped')->count(),
            'today_paused'             => $todayDeliveries->where('status', 'paused')->count(),
            'today_allergy'            => $activeToday->where('allergy_flag', true)->count(),
            'today_status_breakdown'   => [
                'scheduled'        => $activeToday->where('status', 'scheduled')->count(),
                'kitchen_prep'     => $activeToday->where('status', 'kitchen_prep')->count(),
                'packed'           => $activeToday->where('status', 'packed')->count(),
                'out_for_delivery' => $activeToday->where('status', 'out_for_delivery')->count(),
                'delivered'        => $activeToday->where('status', 'delivered')->count(),
            ],
            'tomorrow_total'           => $tomorrowDeliveries->count(),
            'tomorrow_veg'             => $tomorrowVeg->count(),
            'tomorrow_non_veg'         => $tomorrowNonVeg->count(),
            'tomorrow_skipped'         => $tomorrowAll->where('status', 'skipped')->count(),
            'total_revenue'            => (float) MealSubscription::where('payment_status', 'paid')->sum('amount_paid'),
            'dish_prep_summary'        => $this->groupDishPrepSummary($activeToday),
            'action_leads'             => $actionLeads,
            'expiring_subscribers'     => $expiringSubscribers,
        ];
    }

    public function listIndividualRecipes(): \Illuminate\Support\Collection
    {
        return Item::with('media')
            ->where('status', Status::ACTIVE)
            ->where('is_recipe', true)
            ->orderByRaw("CASE COALESCE(recipe_role, 'side') WHEN 'protein' THEN 1 WHEN 'base' THEN 2 WHEN 'veggie' THEN 3 WHEN 'side' THEN 4 ELSE 5 END")
            ->orderBy('name')
            ->get([
                'id', 'name', 'slug', 'item_category_id', 'tax_id', 'item_type', 'price', 'cost_price', 'is_featured',
                'caution', 'description', 'order', 'calories_kcal', 'protein_g', 'carbs_g', 'fat_g', 'fiber_g',
                'micronutrients', 'is_recipe', 'recipe_role', 'serving_size', 'status',
            ])
            ->map(function (Item $item) {
                $arr = $item->toArray();
                $arr['thumb'] = !empty($item->getFirstMediaUrl('item')) ? $item->thumb : null;
                return $arr;
            });
    }

    public function upsertIndividualRecipe(array $data, ?Item $item = null): Item
    {
        $category = ItemCategory::firstOrCreate(
            ['slug' => 'fitpanther-individual-recipes'],
            [
                'name'        => 'Individual Recipes & Mix-Match',
                'description' => 'Single-serving macro & micro nutrient recipes available for walk-in ordering or weekly meal mixing.',
                'status'      => Status::ACTIVE,
                'sort'        => 99,
            ]
        );

        $itemType = ($data['meal_preference'] ?? 'Veg') === 'Non-Veg' ? ItemType::NON_VEG : ItemType::VEG;
        $slugBase = 'recipe-' . Str::slug((string) $data['name']);
        $micros = is_array($data['micronutrients'] ?? null) ? $data['micronutrients'] : [];

        $attrs = [
            'name'             => (string) $data['name'],
            'item_category_id' => $item?->item_category_id ?: $category->id,
            'item_type'        => $itemType,
            'price'            => (float) $data['price'],
            'is_featured'      => Ask::NO,
            'description'      => $data['description'] ?? ($data['serving_size'] ? "Serving: {$data['serving_size']}" : ''),
            'caution'          => $data['allergen_info'] ?? '',
            'calories_kcal'    => (int) $data['calories_kcal'],
            'protein_g'        => (int) $data['protein_g'],
            'carbs_g'          => (int) $data['carbs_g'],
            'fat_g'            => (int) $data['fat_g'],
            'fiber_g'          => (int) ($data['fiber_g'] ?? 0),
            'micronutrients'   => $micros,
            'is_recipe'        => true,
            'recipe_role'      => $data['recipe_role'] ?? 'protein',
            'serving_size'     => $data['serving_size'] ?? '1 portion',
            'status'           => Status::ACTIVE,
            'order'            => $item?->order ?: 1,
        ];

        if ($item) {
            $item->update($attrs);
            return $item->fresh();
        }

        $slug = $slugBase;
        $n = 1;
        while (Item::withTrashed()->where('slug', $slug)->exists()) {
            $n++;
            $slug = $slugBase . '-' . $n;
        }

        return Item::create(array_merge($attrs, ['slug' => $slug]))->fresh();
    }

    public const GOAL_TYPES = ['high_protein', 'weight_loss', 'weight_gain', 'eating_healthy'];

    public function resolveGoalTemplateKey(?string $fitnessGoal): string
    {
        $g = strtolower(trim((string) $fitnessGoal));
        if ($g === '' || str_contains($g, 'protein') || str_contains($g, 'muscle')) {
            return 'high_protein';
        }
        if (str_contains($g, 'loss') || str_contains($g, 'fat') || str_contains($g, 'lean') || str_contains($g, 'cut')) {
            return 'weight_loss';
        }
        if (str_contains($g, 'gain') || str_contains($g, 'bulk') || str_contains($g, 'mass')) {
            return 'weight_gain';
        }
        if (str_contains($g, 'healthy') || str_contains($g, 'maintain') || str_contains($g, 'clean')) {
            return 'eating_healthy';
        }
        return 'high_protein';
    }

    public function defaultTargetNutrition(string $slot = 'Lunch', string $pref = 'Non-Veg', string $goalType = 'high_protein'): array
    {
        $isDinner = strcasecmp($slot, 'Dinner') === 0;
        $isVeg = strcasecmp($pref, 'Veg') === 0;

        if ($goalType === 'weight_loss') {
            if ($isDinner) {
                return $isVeg
                    ? ['calories_kcal' => 360, 'protein_g' => 24, 'carbs_g' => 32, 'fat_g' => 11, 'fiber_g' => 12, 'iron_mg' => 6.0, 'calcium_mg' => 220, 'vitamin_c_mg' => 35, 'magnesium_mg' => 115]
                    : ['calories_kcal' => 380, 'protein_g' => 34, 'carbs_g' => 26, 'fat_g' => 11, 'fiber_g' => 11, 'iron_mg' => 5.5, 'calcium_mg' => 200, 'vitamin_c_mg' => 32, 'magnesium_mg' => 110];
            }
            return $isVeg
                ? ['calories_kcal' => 420, 'protein_g' => 28, 'carbs_g' => 40, 'fat_g' => 12, 'fiber_g' => 13, 'iron_mg' => 6.5, 'calcium_mg' => 240, 'vitamin_c_mg' => 38, 'magnesium_mg' => 125]
                : ['calories_kcal' => 440, 'protein_g' => 38, 'carbs_g' => 34, 'fat_g' => 12, 'fiber_g' => 11, 'iron_mg' => 6.0, 'calcium_mg' => 210, 'vitamin_c_mg' => 34, 'magnesium_mg' => 120];
        }

        if ($goalType === 'weight_gain') {
            if ($isDinner) {
                return $isVeg
                    ? ['calories_kcal' => 650, 'protein_g' => 34, 'carbs_g' => 80, 'fat_g' => 20, 'fiber_g' => 12, 'iron_mg' => 7.0, 'calcium_mg' => 280, 'vitamin_c_mg' => 30, 'magnesium_mg' => 140]
                    : ['calories_kcal' => 680, 'protein_g' => 44, 'carbs_g' => 76, 'fat_g' => 22, 'fiber_g' => 11, 'iron_mg' => 6.5, 'calcium_mg' => 250, 'vitamin_c_mg' => 30, 'magnesium_mg' => 135];
            }
            return $isVeg
                ? ['calories_kcal' => 740, 'protein_g' => 38, 'carbs_g' => 92, 'fat_g' => 22, 'fiber_g' => 13, 'iron_mg' => 7.5, 'calcium_mg' => 300, 'vitamin_c_mg' => 35, 'magnesium_mg' => 150]
                : ['calories_kcal' => 780, 'protein_g' => 50, 'carbs_g' => 88, 'fat_g' => 24, 'fiber_g' => 12, 'iron_mg' => 7.0, 'calcium_mg' => 260, 'vitamin_c_mg' => 32, 'magnesium_mg' => 145];
        }

        if ($goalType === 'eating_healthy') {
            if ($isDinner) {
                return $isVeg
                    ? ['calories_kcal' => 430, 'protein_g' => 24, 'carbs_g' => 48, 'fat_g' => 13, 'fiber_g' => 13, 'iron_mg' => 7.0, 'calcium_mg' => 250, 'vitamin_c_mg' => 38, 'magnesium_mg' => 130]
                    : ['calories_kcal' => 460, 'protein_g' => 32, 'carbs_g' => 46, 'fat_g' => 14, 'fiber_g' => 12, 'iron_mg' => 6.5, 'calcium_mg' => 230, 'vitamin_c_mg' => 36, 'magnesium_mg' => 125];
            }
            return $isVeg
                ? ['calories_kcal' => 510, 'protein_g' => 28, 'carbs_g' => 58, 'fat_g' => 15, 'fiber_g' => 14, 'iron_mg' => 7.5, 'calcium_mg' => 260, 'vitamin_c_mg' => 40, 'magnesium_mg' => 140]
                : ['calories_kcal' => 540, 'protein_g' => 36, 'carbs_g' => 54, 'fat_g' => 16, 'fiber_g' => 13, 'iron_mg' => 7.0, 'calcium_mg' => 240, 'vitamin_c_mg' => 38, 'magnesium_mg' => 135];
        }

        if ($isDinner) {
            return $isVeg ? [
                'calories_kcal' => 460,
                'protein_g'     => 25,
                'carbs_g'       => 55,
                'fat_g'         => 14,
                'fiber_g'       => 11,
                'iron_mg'       => 6.0,
                'calcium_mg'    => 220,
                'vitamin_c_mg'  => 30,
                'magnesium_mg'  => 110,
            ] : [
                'calories_kcal' => 500,
                'protein_g'     => 36,
                'carbs_g'       => 50,
                'fat_g'         => 15,
                'fiber_g'       => 10,
                'iron_mg'       => 5.5,
                'calcium_mg'    => 200,
                'vitamin_c_mg'  => 28,
                'magnesium_mg'  => 105,
            ];
        }

        return $isVeg ? [
            'calories_kcal' => 550,
            'protein_g'     => 30,
            'carbs_g'       => 65,
            'fat_g'         => 16,
            'fiber_g'       => 12,
            'iron_mg'       => 6.5,
            'calcium_mg'    => 240,
            'vitamin_c_mg'  => 35,
            'magnesium_mg'  => 125,
        ] : [
            'calories_kcal' => 600,
            'protein_g'     => 42,
            'carbs_g'       => 60,
            'fat_g'         => 18,
            'fiber_g'       => 10,
            'iron_mg'       => 6.0,
            'calcium_mg'    => 210,
            'vitamin_c_mg'  => 30,
            'magnesium_mg'  => 115,
        ];
    }

    public function sanitizeTargetNutrition(array $raw): array
    {
        $keys = ['calories_kcal', 'protein_g', 'carbs_g', 'fat_g', 'fiber_g', 'iron_mg', 'calcium_mg', 'vitamin_c_mg', 'magnesium_mg'];
        $clean = [];
        foreach ($keys as $k) {
            if (array_key_exists($k, $raw) && $raw[$k] !== null && $raw[$k] !== '') {
                $clean[$k] = max(0, round((float) $raw[$k], 1));
            }
        }
        return $clean;
    }

    public function recalculateSlotsForRecipe(int $itemId): void
    {
        RotatingMenuSchedule::whereNotNull('recipe_items')->get()->each(function (RotatingMenuSchedule $rm) use ($itemId) {
            $list = is_array($rm->recipe_items) ? $rm->recipe_items : [];
            $hasItem = collect($list)->contains(fn ($r) => (int) ($r['item_id'] ?? 0) === $itemId);
            if (!$hasItem) {
                return;
            }
            $composed = $this->composeMealFromRecipes($list);
            $rm->update([
                'recipe_items'   => $composed['recipe_items'],
                'meal_name'      => $composed['meal_name'],
                'calories_kcal'  => $composed['calories_kcal'],
                'protein_g'      => $composed['protein_g'],
                'carbs_g'        => $composed['carbs_g'],
                'fat_g'          => $composed['fat_g'],
                'fiber_g'        => $composed['fiber_g'],
                'micronutrients' => $composed['micronutrients'],
            ]);
        });
    }

    public function parseBasePortion(?string $servingSize): array
    {
        $raw = trim((string) $servingSize);
        if (preg_match('/^(\d+(?:\.\d+)?)\s*([a-zA-Z%]+.*)?$/', $raw, $m)) {
            $amount = (float) $m[1];
            $unit = trim((string) ($m[2] ?? 'portion'));
            if ($amount > 0) {
                return ['amount' => $amount, 'unit' => $unit ?: 'g'];
            }
        }
        return ['amount' => 1.0, 'unit' => $raw ?: 'portion'];
    }

    public function formatScaledPortion(float $qty, ?string $servingSize): string
    {
        $base = $this->parseBasePortion($servingSize);
        $raw = trim((string) $servingSize);
        if (preg_match('/^\d+(?:\.\d+)?/', $raw)) {
            $scaled = round($base['amount'] * $qty, 1);
            $numStr = fmod($scaled, 1.0) === 0.0 ? (string) (int) $scaled : rtrim(rtrim(number_format($scaled, 1, '.', ''), '0'), '.');
            return $numStr . ($base['unit'] === 'pcs' || $base['unit'] === 'pc' || $base['unit'] === 'portion' ? ' ' . $base['unit'] : $base['unit']);
        }
        $qStr = fmod($qty, 1.0) === 0.0 ? (string) (int) $qty : rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.');
        return $raw ? "{$qStr}× {$raw}" : "{$qStr}×";
    }

    /**
     * Compose a meal's name, preference, and summed macro + micro nutrients from individual recipe items.
     *
     * @param  array<int, array{item_id:int, qty?:int|float}>  $entries
     */
    public function composeMealFromRecipes(array $entries): array
    {
        $qtyMap = [];
        foreach ($entries as $entry) {
            $id = (int) ($entry['item_id'] ?? 0);
            $qty = round(max(0.0, (float) ($entry['qty'] ?? 1)), 2);
            if ($id > 0 && $qty > 0) {
                $qtyMap[$id] = round(($qtyMap[$id] ?? 0.0) + $qty, 2);
            }
        }

        if (empty($qtyMap)) {
            return [
                'recipe_items'    => [],
                'meal_name'       => 'Custom Meal Slot',
                'meal_preference' => 'Veg',
                'calories_kcal'   => 0,
                'protein_g'       => 0,
                'carbs_g'         => 0,
                'fat_g'           => 0,
                'fiber_g'         => 0,
                'micronutrients'  => array_fill_keys(self::MICRO_KEYS, 0),
            ];
        }

        $items = Item::whereIn('id', array_keys($qtyMap))->get()->keyBy('id');
        $composed = [];
        $names = [];
        $hasNonVeg = false;
        $kcal = 0.0;
        $protein = 0.0;
        $carbs = 0.0;
        $fat = 0.0;
        $fiber = 0.0;
        $micros = array_fill_keys(self::MICRO_KEYS, 0.0);

        foreach ($qtyMap as $id => $qty) {
            $item = $items->get($id);
            if (!$item) {
                continue;
            }
            $pref = (int) $item->item_type === ItemType::NON_VEG ? 'Non-Veg' : 'Veg';
            if ($pref === 'Non-Veg') {
                $hasNonVeg = true;
            }
            $itemMicros = is_array($item->micronutrients) ? $item->micronutrients : [];
            $iKcal = (int) ($item->calories_kcal ?? 0);
            $iPro = (int) ($item->protein_g ?? 0);
            $iCarb = (int) ($item->carbs_g ?? 0);
            $iFat = (int) ($item->fat_g ?? 0);
            $iFib = (int) ($item->fiber_g ?? 0);

            $kcal += $iKcal * $qty;
            $protein += $iPro * $qty;
            $carbs += $iCarb * $qty;
            $fat += $iFat * $qty;
            $fiber += $iFib * $qty;

            foreach (self::MICRO_KEYS as $mk) {
                $micros[$mk] = round($micros[$mk] + ((float) ($itemMicros[$mk] ?? 0)) * $qty, 1);
            }

            $basePortion = $this->parseBasePortion($item->serving_size);
            $portionLabel = $this->formatScaledPortion($qty, $item->serving_size);

            $composed[] = [
                'item_id'         => $item->id,
                'name'            => $item->name,
                'thumb'           => !empty($item->getFirstMediaUrl('item')) ? $item->thumb : null,
                'serving_size'    => $item->serving_size,
                'base_amount'     => $basePortion['amount'],
                'base_unit'       => $basePortion['unit'],
                'portion_label'   => $portionLabel,
                'qty'             => $qty,
                'price'           => round((float) $item->price, 2),
                'cost_price'      => round((float) ($item->cost_price ?? 0), 2),
                'meal_preference' => $pref,
                'recipe_role'     => $item->recipe_role,
                'calories_kcal'   => $iKcal,
                'protein_g'       => $iPro,
                'carbs_g'         => $iCarb,
                'fat_g'           => $iFat,
                'fiber_g'         => $iFib,
                'micronutrients'  => $itemMicros,
            ];
            $names[] = abs($qty - 1.0) > 0.01 ? "{$item->name} ({$portionLabel})" : $item->name;
        }

        return [
            'recipe_items'    => $composed,
            'meal_name'       => Str::limit(implode(' + ', $names), 500, '') ?: 'Custom Meal Slot',
            'meal_preference' => $hasNonVeg ? 'Non-Veg' : 'Veg',
            'calories_kcal'   => (int) round($kcal),
            'protein_g'       => (int) round($protein),
            'carbs_g'         => (int) round($carbs),
            'fat_g'           => (int) round($fat),
            'fiber_g'         => (int) round($fiber),
            'micronutrients'  => $micros,
        ];
    }

    /**
     * Mutate an existing list of recipe_items (`add_recipe`, `remove_recipe`, `set_qty`).
     *
     * @return array<int, array{item_id:int, qty:float}>
     */
    public function mutateRecipeList(array $currentItems, string $action, int $itemId, ?float $qty = null): array
    {
        $entries = [];
        foreach ($currentItems as $row) {
            $id = (int) ($row['item_id'] ?? 0);
            $q = round(max(0.1, (float) ($row['qty'] ?? 1)), 2);
            if ($id > 0) {
                $entries[$id] = $q;
            }
        }

        if ($action === 'add_recipe') {
            $delta = round(max(0.25, (float) ($qty ?? 1)), 2);
            $entries[$itemId] = round(($entries[$itemId] ?? 0.0) + $delta, 2);
        } elseif ($action === 'remove_recipe') {
            unset($entries[$itemId]);
        } elseif ($action === 'set_qty') {
            $target = round((float) ($qty ?? 1), 2);
            if ($target <= 0.0) {
                unset($entries[$itemId]);
            } else {
                $entries[$itemId] = $target;
            }
        }

        $out = [];
        foreach ($entries as $id => $q) {
            $out[] = ['item_id' => $id, 'qty' => $q];
        }
        return $out;
    }

    public function rotatingMenu(?string $goalType = null): \Illuminate\Support\Collection
    {
        $query = RotatingMenuSchedule::query()
            ->orderBy('goal_type')
            ->orderBy('week_number')
            ->orderBy('day_of_week')
            ->orderBy('meal_slot');
        if ($goalType && in_array($goalType, self::GOAL_TYPES, true)) {
            $query->where('goal_type', $goalType);
        }
        return $query->get();
    }

    public function resolveDefaultMenuForDate(
        MealSubscription $sub,
        Carbon $date,
        string $slot,
        ?string $prefOverride = null
    ): array {
        $start = $sub->start_date ? Carbon::parse($sub->start_date, self::TZ)->startOfDay() : $date->copy();
        $daysDiff = max(0, $start->diffInDays($date->copy()->startOfDay(), false));
        $week = ((int) floor($daysDiff / 7) % 4) + 1;
        $dow = min(7, max(1, (int) $date->dayOfWeekIso));

        $pref = $prefOverride ?: $sub->meal_preference;
        if ($pref === 'Both') {
            $pref = ($slot === 'Dinner') ? 'Veg' : 'Non-Veg';
        } elseif (!in_array($pref, ['Veg', 'Non-Veg'], true)) {
            $pref = 'Non-Veg';
        }

        $sub->loadMissing('healthProfile');
        $goalType = $this->resolveGoalTemplateKey($sub->healthProfile?->fitness_goal);

        $menu = RotatingMenuSchedule::where('week_number', $week)
            ->where('day_of_week', $dow)
            ->where('meal_slot', $slot)
            ->where('meal_preference', $pref)
            ->where('goal_type', $goalType)
            ->first()
            ?? RotatingMenuSchedule::where('week_number', $week)
                ->where('day_of_week', $dow)
                ->where('meal_slot', $slot)
                ->where('meal_preference', $pref)
                ->where('goal_type', 'high_protein')
                ->first()
            ?? RotatingMenuSchedule::where('meal_slot', $slot)
                ->where('meal_preference', $pref)
                ->where('goal_type', $goalType)
                ->first()
            ?? RotatingMenuSchedule::where('meal_slot', $slot)
                ->where('meal_preference', $pref)
                ->first();

        if (!$menu) {
            return [
                'planned_meal_name' => $pref === 'Veg'
                    ? 'Balanced Fit Panther Veg Meal Box'
                    : 'High-Protein Fit Panther Non-Veg Meal Box',
                'meal_preference'   => $pref,
                'calories_kcal'     => $pref === 'Veg' ? 490 : 540,
                'protein_g'         => $pref === 'Veg' ? 24 : 40,
                'carbs_g'           => 52,
                'fat_g'             => 16,
                'fiber_g'           => 8,
                'target_nutrition'  => $this->defaultTargetNutrition($slot, $pref, $goalType),
            ];
        }

        return [
            'rotating_menu_id'  => $menu->id,
            'planned_meal_name' => $menu->meal_name,
            'recipe_items'      => $menu->recipe_items,
            'meal_preference'   => $menu->meal_preference,
            'calories_kcal'     => $menu->calories_kcal,
            'protein_g'         => $menu->protein_g,
            'carbs_g'           => $menu->carbs_g,
            'fat_g'             => $menu->fat_g,
            'fiber_g'           => $menu->fiber_g,
            'micronutrients'    => $menu->micronutrients,
            'target_nutrition'  => $menu->target_nutrition ?: $this->defaultTargetNutrition($slot, $menu->meal_preference ?: $pref, $menu->goal_type ?: $goalType),
        ];
    }

    /**
     * Backfill any legacy daily delivery rows that don't yet have a planned dish assigned.
     */
    public function backfillPlannedDishes(MealSubscription $sub): MealSubscription
    {
        $missing = $sub->dailyDeliveries()
            ->where(function ($q) {
                $q->whereNull('planned_meal_name')
                    ->orWhereNull('micronutrients')
                    ->orWhereNull('recipe_items')
                    ->orWhereNull('target_nutrition');
            })
            ->get();
        foreach ($missing as $d) {
            if ($d->planned_meal_name) {
                $patch = [];
                if ($d->rotating_menu_id) {
                    $rm = RotatingMenuSchedule::find($d->rotating_menu_id);
                    if ($rm) {
                        if (!$d->micronutrients && $rm->micronutrients) {
                            $patch['micronutrients'] = $rm->micronutrients;
                        }
                        if ($d->recipe_items === null && $rm->recipe_items !== null) {
                            $patch['recipe_items'] = $rm->recipe_items;
                        }
                        if (!$d->target_nutrition) {
                            $patch['target_nutrition'] = $rm->target_nutrition ?: $this->defaultTargetNutrition((string) $d->meal_slot, (string) ($d->meal_preference ?: 'Non-Veg'));
                        }
                    }
                } elseif (!$d->target_nutrition) {
                    $patch['target_nutrition'] = $this->defaultTargetNutrition((string) $d->meal_slot, (string) ($d->meal_preference ?: 'Non-Veg'));
                }
                if ($patch) {
                    $d->update($patch);
                }
                continue;
            }
            $attrs = $this->resolveDefaultMenuForDate(
                $sub,
                Carbon::parse($d->delivery_date, self::TZ),
                (string) $d->meal_slot
            );
            $d->update($attrs);
        }

        return $sub->fresh(['healthProfile', 'dailyDeliveries' => function ($q) {
            $q->orderBy('delivery_date')->orderBy('meal_slot');
        }, 'skipRequests']);
    }

    /**
     * Swap/customize a single planned meal inside a subscription (enforcing cutoffs unless bypassed).
     *
     * @throws Exception
     */
    public function customizeDelivery(
        MealSubscription $sub,
        int $deliveryId,
        array $payload,
        bool $bypassCutoff = false
    ): MealSubscription {
        $delivery = SubscriptionDailyDelivery::where('id', $deliveryId)
            ->where('subscription_id', $sub->id)
            ->firstOrFail();

        if (!in_array($delivery->status, ['scheduled', 'paused'], true)) {
            throw new Exception('Only upcoming scheduled or paused meals can be customized.', 422);
        }

        $settings = $this->getSettings();
        $now = Carbon::now(self::TZ);
        $delivDate = Carbon::parse($delivery->delivery_date, self::TZ)->startOfDay();

        if (!$bypassCutoff && $delivDate->lt($now->copy()->startOfDay())) {
            throw new Exception('Cannot edit meals in the past.', 422);
        }
        if (!$bypassCutoff && $delivDate->isToday()) {
            $cutoffStr = $delivery->meal_slot === 'Lunch'
                ? $sub->effectiveLunchCutoff($settings)
                : $sub->effectiveDinnerCutoff($settings);
            $cutoffAt = Carbon::parse($delivDate->toDateString() . ' ' . $cutoffStr, self::TZ);
            if ($now->gte($cutoffAt)) {
                throw new Exception(
                    sprintf('%s meal planner cutoff (%s) has passed for today.', $delivery->meal_slot, $cutoffAt->format('h:i A')),
                    422
                );
            }
        }

        $updates = ['is_customized' => true];
        $action = $payload['action'] ?? null;

        if (!empty($payload['recipe_items']) && is_array($payload['recipe_items'])) {
            $composed = $this->composeMealFromRecipes($payload['recipe_items']);
            if (empty($composed['recipe_items'])) {
                throw new Exception('A meal must contain at least 1 recipe. Use Skip to skip this meal.', 422);
            }
            $updates['recipe_items']      = $composed['recipe_items'];
            $updates['planned_meal_name'] = $composed['meal_name'];
            $updates['meal_preference']   = $composed['meal_preference'];
            $updates['calories_kcal']     = $composed['calories_kcal'];
            $updates['protein_g']         = $composed['protein_g'];
            $updates['carbs_g']           = $composed['carbs_g'];
            $updates['fat_g']             = $composed['fat_g'];
            $updates['fiber_g']           = $composed['fiber_g'];
            $updates['micronutrients']    = $composed['micronutrients'];
        } elseif ($action && !empty($payload['item_id'])) {
            $baseList = is_array($delivery->recipe_items) ? $delivery->recipe_items : [];
            if (empty($baseList) && $delivery->rotating_menu_id) {
                $rm = RotatingMenuSchedule::find($delivery->rotating_menu_id);
                if ($rm && is_array($rm->recipe_items)) {
                    $baseList = $rm->recipe_items;
                }
            }
            $nextEntries = $this->mutateRecipeList(
                $baseList,
                (string) $action,
                (int) $payload['item_id'],
                isset($payload['qty']) ? (float) $payload['qty'] : null
            );
            $composed = $this->composeMealFromRecipes($nextEntries);
            if (empty($composed['recipe_items'])) {
                throw new Exception('A meal must contain at least 1 recipe. Use Skip to skip this meal.', 422);
            }
            $updates['recipe_items']      = $composed['recipe_items'];
            $updates['planned_meal_name'] = $composed['meal_name'];
            $updates['meal_preference']   = $composed['meal_preference'];
            $updates['calories_kcal']     = $composed['calories_kcal'];
            $updates['protein_g']         = $composed['protein_g'];
            $updates['carbs_g']           = $composed['carbs_g'];
            $updates['fat_g']             = $composed['fat_g'];
            $updates['fiber_g']           = $composed['fiber_g'];
            $updates['micronutrients']    = $composed['micronutrients'];
        } elseif (!empty($payload['rotating_menu_id'])) {
            $menu = RotatingMenuSchedule::findOrFail((int) $payload['rotating_menu_id']);
            $updates['rotating_menu_id']  = $menu->id;
            $updates['planned_meal_name'] = $menu->meal_name;
            $updates['recipe_items']      = $menu->recipe_items;
            $updates['meal_preference']   = $menu->meal_preference;
            $updates['calories_kcal']     = $menu->calories_kcal;
            $updates['protein_g']         = $menu->protein_g;
            $updates['carbs_g']           = $menu->carbs_g;
            $updates['fat_g']             = $menu->fat_g;
            $updates['fiber_g']           = $menu->fiber_g;
            $updates['micronutrients']    = $menu->micronutrients;
        } elseif (!empty($payload['item_id'])) {
            $composed = $this->composeMealFromRecipes([['item_id' => (int) $payload['item_id'], 'qty' => 1]]);
            $updates['menu_item_id']      = (int) $payload['item_id'];
            $updates['recipe_items']      = $composed['recipe_items'];
            $updates['planned_meal_name'] = $composed['meal_name'];
            $updates['meal_preference']   = $composed['meal_preference'];
            $updates['calories_kcal']     = $composed['calories_kcal'];
            $updates['protein_g']         = $composed['protein_g'];
            $updates['carbs_g']           = $composed['carbs_g'];
            $updates['fat_g']             = $composed['fat_g'];
            $updates['fiber_g']           = $composed['fiber_g'];
            $updates['micronutrients']    = $composed['micronutrients'];
        } else {
            if (!empty($payload['planned_meal_name'])) {
                $updates['planned_meal_name'] = Str::limit((string) $payload['planned_meal_name'], 500, '');
            }
            if (!empty($payload['meal_preference'])) {
                $updates['meal_preference'] = (string) $payload['meal_preference'];
            }
            if (!empty($payload['micronutrients']) && is_array($payload['micronutrients'])) {
                $updates['micronutrients'] = $payload['micronutrients'];
            }
        }

        if (array_key_exists('customization_notes', $payload)) {
            $notes = trim((string) ($payload['customization_notes'] ?? ''));
            $updates['customization_notes'] = $notes === '' ? null : Str::limit($notes, 255, '');
        }

        if (!empty($payload['target_nutrition']) && is_array($payload['target_nutrition'])) {
            $updates['target_nutrition'] = $payload['target_nutrition'];
        }

        $delivery->update($updates);

        return $this->backfillPlannedDishes($sub);
    }

    /**
     * Auto-fill a subscriber's upcoming meal planner using a Fit Panther goal strategy.
     */
    public function autoPlanSchedule(
        MealSubscription $sub,
        string $strategy,
        bool $bypassCutoff = false
    ): MealSubscription {
        $settings = $this->getSettings();
        $now = Carbon::now(self::TZ);
        $menus = RotatingMenuSchedule::all();

        $deliveries = $sub->dailyDeliveries()
            ->whereIn('status', ['scheduled', 'paused'])
            ->orderBy('delivery_date')
            ->orderBy('meal_slot')
            ->get();

        foreach ($deliveries as $idx => $d) {
            $delivDate = Carbon::parse($d->delivery_date, self::TZ)->startOfDay();
            if (!$bypassCutoff && $delivDate->lt($now->copy()->startOfDay())) {
                continue;
            }
            if (!$bypassCutoff && $delivDate->isToday()) {
                $cutoffStr = $d->meal_slot === 'Lunch'
                    ? $sub->effectiveLunchCutoff($settings)
                    : $sub->effectiveDinnerCutoff($settings);
                $cutoffAt = Carbon::parse($delivDate->toDateString() . ' ' . $cutoffStr, self::TZ);
                if ($now->gte($cutoffAt)) {
                    continue;
                }
            }

            if ($strategy === 'balanced' || $menus->isEmpty()) {
                $attrs = $this->resolveDefaultMenuForDate($sub, $delivDate, (string) $d->meal_slot);
                $d->update(array_merge($attrs, ['is_customized' => false, 'customization_notes' => null]));
                continue;
            }

            $goalTemplateMap = [
                'high_protein'      => 'high_protein',
                'low_carb_fat_burn' => 'weight_loss',
                'weight_gain'       => 'weight_gain',
                'eating_healthy'    => 'eating_healthy',
            ];
            $slotPool = $menus->where('meal_slot', $d->meal_slot);
            if (isset($goalTemplateMap[$strategy])) {
                $goalMatched = $slotPool->where('goal_type', $goalTemplateMap[$strategy]);
                if ($goalMatched->isNotEmpty()) {
                    $slotPool = $goalMatched;
                }
            }
            if ($strategy === 'pure_veg') {
                $pool = $slotPool->where('meal_preference', 'Veg');
            } else {
                $pref = $sub->meal_preference === 'Veg' ? 'Veg' : ($sub->meal_preference === 'Both' ? ($d->meal_slot === 'Dinner' ? 'Veg' : 'Non-Veg') : 'Non-Veg');
                $pool = $slotPool->where('meal_preference', $pref);
            }
            if ($pool->isEmpty()) {
                $pool = $slotPool->isNotEmpty() ? $slotPool : $menus;
            }

            $note = null;
            if ($strategy === 'high_protein') {
                $sorted = $pool->sortByDesc('protein_g')->values();
                $pick = $sorted[$idx % min(6, $sorted->count())];
                $note = 'Goal Planner: High Protein';
            } elseif ($strategy === 'low_carb_fat_burn') {
                $sorted = $pool->sortBy('calories_kcal')->values();
                $pick = $sorted[$idx % min(6, $sorted->count())];
                $note = 'Goal Planner: Weight Loss / Fat Burn';
            } elseif ($strategy === 'weight_gain') {
                $sorted = $pool->sortByDesc('calories_kcal')->values();
                $pick = $sorted[$idx % min(6, $sorted->count())];
                $note = 'Goal Planner: Weight Gain / Bulking';
            } elseif ($strategy === 'eating_healthy') {
                $list = $pool->sortByDesc('fiber_g')->values();
                $pick = $list[$idx % min(6, $list->count())];
                $note = 'Goal Planner: Eating Healthy';
            } elseif ($strategy === 'tamil_traditional') {
                $trad = $pool->filter(fn ($m) => preg_match('/millet|ragi|pasiparupu|chettinad|thatta|idly|dosa|parupu/i', (string) $m->meal_name))->values();
                $list = $trad->isNotEmpty() ? $trad : $pool->values();
                $pick = $list[$idx % $list->count()];
                $note = 'Goal Planner: Tamil Traditional';
            } else {
                $list = $pool->values();
                $pick = $list[$idx % $list->count()];
                $note = 'Goal Planner: Pure Veg Clean';
            }

            $d->update([
                'rotating_menu_id'    => $pick->id,
                'planned_meal_name'   => $pick->meal_name,
                'recipe_items'        => $pick->recipe_items,
                'meal_preference'     => $pick->meal_preference,
                'calories_kcal'       => $pick->calories_kcal,
                'protein_g'           => $pick->protein_g,
                'carbs_g'             => $pick->carbs_g,
                'fat_g'               => $pick->fat_g,
                'fiber_g'             => $pick->fiber_g,
                'micronutrients'      => $pick->micronutrients,
                'target_nutrition'    => $pick->target_nutrition ?: $this->defaultTargetNutrition((string) $d->meal_slot, (string) ($pick->meal_preference ?: 'Non-Veg'), (string) ($pick->goal_type ?: 'high_protein')),
                'customization_notes' => $note,
                'is_customized'       => true,
            ]);
        }

        return $this->backfillPlannedDishes($sub);
    }

    /**
     * Assign, append, remove, or set quantity of individual recipes inside a weekly rotating menu slot.
     */
    public function assignWeekMenuSlot(array $data): RotatingMenuSchedule
    {
        $week = (int) $data['week_number'];
        $day = (int) $data['day_of_week'];
        $slot = (string) $data['meal_slot'];
        $pref = (string) $data['meal_preference'];
        $rawGoal = (string) ($data['goal_type'] ?? 'high_protein');
        $goalType = in_array($rawGoal, self::GOAL_TYPES, true) ? $rawGoal : 'high_protein';

        $existing = RotatingMenuSchedule::where([
            'week_number'     => $week,
            'day_of_week'     => $day,
            'meal_slot'       => $slot,
            'meal_preference' => $pref,
            'goal_type'       => $goalType,
        ])->first();

        $action = $data['action'] ?? null;
        $sourceAttrs = [];

        if (!empty($data['target_nutrition']) && is_array($data['target_nutrition'])) {
            $cleanTarget = $this->sanitizeTargetNutrition($data['target_nutrition']);
            if (!empty($cleanTarget)) {
                $sourceAttrs['target_nutrition'] = $cleanTarget;
                if (!empty($data['apply_to_week'])) {
                    RotatingMenuSchedule::where('week_number', $week)
                        ->where('meal_slot', $slot)
                        ->where('meal_preference', $pref)
                        ->where('goal_type', $goalType)
                        ->update(['target_nutrition' => json_encode($cleanTarget)]);
                }
            }
        }

        if ($action === 'set_targets') {
            $targetNutrition = $sourceAttrs['target_nutrition']
                ?? $existing?->target_nutrition
                ?? $this->defaultTargetNutrition($slot, $pref, $goalType);
            $row = RotatingMenuSchedule::updateOrCreate(
                [
                    'week_number'     => $week,
                    'day_of_week'     => $day,
                    'meal_slot'       => $slot,
                    'meal_preference' => $pref,
                    'goal_type'       => $goalType,
                ],
                array_merge(
                    $existing ? [] : [
                        'meal_name'     => "Custom {$pref} {$slot}",
                        'calories_kcal' => 0,
                        'protein_g'     => 0,
                        'carbs_g'       => 0,
                        'fat_g'         => 0,
                        'fiber_g'       => 0,
                    ],
                    [
                        'target_nutrition' => $targetNutrition,
                        'status'           => Status::ACTIVE,
                    ]
                )
            );
            return $row->fresh();
        } elseif (array_key_exists('recipe_items', $data) && is_array($data['recipe_items'])) {
            $composed = $this->composeMealFromRecipes($data['recipe_items']);
            $sourceAttrs = array_merge($sourceAttrs, [
                'recipe_items'   => $composed['recipe_items'],
                'meal_name'      => $composed['meal_name'],
                'calories_kcal'  => $composed['calories_kcal'],
                'protein_g'      => $composed['protein_g'],
                'carbs_g'        => $composed['carbs_g'],
                'fat_g'          => $composed['fat_g'],
                'fiber_g'        => $composed['fiber_g'],
                'micronutrients' => $composed['micronutrients'],
            ]);
        } elseif ($action && !empty($data['item_id'])) {
            $current = is_array($existing?->recipe_items) ? $existing->recipe_items : [];
            $nextEntries = $this->mutateRecipeList(
                $current,
                (string) $action,
                (int) $data['item_id'],
                isset($data['qty']) ? (float) $data['qty'] : null
            );
            $composed = $this->composeMealFromRecipes($nextEntries);
            $sourceAttrs = array_merge($sourceAttrs, [
                'recipe_items'   => $composed['recipe_items'],
                'meal_name'      => $composed['meal_name'],
                'calories_kcal'  => $composed['calories_kcal'],
                'protein_g'      => $composed['protein_g'],
                'carbs_g'        => $composed['carbs_g'],
                'fat_g'          => $composed['fat_g'],
                'fiber_g'        => $composed['fiber_g'],
                'micronutrients' => $composed['micronutrients'],
            ]);
        } elseif (!empty($data['source_menu_id'])) {
            $src = RotatingMenuSchedule::findOrFail((int) $data['source_menu_id']);
            $sourceAttrs = array_merge($sourceAttrs, [
                'item_id'          => $src->item_id,
                'meal_name'        => $src->meal_name,
                'recipe_items'     => $src->recipe_items,
                'calories_kcal'    => $src->calories_kcal,
                'protein_g'        => $src->protein_g,
                'carbs_g'          => $src->carbs_g,
                'fat_g'            => $src->fat_g,
                'fiber_g'          => $src->fiber_g,
                'micronutrients'   => $src->micronutrients,
                'ingredients_list' => $src->ingredients_list,
                'dietary_tags'     => $src->dietary_tags,
                'prep_notes'       => $src->prep_notes,
                'allergen_info'    => $src->allergen_info,
            ]);
        } elseif (!empty($data['item_id'])) {
            $composed = $this->composeMealFromRecipes([['item_id' => (int) $data['item_id'], 'qty' => 1]]);
            $sourceAttrs = array_merge($sourceAttrs, [
                'item_id'        => (int) $data['item_id'],
                'recipe_items'   => $composed['recipe_items'],
                'meal_name'      => $composed['meal_name'],
                'calories_kcal'  => $composed['calories_kcal'],
                'protein_g'      => $composed['protein_g'],
                'carbs_g'        => $composed['carbs_g'],
                'fat_g'          => $composed['fat_g'],
                'fiber_g'        => $composed['fiber_g'],
                'micronutrients' => $composed['micronutrients'],
            ]);
        }

        if (empty($sourceAttrs['target_nutrition'])) {
            $sourceAttrs['target_nutrition'] = $existing?->target_nutrition ?: $this->defaultTargetNutrition($slot, $pref, $goalType);
        }

        $row = RotatingMenuSchedule::updateOrCreate(
            [
                'week_number'     => $week,
                'day_of_week'     => $day,
                'meal_slot'       => $slot,
                'meal_preference' => $pref,
                'goal_type'       => $goalType,
            ],
            array_merge($sourceAttrs, ['status' => Status::ACTIVE])
        );

        return $row->fresh();
    }

    private function pick(array $payload, array $keys, mixed $default = null): mixed
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $payload) && $payload[$key] !== null && $payload[$key] !== '') {
                return $payload[$key];
            }
        }
        return $default;
    }

    private function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw);
        if (strlen($digits) > 10 && str_starts_with($digits, '91')) {
            return substr($digits, -10);
        }
        return $digits;
    }

    private function parseHeightWeight(string $raw): array
    {
        if (preg_match_all('/\d+(?:\.\d+)?/', $raw, $m) && count($m[0]) >= 2) {
            return [(float) $m[0][0], (float) $m[0][1]];
        }
        return [null, null];
    }

    private function parseDurationDays(string $raw, int $defaultTrialDays): int
    {
        if (preg_match('/(\d+)/', $raw, $m)) {
            $days = (int) $m[1];
            return $days > 0 ? $days : $defaultTrialDays;
        }
        return 7;
    }

    private function normalizeMealSlot(string $raw, int $mealsPerDay): string
    {
        $lower = strtolower($raw);
        if (str_contains($lower, 'lunch') && str_contains($lower, 'dinner')) {
            return 'Lunch & Dinner';
        }
        if (str_contains($lower, 'dinner')) {
            return 'Dinner';
        }
        if (str_contains($lower, 'lunch')) {
            return 'Lunch';
        }
        return $mealsPerDay === 2 ? 'Lunch & Dinner' : 'Lunch';
    }

    private function slotsForMealSlot(string $mealSlot): array
    {
        return match ($mealSlot) {
            'Lunch & Dinner' => ['Lunch', 'Dinner'],
            'Dinner'         => ['Dinner'],
            default          => ['Lunch'],
        };
    }

    private function resolveRateForPlan(
        string $planCode,
        int $durationDays,
        bool $isTrial,
        SubscriptionSetting $settings,
        string $mealPreference = 'Non-Veg',
        int $mealsPerDay = 1
    ): float {
        $catalog = $settings->getPlansCatalog();
        $matchedPlan = null;
        foreach ($catalog as $plan) {
            if (($plan['code'] ?? '') === $planCode) {
                $matchedPlan = $plan;
                break;
            }
        }
        if (!$matchedPlan) {
            foreach ($catalog as $plan) {
                if (($plan['enabled'] ?? true) && $durationDays >= (int) ($plan['min_days'] ?? 1) && $durationDays <= (int) ($plan['max_days'] ?? 90)) {
                    $matchedPlan = $plan;
                    break;
                }
            }
        }

        if ($matchedPlan && isset($matchedPlan['rate_per_meal'])) {
            $isVegOnly = strcasecmp(trim($mealPreference), 'Veg') === 0;
            $baseRate = ($isVegOnly && !empty($matchedPlan['veg_rate_per_meal']))
                ? (float) $matchedPlan['veg_rate_per_meal']
                : (float) $matchedPlan['rate_per_meal'];

            $twoMealDiscount = (float) ($matchedPlan['two_meal_discount_percent'] ?? 0);
            if ($mealsPerDay >= 2 && $twoMealDiscount > 0) {
                $baseRate = round($baseRate * (1 - min(50, max(0, $twoMealDiscount)) / 100), 2);
            }
            return $baseRate;
        }

        return $this->defaultRateForPlan($durationDays, $isTrial, $settings);
    }

    private function defaultRateForPlan(int $durationDays, bool $isTrial, SubscriptionSetting $settings): float
    {
        if ($isTrial) {
            if ((float) ($settings->trial_rate_per_meal ?? 0) > 0) {
                return (float) $settings->trial_rate_per_meal;
            }
            return $settings->default_trial_meals > 0
                ? round((float) $settings->default_trial_price / (int) $settings->default_trial_meals, 2)
                : 250.00;
        }
        return match (true) {
            $durationDays >= 24 => (float) ($settings->monthly_rate_per_meal ?: 200.00),
            $durationDays >= 14 => (float) ($settings->biweekly_rate_per_meal ?: 210.00),
            default             => (float) ($settings->weekly_rate_per_meal ?: 220.00),
        };
    }
}
