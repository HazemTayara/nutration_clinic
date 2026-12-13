@php
    $dayTotals       = $day->total_nutrition;
    $caloriesPercent = $targets['calories'] > 0 ? min(100, ($dayTotals['calories'] / $targets['calories']) * 100) : 0;
    $carbsPercent    = $targets['carbs']    > 0 ? min(100, ($dayTotals['carbs']    / $targets['carbs'])    * 100) : 0;
    $proteinPercent  = $targets['protein']  > 0 ? min(100, ($dayTotals['protein']  / $targets['protein'])  * 100) : 0;
    $fatPercent      = $targets['fat']      > 0 ? min(100, ($dayTotals['fat']      / $targets['fat'])      * 100) : 0;
@endphp

{{-- Daily Nutrition Target Progress --}}
<div class="target-progress">
    <h5 class="mb-3">التقدم اليومي</h5>
    <div class="row">
        <div class="col-md-3">
            <small>السعرات: {{ round($dayTotals['calories'], 1) }} / {{ round($targets['calories']) }} سعرة</small>
            <div class="progress mb-2" style="height:8px;">
                <div class="progress-bar bg-success" style="width:{{ $caloriesPercent }}%"></div>
            </div>
        </div>
        <div class="col-md-3">
            <small>الكربوهيدرات: {{ round($dayTotals['carbs'], 1) }} / {{ round($targets['carbs']) }} جم</small>
            <div class="progress mb-2" style="height:8px;">
                <div class="progress-bar bg-info" style="width:{{ $carbsPercent }}%"></div>
            </div>
        </div>
        <div class="col-md-3">
            <small>البروتين: {{ round($dayTotals['protein'], 1) }} / {{ round($targets['protein']) }} جم</small>
            <div class="progress mb-2" style="height:8px;">
                <div class="progress-bar bg-primary" style="width:{{ $proteinPercent }}%"></div>
            </div>
        </div>
        <div class="col-md-3">
            <small>الدهون: {{ round($dayTotals['fat'], 1) }} / {{ round($targets['fat']) }} جم</small>
            <div class="progress mb-2" style="height:8px;">
                <div class="progress-bar bg-warning" style="width:{{ $fatPercent }}%"></div>
            </div>
        </div>
    </div>
</div>

{{-- Add Meal Button --}}
<div class="mb-3">
    <button type="button"
            class="btn btn-primary"
            data-bs-toggle="modal"
            data-bs-target="#addMealModal"
            data-action="open-add-meal">
        <i class="fas fa-plus-circle ms-2"></i>إضافة وجبة
    </button>
</div>

{{-- Meals List --}}
@php
    $orderedMeals = $day->meals->sortBy('created_at');
    $snackCount = $orderedMeals->where('type', 'snack')->count();
    $snackIndex = 0;
@endphp

