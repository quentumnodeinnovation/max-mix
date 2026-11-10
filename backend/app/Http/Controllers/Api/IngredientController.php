<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use Illuminate\Http\JsonResponse;

class IngredientController extends Controller
{
    public function index(): JsonResponse
    {
        $ingredients = Ingredient::where('is_active', true)->get()->groupBy('type');

        return response()->json([
            'success' => true,
            'data' => [
                'bases' => $ingredients->get('base', []),
                'mixers' => $ingredients->get('mixer', []),
                'boosters' => $ingredients->get('booster', []),
                'toppings' => $ingredients->get('topping', []),
                'sweetness' => $ingredients->get('sweetness', []),
            ]
        ]);
    }
}
