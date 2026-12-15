<?php

namespace App\Http\Controllers\Admin;

use App\Models\Item;
use App\Models\MealSubscription;
use App\Models\RotatingMenuSchedule;
use App\Models\SubscriptionDailyDelivery;
use App\Services\MealSubscriptionService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class MealSubscriptionController extends AdminController implements HasMiddleware
{
    public function __construct(private readonly MealSubscriptionService $service)
    {
        parent::__construct();
    }

    public static function middleware(): array
    {
        return [
            new Middleware('permission:meal-subscriptions'),
        ];
    }

    public function summary(Request $request): JsonResponse
    {
        $date = $request->query('date');
        return response()->json([
            'status' => true,
            'data'   => $this->service->dashboardSummary($date ? (string) $date : null),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = MealSubscription::with(['user', 'healthProfile', 'skipRequests'])
            ->orderByDesc('id');

        if ($segment = $request->query('segment')) {
            if ($segment === 'leads') {
                $query->where(function ($q) {
                    $q->where('status', 'lead')
                        ->orWhereIn('payment_status', ['pending', 'verification_pending']);
                });
            } elseif ($segment === 'subscribers') {
                $query->whereIn('status', ['active', 'paused', 'completed']);
            } elseif ($segment === 'expiring') {
                $query->where('status', 'active')->where('meals_remaining', '<=', 3);
            }
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($payStatus = $request->query('payment_status')) {
            $query->where('payment_status', $payStatus);
        }
        if ($request->boolean('is_trial')) {
            $query->where('is_trial', true);
        }
        if ($search = trim((string) $request->query('search', ''))) {
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return response()->json([
            'status' => true,
            'data'   => $query->get(),
        ]);
    }

    public function show(MealSubscription $mealSubscription): JsonResponse
    {
        if ($mealSubscription->dailyDeliveries()->count() === 0 && $mealSubscription->status !== 'cancelled') {
            $this->service->generateDailySchedule($mealSubscription);
        }

        if ($mealSubscription->dailyDeliveries()->whereNull('planned_meal_name')->exists()) {
            $sub = $this->service->backfillPlannedDishes($mealSubscription);
        } else {
            $sub = $mealSubscription->load(['user', 'healthProfile', 'dailyDeliveries' => fn ($q) => $q->orderBy('delivery_date')->orderBy('meal_slot'), 'skipRequests']);
        }
        $sub->load('user');

        return response()->json([
            'status' => true,
            'data'   => $sub,
        ]);
    }

    public function customizePlannerMeal(Request $request, MealSubscription $mealSubscription): JsonResponse
    {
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
            'target_nutrition'    => 'nullable|array',
        ]);

        try {
            $updated = $this->service->customizeDelivery($mealSubscription, (int) $data['delivery_id'], $data, true);
            $updated->load('user');
            return response()->json([
                'status'  => true,
                'message' => 'Subscriber meal planner box updated.',
                'data'    => $updated,
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function autoPlanSchedule(Request $request, MealSubscription $mealSubscription): JsonResponse
    {
        $data = $request->validate([
            'strategy' => 'required|in:balanced,high_protein,low_carb_fat_burn,weight_gain,eating_healthy,pure_veg,tamil_traditional',
        ]);

        try {
            $updated = $this->service->autoPlanSchedule($mealSubscription, $data['strategy'], true);
            $updated->load('user');
            return response()->json([
                'status'  => true,
                'message' => 'Subscriber meal planner auto-filled by goal.',
                'data'    => $updated,
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $source = (string) $request->input('source', 'admin_manual');
            $sub = $this->service->ingestLead($request->all(), $source);
            if ($request->boolean('activate_now') && $sub->status !== 'active') {
                $sub = $this->service->activateSubscription($sub, $request->user()?->id, [
                    'payment_method' => $request->input('payment_method', 'upi_qr'),
                    'utr_reference'  => $request->input('utr_reference'),
                    'amount_paid'    => $request->input('amount_paid', $sub->total_amount),
                ]);
            }
            return response()->json(['status' => true, 'data' => $sub], 201);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function updateOverrides(Request $request, MealSubscription $mealSubscription): JsonResponse
    {
        try {
            $updated = $this->service->updateLeadOverrides($mealSubscription, $request->all());
            return response()->json([
                'status'  => true,
                'message' => 'Subscription overrides updated.',
                'data'    => $updated,
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function verifyActivate(Request $request, MealSubscription $mealSubscription): JsonResponse
    {
        try {
            $sub = $this->service->activateSubscription($mealSubscription, $request->user()?->id, [
                'payment_method'    => $request->input('payment_method', $mealSubscription->payment_method),
                'payment_reference' => $request->input('payment_reference'),
                'utr_reference'     => $request->input('utr_reference', $mealSubscription->utr_reference),
                'amount_paid'       => $request->input('amount_paid', $mealSubscription->total_amount),
            ]);
            return response()->json([
                'status'  => true,
                'message' => 'Subscription verified and activated.',
                'data'    => $sub,
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function togglePause(Request $request, MealSubscription $mealSubscription): JsonResponse
    {
        $pause = $request->boolean('pause', $mealSubscription->status !== 'paused');
        $sub = $this->service->togglePause($mealSubscription, $pause);
        return response()->json([
            'status'  => true,
            'message' => $pause ? 'Subscription paused.' : 'Subscription resumed.',
            'data'    => $sub,
        ]);
    }

    public function skipMeal(Request $request, MealSubscription $mealSubscription): JsonResponse
    {
        try {
            $result = $this->service->requestSkip(
                $mealSubscription,
                (string) $request->input('skip_date', Carbon::tomorrow(MealSubscriptionService::TZ)->toDateString()),
                (string) $request->input('meal_slot', 'Lunch'),
                $request->input('reason'),
                true
            );
            return response()->json([
                'status'  => true,
                'message' => 'Meal skipped and plan extended.',
                'data'    => $result['subscription'],
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function kitchenSheet(Request $request): JsonResponse
    {
        $date = (string) $request->query('date', Carbon::now(MealSubscriptionService::TZ)->toDateString());
        $slot = $request->query('meal_slot');
        return response()->json([
            'status' => true,
            'data'   => $this->service->kitchenPrepSheet($date, $slot),
        ]);
    }

    public function updateDeliveryStatus(Request $request, SubscriptionDailyDelivery $delivery): JsonResponse
    {
        $request->validate([
            'status'    => 'required|in:scheduled,skipped,paused,kitchen_prep,packed,out_for_delivery,delivered,cancelled',
            'driver_id' => 'nullable|integer|exists:users,id',
        ]);

        $updated = $this->service->updateDeliveryStatus(
            $delivery,
            (string) $request->input('status'),
            $request->filled('driver_id') ? (int) $request->input('driver_id') : null
        );

        return response()->json([
            'status'  => true,
            'message' => 'Delivery status updated.',
            'data'    => $updated,
        ]);
    }

    public function settings(): JsonResponse
    {
        return response()->json([
            'status' => true,
            'data'   => $this->service->getSettings(),
        ]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $qrFile = $request->file('upi_qr_image');
        $updated = $this->service->updateSettings($request->all(), $qrFile, $request->user()?->id);
        return response()->json([
            'status'  => true,
            'message' => 'Subscription settings updated.',
            'data'    => $updated,
        ]);
    }

    public function rotatingMenu(Request $request): JsonResponse
    {
        $goalType = $request->query('goal_type');
        return response()->json([
            'status'         => true,
            'data'           => $this->service->rotatingMenu($goalType),
            'goal_templates' => [
                ['key' => 'high_protein', 'label' => 'High Protein (Default)'],
                ['key' => 'weight_loss', 'label' => 'Weight Loss (Fat Burn)'],
                ['key' => 'weight_gain', 'label' => 'Weight Gain / Bulking'],
                ['key' => 'eating_healthy', 'label' => 'Eating Healthy (Balanced)'],
            ],
        ]);
    }

    public function storeRotatingMenu(Request $request): JsonResponse
    {
        $data = $this->validateRecipePayload($request);
        $goalType = $data['goal_type'] ?? 'high_protein';
        $created = RotatingMenuSchedule::updateOrCreate(
            [
                'week_number'     => (int) $data['week_number'],
                'day_of_week'     => (int) $data['day_of_week'],
                'meal_slot'       => $data['meal_slot'],
                'meal_preference' => $data['meal_preference'],
                'goal_type'       => $goalType,
            ],
            array_merge($data, ['goal_type' => $goalType, 'status' => \App\Enums\Status::ACTIVE])
        );

        return response()->json([
            'status'  => true,
            'message' => 'Recipe saved with macro & micro nutrients.',
            'data'    => $created->fresh(),
        ], 201);
    }

    public function recipes(): JsonResponse
    {
        return response()->json([
            'status' => true,
            'data'   => $this->service->listIndividualRecipes(),
        ]);
    }

    public function storeRecipe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'            => 'required|string|max:190',
            'price'           => 'required|numeric|min:1|max:10000',
            'meal_preference' => 'required|in:Veg,Non-Veg',
            'recipe_role'     => 'nullable|string|max:40',
            'serving_size'    => 'nullable|string|max:60',
            'calories_kcal'   => 'required|integer|min:0|max:3000',
            'protein_g'       => 'required|integer|min:0|max:300',
            'carbs_g'         => 'required|integer|min:0|max:400',
            'fat_g'           => 'required|integer|min:0|max:300',
            'fiber_g'         => 'nullable|integer|min:0|max:150',
            'micronutrients'  => 'nullable|array',
            'micronutrients.*'=> 'nullable|numeric|min:0|max:10000',
            'description'     => 'nullable|string|max:1000',
            'allergen_info'   => 'nullable|string|max:500',
        ]);

        $item = $this->service->upsertIndividualRecipe($data);

        return response()->json([
            'status'  => true,
            'message' => 'Individual walk-in recipe saved.',
            'data'    => $item,
        ], 201);
    }

    public function updateRecipe(Request $request, Item $item): JsonResponse
    {
        $data = $request->validate([
            'name'            => 'required|string|max:190',
            'price'           => 'required|numeric|min:1|max:10000',
            'meal_preference' => 'required|in:Veg,Non-Veg',
            'recipe_role'     => 'nullable|string|max:40',
            'serving_size'    => 'nullable|string|max:60',
            'calories_kcal'   => 'required|integer|min:0|max:3000',
            'protein_g'       => 'required|integer|min:0|max:300',
            'carbs_g'         => 'required|integer|min:0|max:400',
            'fat_g'           => 'required|integer|min:0|max:300',
            'fiber_g'         => 'nullable|integer|min:0|max:150',
            'micronutrients'  => 'nullable|array',
            'micronutrients.*'=> 'nullable|numeric|min:0|max:10000',
            'description'     => 'nullable|string|max:1000',
            'allergen_info'   => 'nullable|string|max:500',
        ]);

        $updated = $this->service->upsertIndividualRecipe($data, $item);

        return response()->json([
            'status'  => true,
            'message' => 'Individual recipe updated.',
            'data'    => $updated,
        ]);
    }

    public function planWeekSlot(Request $request): JsonResponse
    {
        $data = $request->validate([
            'week_number'            => 'required|integer|min:1|max:4',
            'day_of_week'            => 'required|integer|min:1|max:7',
            'meal_slot'              => 'required|in:Lunch,Dinner',
            'meal_preference'        => 'required|in:Veg,Non-Veg',
            'goal_type'              => 'nullable|in:high_protein,weight_loss,weight_gain,eating_healthy',
            'action'                 => 'nullable|in:add_recipe,remove_recipe,set_qty,replace,set_targets',
            'qty'                    => 'nullable|numeric|min:0|max:20',
            'recipe_items'           => 'nullable|array',
            'recipe_items.*.item_id' => 'required_with:recipe_items|integer|exists:items,id',
            'recipe_items.*.qty'     => 'nullable|numeric|min:0.1|max:20',
            'target_nutrition'       => 'nullable|array',
            'target_nutrition.*'     => 'nullable|numeric|min:0|max:20000',
            'apply_to_week'          => 'nullable|boolean',
            'source_menu_id'         => 'nullable|integer|exists:rotating_menu_schedules,id',
            'item_id'                => 'nullable|integer|exists:items,id',
        ]);

        $row = $this->service->assignWeekMenuSlot($data);

        return response()->json([
            'status'  => true,
            'message' => 'Weekly meal slot updated.',
            'data'    => $row,
        ]);
    }

    public function updateRotatingMenu(Request $request, RotatingMenuSchedule $menuItem): JsonResponse
    {
        $data = $this->validateRecipePayload($request, false);
        $menuItem->update($data);

        return response()->json([
            'status'  => true,
            'message' => 'Rotating menu dish & nutrients updated.',
            'data'    => $menuItem->fresh(),
        ]);
    }

    private function validateRecipePayload(Request $request, bool $requireSlot = true): array
    {
        $slotRule = $requireSlot ? 'required|' : 'sometimes|';
        return $request->validate([
            'week_number'      => $slotRule . 'integer|min:1|max:4',
            'day_of_week'      => $slotRule . 'integer|min:1|max:7',
            'meal_slot'        => $slotRule . 'in:Lunch,Dinner',
            'meal_preference'  => $slotRule . 'in:Veg,Non-Veg',
            'goal_type'        => 'nullable|in:high_protein,weight_loss,weight_gain,eating_healthy',
            'item_id'          => 'nullable|integer|exists:items,id',
            'meal_name'        => 'required|string|max:500',
            'calories_kcal'    => 'required|integer|min:50|max:3000',
            'protein_g'        => 'required|integer|min:0|max:200',
            'carbs_g'          => 'required|integer|min:0|max:300',
            'fat_g'            => 'required|integer|min:0|max:200',
            'fiber_g'          => 'nullable|integer|min:0|max:100',
            'micronutrients'   => 'nullable|array',
            'micronutrients.*' => 'nullable|numeric|min:0|max:10000',
            'ingredients_list' => 'nullable|string|max:1000',
            'dietary_tags'     => 'nullable|string|max:255',
            'prep_notes'       => 'nullable|string|max:255',
            'allergen_info'    => 'nullable|string|max:255',
        ]);
    }
}
