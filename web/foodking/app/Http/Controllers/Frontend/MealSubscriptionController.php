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
        $plans = array_values(array_filter(
            $settings->getPlansCatalog(),
            fn ($p) => ($p['enabled'] ?? true) === true
        ));

        return response()->json([
            'status' => true,
            'data'   => [
                'settings'      => $settings,
                'rotating_menu' => $this->service->rotatingMenu(),
                'recipes'       => $this->service->listIndividualRecipes(),
                'menu_items'    => \App\Models\Item::where('status', \App\Enums\Status::ACTIVE)
                    ->orderBy('name')
                    ->get([
                        'id', 'name', 'item_type', 'price', 'caution', 'description',
                        'calories_kcal', 'protein_g', 'carbs_g', 'fat_g', 'fiber_g', 'micronutrients',
                        'is_recipe', 'recipe_role', 'serving_size',
                    ]),
                'plans'         => $plans,
            ],
        ]);
    }

    public function onboard(Request $request): JsonResponse
    {
        try {
            $source = $request->input('lead_source') === 'public_form' ? 'public_form' : 'customer_portal';
            $sub = $this->service->ingestLead($request->all(), $source, $request->user('sanctum'));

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
            ->get()
            ->map(fn ($s) => $s->dailyDeliveries->contains(fn ($d) => empty($d->planned_meal_name))
                ? $this->service->backfillPlannedDishes($s)
                : $s
            );

        return response()->json([
            'status' => true,
            'data'   => $subs,
        ]);
    }

    public function customizePlannerMeal(Request $request, MealSubscription $mealSubscription): JsonResponse
    {
        if ((int) $mealSubscription->user_id !== (int) $request->user()->id) {
            return response()->json(['status' => false, 'message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'delivery_id'         => 'required|integer',
            'rotating_menu_id'    => 'nullable|integer|exists:rotating_menu_schedules,id',
            'item_id'             => 'nullable|integer|exists:items,id',
            'action'              => 'nullable|in:add_recipe,remove_recipe,set_qty,replace',
            'qty'                 => 'nullable|numeric|min:0|max:20',
            'recipe_items'        => 'nullable|array',
            'recipe_items.*.item_id' => 'required_with:recipe_items|integer|exists:items,id',
            'recipe_items.*.qty'  => 'nullable|numeric|min:0.1|max:20',
            'planned_meal_name'   => 'nullable|string|max:500',
            'meal_preference'     => 'nullable|string|max:40',
            'customization_notes' => 'nullable|string|max:255',
            'micronutrients'      => 'nullable|array',
        ]);

        try {
            $updated = $this->service->customizeDelivery($mealSubscription, (int) $data['delivery_id'], $data, false);
            return response()->json([
                'status'  => true,
                'message' => 'Meal customized in your planner.',
                'data'    => $updated,
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function autoPlanMySchedule(Request $request, MealSubscription $mealSubscription): JsonResponse
    {
        if ((int) $mealSubscription->user_id !== (int) $request->user()->id) {
            return response()->json(['status' => false, 'message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'strategy' => 'required|in:balanced,high_protein,low_carb_fat_burn,pure_veg,tamil_traditional',
        ]);

        try {
            $updated = $this->service->autoPlanSchedule($mealSubscription, $data['strategy'], false);
            return response()->json([
                'status'  => true,
                'message' => 'Your meal planner has been updated.',
                'data'    => $updated,
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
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
