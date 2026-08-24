<?php

namespace App\Http\Controllers;

use App\Events\PurchaseMade;
use App\Http\Requests\StorePurchaseRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    public function store(StorePurchaseRequest $request, User $user): JsonResponse
    {
        $purchase = DB::transaction(function () use ($request, $user) {
            $purchase = $user->purchases()->create($request->validated());

            // Firing this inside the transaction means EvaluateAchievementsOnPurchase
            // (a synchronous listener) runs as part of the same unit of work --
            // achievement/badge state can never be persisted out of sync with the
            // purchase that earned it. See that listener's docblock for details.
            event(new PurchaseMade($purchase, $user));

            return $purchase;
        });

        return response()->json($purchase->fresh(), 201);
    }
}
