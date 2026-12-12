<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\MealSubscription;
use App\Models\SubscriptionDailyDelivery;
use App\Services\MealSubscriptionService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MealSubscriptionController extends Controller
{
    public function __construct(private readonly MealSubscriptionService $service)
    {
    }

    public function config(): JsonResponse
    {
        $settings = $this->service->getSettings();
        return response()->json([
            'status' => true,
            'data'   => [
                'settings'      => $settings,
                'rotating_menu' => $this->service->rotatingMenu(),
                'plans'         => [
                    [
                        'code'         => 'trial',
                        'name'         => 'Trial Plan',
                        'is_trial'     => true,
                        'days'         => $settings->default_trial_days,
                        'rate_per_meal'=> $settings->default_trial_meals > 0
                            ? round($settings->default_trial_price / $settings->default_trial_meals, 2)
                            : 250,
                        'badge'        => 'Starter',
                    ],
                    [
                        'code'          => 'weekly_7d',
                        'name'          => 'Weekly Plan (7 Days)',
                        'is_trial'      => false,
                        'days'          => 7,
                        'rate_per_meal' => 220,
                        'badge'         => 'Flexible',
                    ],
                    [
                        'code'          => 'biweekly_14d',
                        'name'          => '2-Week Plan (14 Days)',
                        'is_trial'      => false,
                        'days'          => 14,
                        'rate_per_meal' => 210,
                        'badge'         => 'Popular',
                    ],
                    [
                        'code'          => 'monthly_30d',
                        'name'          => 'Monthly Plan (30 Days)',
                        'is_trial'      => false,
                        'days'          => 30,
                        'rate_per_meal' => 200,
                        'badge'         => 'Best Value',
                    ],
                ],
            ],
        ]);
    }

    public function onboard(Request $request): JsonResponse
    {
        try {
            $sub = $this->service->ingestLead($request->all(), 'customer_portal', $request->user('sanctum'));

            if ($request->hasFile('payment_proof') || $request->filled('utr_reference') || $request->input('payment_method') === 'gateway') {
                $sub = $this->service->submitPaymentProof(
                    $sub,
                    (string) $request->input('payment_method', 'upi_qr'),
                    $request->input('utr_reference'),
                    $request->file('payment_proof'),
                    $request->input('payment_reference')
                );
            }

            return response()->json([
                'status'  => true,
                'message' => 'Meal plan submitted successfully.',
                'data'    => $sub,
            ], 201);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function mySubscriptions(Request $request): JsonResponse
    {
        $subs = MealSubscription::with(['healthProfile', 'dailyDeliveries' => function ($q) {
            $q->orderBy('delivery_date')->orderBy('meal_slot');
        }, 'skipRequests'])
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'status' => true,
            'data'   => $subs,
        ]);
    }

    public function submitPayment(Request $request, MealSubscription $mealSubscription): JsonResponse
    {
        if ((int) $mealSubscription->user_id !== (int) $request->user()->id) {
            return response()->json(['status' => false, 'message' => 'Forbidden.'], 403);
        }

        try {
            $sub = $this->service->submitPaymentProof(
                $mealSubscription,
                (string) $request->input('payment_method', 'upi_qr'),
                $request->input('utr_reference'),
                $request->file('payment_proof'),
                $request->input('payment_reference')
            );
            return response()->json([
                'status'  => true,
                'message' => $sub->payment_status === 'paid'
                    ? 'Payment confirmed and subscription activated.'
                    : 'Payment proof submitted for admin verification.',
                'data'    => $sub,
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function skipMeal(Request $request, MealSubscription $mealSubscription): JsonResponse
    {
        if ((int) $mealSubscription->user_id !== (int) $request->user()->id) {
            return response()->json(['status' => false, 'message' => 'Forbidden.'], 403);
        }

        $request->validate([
            'skip_date' => 'required|date',
            'meal_slot' => 'required|in:Lunch,Dinner,Both',
            'reason'    => 'nullable|string|max:191',
        ]);

        try {
            $result = $this->service->requestSkip(
                $mealSubscription,
                (string) $request->input('skip_date'),
                (string) $request->input('meal_slot'),
                $request->input('reason'),
                false
            );
            return response()->json([
                'status'  => true,
                'message' => 'Meal skipped before cutoff and plan end date extended.',
                'data'    => $result['subscription'],
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function togglePause(Request $request, MealSubscription $mealSubscription): JsonResponse
    {
        if ((int) $mealSubscription->user_id !== (int) $request->user()->id) {
            return response()->json(['status' => false, 'message' => 'Forbidden.'], 403);
        }

        $pause = $request->boolean('pause', $mealSubscription->status !== 'paused');
        $sub = $this->service->togglePause($mealSubscription, $pause);
        return response()->json([
            'status'  => true,
            'message' => $pause ? 'Subscription paused.' : 'Subscription resumed.',
            'data'    => $sub,
        ]);
    }

    public function deliveryPartnerList(Request $request): JsonResponse
    {
        $date = (string) $request->query('date', Carbon::now(MealSubscriptionService::TZ)->toDateString());
        $deliveries = SubscriptionDailyDelivery::with(['user', 'subscription.healthProfile'])
            ->whereDate('delivery_date', $date)
            ->whereNotIn('status', ['skipped', 'paused', 'cancelled'])
            ->where(function ($q) use ($request) {
                $q->where('driver_id', $request->user()->id)->orWhereNull('driver_id');
            })
            ->orderBy('meal_slot')
            ->orderBy('id')
            ->get();

        return response()->json([
            'status' => true,
            'data'   => $deliveries,
        ]);
    }

    public function deliveryPartnerStatus(Request $request, SubscriptionDailyDelivery $delivery): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:out_for_delivery,delivered',
        ]);

        $updated = $this->service->updateDeliveryStatus(
            $delivery,
            (string) $request->input('status'),
            $request->user()->id
        );

        return response()->json([
            'status'  => true,
            'message' => 'Delivery status updated.',
            'data'    => $updated,
        ]);
    }
}
