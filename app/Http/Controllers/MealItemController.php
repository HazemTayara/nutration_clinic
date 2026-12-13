<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RendersDietDay;
use App\Models\FoodItem;
use App\Models\Meal;
use App\Models\MealItem;
use Illuminate\Http\Request;

class MealItemController extends Controller
{
    use RendersDietDay;

    public function store(Request $request, Meal $meal)
    {
        $validated = $request->validate([
            'food_item_id' => 'required|exists:food_items,id',
            'quantity' => 'required|numeric|min:0.1',
        ]);

        $foodItem = FoodItem::findOrFail($validated['food_item_id']);

        MealItem::create([
            'meal_id' => $meal->id,
            'food_item_id' => $foodItem->id,
            'quantity' => $validated['quantity'],
        ]);

        return $this->dayResponse($request, $meal->dietDay, true, 'Food item added to meal.');
    }

    public function updateQuantity(Request $request, MealItem $mealItem)
    {
        $request->validate([
            'quantity' => 'required|numeric|min:0.01|max:9999',
        ]);

        $mealItem->update(['quantity' => $request->quantity]);

        // Reload the meal's day with all relationships
        $day = $mealItem->meal->dietDay->load(['meals.mealItems.foodItem.unit']);
        $diet = $day->diet;

        $targets = [
            'calories' => $diet->measurement->aee(),
            'carbs' => $diet->measurement->carb(),
            'protein' => $diet->measurement->protein(),
            'fat' => $diet->measurement->fat(),
        ];
        $foodItems = FoodItem::with('unit')->orderBy('name')->get();

        $html = view('diets._day', compact('day', 'diet', 'targets', 'foodItems'))->render();

        return response()->json([
            'success' => true,
            'day_id' => $day->id,
            'html' => $html,
            'message' => 'تم تحديث الكمية بنجاح.',
        ]);
    }

    public function destroy(Request $request, Meal $meal, MealItem $mealItem)
    {
        $day = $meal->dietDay;
        $mealItem->delete();

        return $this->dayResponse($request, $day, true, 'Item removed.');
    }
}
