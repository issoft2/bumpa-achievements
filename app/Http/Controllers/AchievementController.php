<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AchievementService;
use Illuminate\Http\JsonResponse;

class AchievementController extends Controller
{
    public function index(User $user, AchievementService $achievements): JsonResponse
    {
        return response()->json($achievements->buildSummary($user));
    }
}
