<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\DriverLiveLocation;
use App\Models\MealSubscription;
use App\Models\Order;
use App\Models\SubscriptionDailyDelivery;
use App\Models\User;
use App\Services\MealSubscriptionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LiveTrackingController extends Controller
{
    private const DEFAULT_LAT = 11.3410;
    private const DEFAULT_LNG = 77.7172;

    public function updateLocation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude'           => 'required|numeric|between:-90,90',
            'longitude'          => 'required|numeric|between:-180,180',
            'heading'            => 'nullable|numeric',
            'speed_kmh'          => 'nullable|numeric|min:0',
            'active_order_id'    => 'nullable|integer',
            'active_delivery_id' => 'nullable|integer',
        ]);

        $record = DriverLiveLocation::updateOrCreate(
            ['driver_id' => $request->user()->id],
            [
                'latitude'           => (float) $validated['latitude'],
                'longitude'          => (float) $validated['longitude'],
                'heading'            => (float) ($validated['heading'] ?? 0),
                'speed_kmh'          => (float) ($validated['speed_kmh'] ?? 0),
                'active_order_id'    => $validated['active_order_id'] ?? null,
                'active_delivery_id' => $validated['active_delivery_id'] ?? null,
            ]
        );

        return response()->json([
            'status'  => true,
            'message' => 'Location updated.',
            'data'    => $record,
        ]);
    }

    public function live(Request $request): JsonResponse
    {
        $orderId = $request->query('order_id');
        $deliveryId = $request->query('delivery_id');
        $subscriptionId = $request->query('subscription_id');

        if ($orderId) {
            return $this->trackOrder($request, (int) $orderId);
        }

        if ($deliveryId || $subscriptionId) {
            return $this->trackMealDelivery(
                $request,
                $deliveryId ? (int) $deliveryId : null,
                $subscriptionId ? (int) $subscriptionId : null
            );
        }

        return response()->json([
            'status'  => false,
            'message' => 'Provide order_id, delivery_id, or subscription_id.',
        ], 422);
    }

    private function trackOrder(Request $request, int $orderId): JsonResponse
    {
        $order = Order::with(['branch', 'address', 'deliveryBoy'])->find($orderId);
        if (!$order) {
            return response()->json(['status' => false, 'message' => 'Order not found.'], 404);
        }
        if ((int) $order->user_id !== (int) $request->user()->id && (int) $order->delivery_boy_id !== (int) $request->user()->id) {
            return response()->json(['status' => false, 'message' => 'Forbidden.'], 403);
        }

        $branch = $order->branch ?? Branch::orderBy('id')->first();
        $origin = $this->branchCoords($branch);

        $addr = $order->address;
        $destLat = $this->toCoord($addr?->latitude, self::DEFAULT_LAT + 0.012);
        $destLng = $this->toCoord($addr?->longitude, self::DEFAULT_LNG + 0.014);
        $destAddress = trim(($addr?->apartment ? $addr->apartment . ', ' : '') . ($addr?->address ?? $order->address ?? 'Erode'));

        $driverPayload = $this->driverPayload($order->delivery_boy_id, $order->deliveryBoy);
        $fromLat = $driverPayload ? $driverPayload['latitude'] : $origin['latitude'];
        $fromLng = $driverPayload ? $driverPayload['longitude'] : $origin['longitude'];
        $distKm = $this->haversineKm($fromLat, $fromLng, $destLat, $destLng);

        return response()->json([
            'status' => true,
            'data'   => [
                'type'        => 'order',
                'entity_id'   => $order->id,
                'label'       => 'Order #' . ($order->order_serial_no ?? $order->id),
                'status_code' => $order->status,
                'status_text' => $this->orderStatusLabel((int) $order->status),
                'origin'      => $origin,
                'destination' => [
                    'label'     => 'Delivery Address',
                    'address'   => $destAddress,
                    'latitude'  => $destLat,
                    'longitude' => $destLng,
                ],
                'driver'      => $driverPayload,
                'distance_km' => round($distKm, 2),
                'eta_minutes' => $this->etaMinutes($distKm),
            ],
        ]);
    }

    private function trackMealDelivery(Request $request, ?int $deliveryId, ?int $subscriptionId): JsonResponse
    {
        $delivery = null;
        if ($deliveryId) {
            $delivery = SubscriptionDailyDelivery::with(['subscription.branch', 'driver'])->find($deliveryId);
        } elseif ($subscriptionId) {
            $today = Carbon::now(MealSubscriptionService::TZ)->toDateString();
            $delivery = SubscriptionDailyDelivery::with(['subscription.branch', 'driver'])
                ->where('subscription_id', $subscriptionId)
                ->whereNotIn('status', ['skipped', 'paused', 'cancelled'])
                ->orderByRaw("CASE WHEN delivery_date >= ? THEN 0 ELSE 1 END, delivery_date ASC", [$today])
                ->first();
        }

        if (!$delivery) {
            $sub = $subscriptionId ? MealSubscription::with('branch')->find($subscriptionId) : null;
            if (!$sub || (int) $sub->user_id !== (int) $request->user()->id) {
                return response()->json(['status' => false, 'message' => 'Delivery not found.'], 404);
            }
            $origin = $this->branchCoords($sub->branch ?? Branch::orderBy('id')->first());
            $destLat = $this->toCoord($sub->latitude, self::DEFAULT_LAT + 0.011);
            $destLng = $this->toCoord($sub->longitude, self::DEFAULT_LNG + 0.011);
            $distKm = $this->haversineKm($origin['latitude'], $origin['longitude'], $destLat, $destLng);
            return response()->json([
                'status' => true,
                'data'   => [
                    'type'        => 'meal_subscription',
                    'entity_id'   => $sub->id,
                    'label'       => 'FitPanther #' . $sub->id . ' (' . $sub->meal_slot . ')',
                    'status_text' => $sub->status,
                    'origin'      => $origin,
                    'destination' => [
                        'label'     => 'Subscriber Drop',
                        'address'   => $sub->delivery_address ?: 'Erode',
                        'latitude'  => $destLat,
                        'longitude' => $destLng,
                    ],
                    'driver'      => null,
                    'distance_km' => round($distKm, 2),
                    'eta_minutes' => $this->etaMinutes($distKm),
                ],
            ]);
        }

        $sub = $delivery->subscription;
        if (
            (int) $delivery->user_id !== (int) $request->user()->id &&
            (int) $delivery->driver_id !== (int) $request->user()->id
        ) {
            return response()->json(['status' => false, 'message' => 'Forbidden.'], 403);
        }

        $branch = $sub?->branch ?? Branch::orderBy('id')->first();
        $origin = $this->branchCoords($branch);

        $destLat = $this->toCoord($delivery->latitude ?? $sub?->latitude, self::DEFAULT_LAT + 0.012);
        $destLng = $this->toCoord($delivery->longitude ?? $sub?->longitude, self::DEFAULT_LNG + 0.012);

        $driverPayload = $this->driverPayload($delivery->driver_id, $delivery->driver);
        $fromLat = $driverPayload ? $driverPayload['latitude'] : $origin['latitude'];
        $fromLng = $driverPayload ? $driverPayload['longitude'] : $origin['longitude'];
        $distKm = $this->haversineKm($fromLat, $fromLng, $destLat, $destLng);

        return response()->json([
            'status' => true,
            'data'   => [
                'type'          => 'meal_subscription',
                'entity_id'     => $delivery->id,
                'label'         => ($delivery->meal_slot ?? 'Meal') . ' • ' . ($delivery->delivery_date?->toDateString() ?? ''),
                'status_text'   => $delivery->status,
                'meal_slot'     => $delivery->meal_slot,
                'allergy_flag'  => (bool) $delivery->allergy_flag,
                'origin'        => $origin,
                'destination'   => [
                    'label'     => 'Subscriber Drop',
                    'address'   => $delivery->delivery_address ?: ($sub?->delivery_address ?? 'Erode'),
                    'latitude'  => $destLat,
                    'longitude' => $destLng,
                ],
                'driver'        => $driverPayload,
                'distance_km'   => round($distKm, 2),
                'eta_minutes'   => $this->etaMinutes($distKm),
            ],
        ]);
    }

    private function branchCoords(?Branch $branch): array
    {
        return [
            'name'      => $branch?->name ?? 'FitPanther VOC Park Kitchen',
            'address'   => $branch?->address ?? 'VOC Park Road, Erode',
            'phone'     => $branch?->phone ?? '+918667410711',
            'latitude'  => $this->toCoord($branch?->latitude, self::DEFAULT_LAT),
            'longitude' => $this->toCoord($branch?->longitude, self::DEFAULT_LNG),
        ];
    }

    private function driverPayload(?int $driverId, ?User $driverUser): ?array
    {
        if (!$driverId) {
            return null;
        }
        $user = $driverUser ?? User::find($driverId);
        $loc = DriverLiveLocation::where('driver_id', $driverId)->first();
        if (!$loc) {
            return $user ? [
                'id'         => $user->id,
                'name'       => $user->name,
                'phone'      => ($user->country_code ?? '+91') . ($user->phone ?? ''),
                'latitude'   => null,
                'longitude'  => null,
                'heading'    => 0.0,
                'speed_kmh'  => 0.0,
                'updated_at' => null,
            ] : null;
        }

        return [
            'id'         => $driverId,
            'name'       => $user?->name ?? 'Delivery Partner',
            'phone'      => $user ? (($user->country_code ?? '+91') . ($user->phone ?? '')) : '',
            'latitude'   => (float) $loc->latitude,
            'longitude'  => (float) $loc->longitude,
            'heading'    => (float) $loc->heading,
            'speed_kmh'  => (float) $loc->speed_kmh,
            'updated_at' => $loc->updated_at?->toIso8601String(),
        ];
    }

    private function toCoord(mixed $val, float $fallback): float
    {
        if ($val === null || $val === '') {
            return $fallback;
        }
        $num = (float) $val;
        return $num !== 0.0 ? $num : $fallback;
    }

    private function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);
        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    private function etaMinutes(float $distKm): int
    {
        if ($distKm <= 0.1) {
            return 2;
        }
        return max(3, (int) ceil(($distKm / 26.0) * 60) + 2);
    }

    private function orderStatusLabel(int $status): string
    {
        return match ($status) {
            1       => 'placed',
            4       => 'accepted',
            7       => 'preparing',
            8       => 'prepared',
            10      => 'out_for_delivery',
            13      => 'delivered',
            16      => 'canceled',
            19      => 'returned',
            22      => 'rejected',
            default => 'processing',
        };
    }
}