@forelse($orderedMeals as $meal)
    <div class="meal-card">
        <div class="meal-header">
            <div>
                <span class="meal-type-badge meal-type-{{ $meal->type }}">
                    @if($meal->type === 'snack')
                        @php $snackIndex++; @endphp
                        وجبة خفيفة{{ $snackCount > 1 ? ' ' . $snackIndex : '' }}
                    @else
                        @switch($meal->type)
                            @case('breakfast') إفطار @break
                            @case('lunch') غداء @break
                            @case('dinner') عشاء @break
                            @default {{ ucfirst($meal->type) }}
                        @endswitch
                    @endif
                </span>
                {{-- Editable Meal Name --}}
                <span class="meal-name-display"
                      data-meal-id="{{ $meal->id }}"
                      data-meal-name="{{ $meal->name }}">
                    @if($meal->name)
                        {{ $meal->name }}
                    @else
                        <span class="text-muted" style="font-size:13px;">اضغط لإضافة اسم</span>
                    @endif
                </span>
                <input type="text"
                       class="meal-name-input"
                       data-meal-id="{{ $meal->id }}"
                       value="{{ $meal->name }}"
                       placeholder="اسم الوجبة..."
                       style="display:none; width: 160px; padding: 4px 8px; border: 2px solid var(--primary); border-radius: 8px; font-size: 14px; margin-right: 10px;">
            </div>
            <div>
                <form action="{{ route('meals.destroy', $meal) }}" method="POST" class="d-inline"
                      data-ajax-form data-confirm="حذف هذه الوجبة؟">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </form>
            </div>
        </div>

        {{-- Food Items --}}
        @if($meal->mealItems->count() > 0)
            <table class="table table-borderless meal-items-table">
                <thead>
                    <tr>
                        <th>الصنف</th>
                        <th>كالوريز</th>
                        <th>كارب</th>
                        <th>بروتين</th>
                        <th>دهون</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($meal->mealItems as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->foodItem->name }}</strong>
                                <div class="small text-muted">
                                    <span class="quantity-display"
                                          data-item-id="{{ $item->id }}"
                                          data-quantity="{{ $item->quantity }}">
                                        {{ round($item->quantity * $item->foodItem->portion_quantity, 1) . ' ' . $item->foodItem->unit->name }}
                                        &nbsp;|&nbsp;
                                        {{ round($item->quantity, 2) }} حصة
                                    </span>
                                    <input type="number"
                                           class="quantity-input"
                                           data-item-id="{{ $item->id }}"
                                           value="{{ $item->quantity }}"
                                           step="0.01"
                                           min="0.01"
                                           max="9999"
                                           style="display:none; width: 80px; padding: 2px 6px; border: 2px solid var(--primary); border-radius: 6px; font-size: 13px;">
                                </div>
                            </td>
                            <td>{{ round($item->foodItem->calories * $item->quantity, 1) }} سعرة</td>
                            <td>{{ round($item->foodItem->carbs * $item->quantity, 1) }} جم</td>
                            <td>{{ round($item->foodItem->protein * $item->quantity, 1) }} جم</td>
                            <td>{{ round($item->foodItem->fat * $item->quantity, 1) }} جم</td>
                            <td>
                                <form action="{{ route('meals.items.destroy', [$meal, $item]) }}" method="POST" class="d-inline"
                                      data-ajax-form data-confirm="إزالة هذا العنصر؟">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm text-danger" title="إزالة">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td><strong>المجموع</strong></td>
                        <td><strong>{{ round($meal->mealItems->sum(fn($item) => $item->foodItem->calories * $item->quantity), 1) }} سعرة</strong></td>
                        <td><strong>{{ round($meal->mealItems->sum(fn($item) => $item->foodItem->carbs * $item->quantity), 1) }} جم</strong></td>
                        <td><strong>{{ round($meal->mealItems->sum(fn($item) => $item->foodItem->protein * $item->quantity), 1) }} جم</strong></td>
                        <td><strong>{{ round($meal->mealItems->sum(fn($item) => $item->foodItem->fat * $item->quantity), 1) }} جم</strong></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        @else
            <p class="text-muted text-center py-3">لم تتم إضافة أي عناصر غذائية بعد.</p>
        @endif

        {{-- Add Food Item Form --}}
        <div class="add-item-form">
            <form action="{{ route('meals.items.store', $meal) }}" method="POST" data-ajax-form>
                @csrf
                <div class="row g-2 align-items-end">
                    <div class="col-md-6">
                        <label class="form-label small">العنصر الغذائي</label>
                        <select name="food_item_id" class="form-select food-item-select" required>
                            <option value="">اختر الطعام</option>
                            @foreach($foodItems as $food)
                                <option value="{{ $food->id }}">{{ $food->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">الكمية</label>
                        <input type="number" step="0.01" min="0.01" name="quantity" class="form-control"
                               placeholder="عدد الحصص" required>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-success w-100">
                            <i class="fas fa-plus"></i> إضافة
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@empty
    <div class="text-center py-5">
        <i class="fas fa-utensils fa-3x mb-3 opacity-50"></i>
        <p class="text-muted">لم تتم إضافة وجبات لهذا اليوم بعد.</p>
    </div>
@endforelse