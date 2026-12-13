<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RendersDietDay;
use App\Models\Diet;
use App\Models\DietDay;
use App\Models\Meal;
use Illuminate\Http\Request;

class MealController extends Controller
{
    use RendersDietDay;

public function store(Request $request, Diet $diet, DietDay $day)
{
    $request->validate([
        'type' => 'required|in:' . implode(',', Meal::TYPES),
        'name' => 'nullable|string|max:100',
    ]);

    $type = $request->type;

    // Check if breakfast/lunch/dinner already exists for this day
    if (in_array($type, ['breakfast', 'lunch', 'dinner'])) {
        $exists = $day->meals()->where('type', $type)->exists();
        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'هذه الوجبة موجودة بالفعل في هذا اليوم.',
            ], 422);
        }
    }

    // Limit snacks to 3
    if ($type === 'snack') {
        $snackCount = $day->meals()->where('type', 'snack')->count();
        if ($snackCount >= 3) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن إضافة أكثر من 3 وجبات خفيفة في اليوم.',
            ], 422);
        }
    }

    $meal = $day->meals()->create([
        'type' => $type,
        'name' => $request->name,
    ]);

    // Return updated day HTML
    $day->load(['meals.mealItems.foodItem.unit']);
    $diet = $day->diet;
    $targets = [
        'calories' => $diet->measurement->aee(),
        'carbs'    => $diet->measurement->carb(),
        'protein'  => $diet->measurement->protein(),
        'fat'      => $diet->measurement->fat(),
    ];
    $foodItems = \App\Models\FoodItem::with('unit')->orderBy('name')->get();

    $html = view('diets._day', compact('day', 'diet', 'targets', 'foodItems'))->render();

    return response()->json([
        'success' => true,
        'day_id'  => $day->id,
        'html'    => $html,
        'message' => 'تم إضافة الوجبة بنجاح.',
    ]);
}

    public function updateName(Request $request, Meal $meal)
    {
        $request->validate([
            'name' => 'nullable|string|max:100',
        ]);

        $meal->update(['name' => $request->name]);

        $day = $meal->dietDay->load(['meals.mealItems.foodItem.unit']);

        // Return the updated day HTML
        $diet = $day->diet;
        $targets = [
            'calories' => $diet->measurement->aee(),
            'carbs' => $diet->measurement->carb(),
            'protein' => $diet->measurement->protein(),
            'fat' => $diet->measurement->fat(),
        ];
        $foodItems = \App\Models\FoodItem::with('unit')->orderBy('name')->get();

        $html = view('diets._day', compact('day', 'diet', 'targets', 'foodItems'))->render();

        return response()->json([
            'success' => true,
            'day_id' => $day->id,
            'html' => $html,
            'message' => 'تم تحديث اسم الوجبة بنجاح.',
        ]);
    }

    public function destroy(Request $request, Meal $meal)
    {
        $day = $meal->dietDay;
        $meal->delete();

        return $this->dayResponse($request, $day, true, 'Meal deleted.');
    }
}
