<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Services\MealSubscriptionService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GoogleFormLeadController extends Controller
{
    public function __construct(private readonly MealSubscriptionService $service)
    {
    }

    public function store(Request $request): JsonResponse
    {
        $settings = $this->service->getSettings();
        if (!empty($settings->webhook_secret)) {
            $provided = (string) $request->header('X-Webhook-Secret', $request->input('webhook_secret', ''));
            if (!hash_equals($settings->webhook_secret, $provided)) {
                return response()->json(['status' => false, 'message' => 'Invalid webhook secret.'], 401);
            }
        }

        try {
            $subscription = $this->service->ingestLead($request->all(), 'google_form');
            return response()->json([
                'status'  => true,
                'message' => 'Google Form lead synced successfully.',
                'data'    => $subscription,
            ], 201);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
