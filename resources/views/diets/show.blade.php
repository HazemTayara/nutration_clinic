@extends('layouts.app')

@section('title', 'تفاصيل الخطة الغذائية')
@section('page-title', 'الخطة الغذائية: ' . $diet->patient->name)

@push('styles')
    {{-- Tom Select (searchable dropdown, no jQuery needed) --}}
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <style>
        .diet-header {
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary) 100%);
            border-radius: 24px;
            padding: 24px 30px;
            color: white;
            margin-bottom: 24px;
        }

        .day-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 24px;
            border-bottom: 2px solid var(--light-gray);
            padding-bottom: 16px;
        }

        .day-tab {
            padding: 10px 20px;
            border-radius: 30px;
            background: white;
            color: var(--gray-text);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
            border: 1px solid var(--light-gray);
            cursor: pointer;
            text-align: center;
        }

        .day-tab:hover,
        .day-tab.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .day-content { display: none; }
        .day-content.active { display: block; }

        .meal-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: var(--shadow-sm);
        }

        .meal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 2px solid #f0f0f0;
        }

        .meal-type-badge {
            padding: 6px 16px;
            border-radius: 30px;
            font-weight: 600;
            font-size: 14px;
        }

        .meal-type-breakfast { background: #FFF3E0; color: #E65100; }
        .meal-type-lunch     { background: #E8F5E9; color: #2E7D32; }
        .meal-type-dinner    { background: #E3F2FD; color: #1565C0; }
        .meal-type-snack     { background: #F3E5F5; color: #6A1B9A; }

        .food-item-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px dashed #e0e0e0;
        }

        .nutrition-summary {
            background: #F8F9FA;
            border-radius: 12px;
            padding: 12px 16px;
            margin-top: 16px;
        }

        .add-item-form {
            background: #F8F9FA;
            border-radius: 16px;
            padding: 16px;
            margin-top: 16px;
        }

        .target-progress {
            background: white;
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 20px;
        }

        /* Make TomSelect look like a Bootstrap form-select */
        .ts-wrapper.form-select { padding: 0; }
    .meal-items-table {
        border-top: 1px solid #dee2e6;
    }
    
    .meal-items-table thead th {
        border-bottom: 2px solid #dee2e6;
        font-weight: 600;
        color: #64748B;
        font-size: 14px;
    }
    
    .meal-items-table td, 
    .meal-items-table th {
        border-bottom: 1px solid #dee2e6;
        vertical-align: middle;
    }
    
    .meal-items-table tfoot td {
        border-bottom: none;
        border-top: 2px solid #dee2e6;
        background-color: #f8f9fa;
    }

    .meal-name-display {
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    margin-right: 10px;
    padding: 2px 8px;
    border-radius: 6px;
    border: 2px solid transparent;
    transition: all 0.2s;
    display: inline-block;
}
.meal-name-display:hover {
    background: #f0f4ff;
    border-color: #c5d0f0;
}

.quantity-display {
    cursor: pointer;
    padding: 2px 6px;
    border-radius: 4px;
    border: 1px solid transparent;
    transition: all 0.2s;
}
.quantity-display:hover {
    background: #f0f4ff;
    border-color: #c5d0f0;
}
.quantity-input {
    font-family: inherit;
}
    </style>
@endpush

@section('content')
    <div class="container-fluid p-0">
        {{-- Header --}}
        <div class="diet-header">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h2 class="mb-2">{{ $diet->patient->name }}</h2>
            <p class="mb-0 opacity-90">
                <i class="fas fa-calendar-alt ms-2"></i>
                {{ $diet->start_date->format('M d, Y') }} - {{ $diet->end_date->format('M d, Y') }}
                <span class="mx-3">•</span>
                <i class="fas fa-chart-line ms-2"></i>
                الهدف: {{ round($targets['calories']) }} سعرة
            </p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <!-- Print / Export Button -->
            <a href="{{ route('diets.export', $diet) }}" class="btn btn-outline-light me-2">
                <i class="fas fa-print ms-2"></i> طباعة
            </a>

            <!-- Delete Button -->
            <form action="{{ route('diets.destroy', $diet) }}" method="POST" class="d-inline"
                  onsubmit="return confirm('هل أنت متأكد من حذف هذه الخطة الغذائية؟')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-light">
                    <i class="fas fa-trash-alt ms-2"></i> حذف الخطة
                </button>
            </form>
        </div>
    </div>
</div>

        @php
            $firstDay = $diet->dietDays->first();
        @endphp

        @if($firstDay)
            {{-- Day Tabs --}}
            <div class="day-tabs" id="dayTabs">
                @foreach($diet->dietDays as $day)
                    <button type="button"
                            class="day-tab"
                            data-day-id="{{ $day->id }}"
                            data-meal-store-url="{{ route('diets.days.meals.store', [$diet, $day]) }}">
                        اليوم {{ $loop->iteration }}<br>
                        <small>{{ $day->date->format('M d') }}</small>
                    </button>
                @endforeach
            </div>

            {{-- All Day Contents (only active is visible) --}}
            <div id="dayContents">
                @foreach($diet->dietDays as $day)
                    <div class="day-content"
                        data-day-id="{{ $day->id }}">
                        @include('diets._day', [
                            'day'       => $day,
                            'diet'      => $diet,
                            'targets'   => $targets,
                            'foodItems' => $foodItems,
                        ])
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-center py-5">لا توجد أيام متاحة.</p>
        @endif
    </div>

    {{-- Add Meal Modal --}}
<div class="modal fade" id="addMealModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="addMealForm" method="POST" data-ajax-form>
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">إضافة وجبة</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">اسم الوجبة (اختياري)</label>
                        <input type="text" name="name" class="form-control" placeholder="مثال: فطور خفيف">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">نوع الوجبة</label>
                        <select name="type" class="form-select" id="mealTypeSelect" required>
                            <option value="">اختر النوع</option>
                        </select>
                        <small class="text-muted" id="snackLimitNote" style="display:none;">الحد الأقصى 3 وجبات خفيفة في اليوم.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                    <button type="submit" class="btn btn-primary">إضافة الوجبة</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script>
        (function () {
            const dayTabsEl     = document.getElementById('dayTabs');
            const dayContentsEl = document.getElementById('dayContents');
            const addMealModal  = document.getElementById('addMealModal');
            const addMealForm   = document.getElementById('addMealForm');
            const csrfToken     = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

            let activeDayId = @json($firstDay?->id);

            /* ---------- Tom Select (searchable food dropdowns) ---------- */
            function initFoodSelects(root) {
                (root || document).querySelectorAll('select.food-item-select').forEach(sel => {
                    if (sel.tomselect) return;
                    new TomSelect(sel, {
                        create: false,
                        allowEmptyOption: true,
                        placeholder: 'ابحث عن الطعام بالاسم...',
                        maxOptions: 1000,
                    });
                });
            }

            /* ---------- Day tab switching (no refresh) ---------- */
            function showDay(dayId, updateHash = true) {
                if (!dayId) return;
                activeDayId = dayId;

                dayTabsEl.querySelectorAll('.day-tab').forEach(t => {
                    t.classList.toggle('active', String(t.dataset.dayId) === String(dayId));
                });
                dayContentsEl.querySelectorAll('.day-content').forEach(c => {
                    c.classList.toggle('active', String(c.dataset.dayId) === String(dayId));
                });

                if (updateHash) {
                    history.replaceState(null, null, '#day-' + dayId);
                }
            }

            if (dayTabsEl) {
                dayTabsEl.addEventListener('click', function (e) {
                    const tab = e.target.closest('.day-tab');
                    if (!tab) return;
                    showDay(tab.dataset.dayId);
                });
            }

            /* ---------- Open Add-Meal modal bound to active day ---------- */
           /* ---------- Open Add-Meal modal bound to active day ---------- */
document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-action="open-add-meal"]');
    if (!btn) return;

    const activeContent = dayContentsEl.querySelector('.day-content.active');
    if (!activeContent) return;

    // Get existing meal types from the active day
    const existingTypes = [];
    activeContent.querySelectorAll('.meal-type-badge').forEach(badge => {
        badge.classList.forEach(cls => {
            if (cls.startsWith('meal-type-')) {
                const type = cls.replace('meal-type-', '');
                if (type && !existingTypes.includes(type)) {
                    existingTypes.push(type);
                }
            }
        });
    });

    // Count snacks
    const snackCount = existingTypes.filter(t => t === 'snack').length;
    const snackLimitNote = document.getElementById('snackLimitNote');
    if (snackLimitNote) {
        snackLimitNote.style.display = snackCount >= 3 ? 'block' : (snackCount > 0 ? 'block' : 'none');
    }

    // Build type options
    const allTypes = @json(\App\Models\Meal::TYPES);
    const typeLabels = {
        breakfast: 'إفطار',
        lunch: 'غداء',
        dinner: 'عشاء',
        snack: 'وجبة خفيفة'
    };

    const typeSelect = document.getElementById('mealTypeSelect');
    if (typeSelect) {
        typeSelect.innerHTML = '<option value="">اختر النوع</option>';
        allTypes.forEach(type => {
            let disabled = false;
            if (['breakfast', 'lunch', 'dinner'].includes(type) && existingTypes.includes(type)) {
                disabled = true;
            }
            if (type === 'snack' && snackCount >= 3) {
                disabled = true;
            }
            typeSelect.innerHTML += `<option value="${type}" ${disabled ? 'disabled' : ''}>${typeLabels[type] || type}${disabled ? ' (موجود)' : ''}</option>`;
        });
    }

    const activeTab = dayTabsEl?.querySelector(`.day-tab[data-day-id="${activeDayId}"]`);
    if (!activeTab || !addMealForm) return;
    addMealForm.setAttribute('action', activeTab.dataset.mealStoreUrl);
    addMealForm.reset();
});

            /* ---------- Generic AJAX form handler ---------- */
            async function handleAjaxForm(form) {
                const fd = new FormData(form);

                try {
                    const resp = await fetch(form.action, {
                        method: 'POST',
                        body: fd,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                    });

                    let data = null;
                    try { data = await resp.json(); } catch (_) { /* ignore */ }

                    if (!resp.ok || !data || data.success === false) {
                        const msg = data?.message || 'حدث خطأ ما. يرجى المحاولة مرة أخرى.';
                        showToast(msg, 'error');
                        return;
                    }

                    if (data.day_id && data.html) {
                        const container = dayContentsEl.querySelector(
                            `.day-content[data-day-id="${data.day_id}"]`
                        );
                        if (container) {
                            container.innerHTML = data.html;
                            initFoodSelects(container);
                            history.replaceState(null, null, '#day-' + data.day_id);
                        }
                    }

                    if (form.id === 'addMealForm' && addMealModal) {
                        bootstrap.Modal.getInstance(addMealModal)?.hide();
                        form.reset();
                    }

                    if (data.message) showToast(data.message, 'success');
                } catch (err) {
                    showToast('خطأ في الشبكة. يرجى المحاولة مرة أخرى.', 'error');
                }
            }

            function showToast(message, type) {
                if (window.Swal) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        timer: 2000,
                        showConfirmButton: false,
                        icon: type === 'error' ? 'error' : 'success',
                        title: message,
                    });
                }
            }

            /* ---------- Intercept all AJAX forms ---------- */
            document.addEventListener('submit', function (e) {
                const form = e.target.closest('form[data-ajax-form]');
                if (!form) return;
                e.preventDefault();

                const confirmMsg = form.dataset.confirm;
                if (confirmMsg && !window.confirm(confirmMsg)) return;

                handleAjaxForm(form);
            });

            /* ---------- Inline Meal Name Editing ---------- */
            document.addEventListener('click', function (e) {
                const display = e.target.closest('.meal-name-display');
                if (!display) return;

                const mealId = display.dataset.mealId;
                const input = document.querySelector(`.meal-name-input[data-meal-id="${mealId}"]`);
                
                display.style.display = 'none';
                input.style.display = 'inline-block';
                input.focus();
                input.select();
            });

            document.addEventListener('keydown', function (e) {
                const input = e.target.closest('.meal-name-input');
                if (!input) return;
                
                const mealId = input.dataset.mealId;
                const display = document.querySelector(`.meal-name-display[data-meal-id="${mealId}"]`);

                if (e.key === 'Enter') {
                    e.preventDefault();
                    saveMealName(mealId, input.value, input, display);
                }

                if (e.key === 'Escape') {
                    e.preventDefault();
                    input.style.display = 'none';
                    display.style.display = 'inline-block';
                    input.value = display.dataset.mealName || '';
                }
            });

            document.addEventListener('blur', function (e) {
                const input = e.target.closest('.meal-name-input');
                if (!input) return;
                
                setTimeout(() => {
                    if (input.style.display !== 'none') {
                        const mealId = input.dataset.mealId;
                        const display = document.querySelector(`.meal-name-display[data-meal-id="${mealId}"]`);
                        saveMealName(mealId, input.value, input, display);
                    }
                }, 150);
            }, true);

            async function saveMealName(mealId, name, input, display) {
                if (name.trim() === (display.dataset.mealName || '')) {
                    input.style.display = 'none';
                    display.style.display = 'inline-block';
                    return;
                }

                try {
                    const resp = await fetch(`/meals/${mealId}/name`, {
                        method: 'PATCH',
                        body: JSON.stringify({ name: name }),
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                    });

                    const data = await resp.json();

                    if (!resp.ok || !data.success) {
                        showToast(data?.message || 'حدث خطأ', 'error');
                        input.style.display = 'none';
                        display.style.display = 'inline-block';
                        input.value = display.dataset.mealName || '';
                        return;
                    }

                    if (data.html && data.day_id) {
                        const container = dayContentsEl.querySelector(
                            `.day-content[data-day-id="${data.day_id}"]`
                        );
                        if (container) {
                            container.innerHTML = data.html;
                            initFoodSelects(container);
                        }
                    }

                    if (data.message) showToast(data.message, 'success');
                } catch (err) {
                    showToast('خطأ في الشبكة', 'error');
                    input.style.display = 'none';
                    display.style.display = 'inline-block';
                    input.value = display.dataset.mealName || '';
                }
            }

            /* ---------- Inline Quantity Editing ---------- */
            document.addEventListener('click', function (e) {
                const display = e.target.closest('.quantity-display');
                if (!display) return;

                const itemId = display.dataset.itemId;
                const input = document.querySelector(`.quantity-input[data-item-id="${itemId}"]`);
                
                display.style.display = 'none';
                input.style.display = 'inline-block';
                input.focus();
                input.select();
            });

            document.addEventListener('keydown', function (e) {
                const input = e.target.closest('.quantity-input');
                if (!input) return;
                
                const itemId = input.dataset.itemId;
                const display = document.querySelector(`.quantity-display[data-item-id="${itemId}"]`);

                if (e.key === 'Enter') {
                    e.preventDefault();
                    saveQuantity(itemId, input.value, input, display);
                }

                if (e.key === 'Escape') {
                    e.preventDefault();
                    cancelQuantityEdit(input, display);
                }
            });

            document.addEventListener('blur', function (e) {
                const input = e.target.closest('.quantity-input');
                if (!input) return;
                
                setTimeout(() => {
                    if (input.style.display !== 'none') {
                        const itemId = input.dataset.itemId;
                        const display = document.querySelector(`.quantity-display[data-item-id="${itemId}"]`);
                        saveQuantity(itemId, input.value, input, display);
                    }
                }, 150);
            }, true);

            function cancelQuantityEdit(input, display) {
                input.style.display = 'none';
                display.style.display = 'inline';
                input.value = display.dataset.quantity || 1;
            }

            async function saveQuantity(itemId, rawValue, input, display) {
                const quantity = parseFloat(rawValue);
                
                if (isNaN(quantity) || quantity <= 0) {
                    showToast('الكمية يجب أن تكون أكبر من صفر.', 'error');
                    cancelQuantityEdit(input, display);
                    return;
                }

                if (quantity > 9999) {
                    showToast('الكمية كبيرة جداً.', 'error');
                    cancelQuantityEdit(input, display);
                    return;
                }

                const oldQuantity = parseFloat(display.dataset.quantity);
                if (Math.abs(quantity - oldQuantity) < 0.001) {
                    cancelQuantityEdit(input, display);
                    return;
                }

                try {
                    const resp = await fetch(`/meal-items/${itemId}/quantity`, {
                        method: 'PATCH',
                        body: JSON.stringify({ quantity: quantity }),
                        headers: {
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                    });

                    const data = await resp.json();

                    if (!resp.ok || !data.success) {
                        showToast(data?.message || 'حدث خطأ', 'error');
                        cancelQuantityEdit(input, display);
                        return;
                    }

                    if (data.html && data.day_id) {
                        const container = dayContentsEl.querySelector(
                            `.day-content[data-day-id="${data.day_id}"]`
                        );
                        if (container) {
                            container.innerHTML = data.html;
                            initFoodSelects(container);
                        }
                    }

                    if (data.message) showToast(data.message, 'success');
                } catch (err) {
                    showToast('خطأ في الشبكة', 'error');
                    cancelQuantityEdit(input, display);
                }
            }

            /* ---------- Initial setup ---------- */
            initFoodSelects();

            let targetDayId = @json($firstDay?->id);

            if (window.location.hash) {
                const hashDayId = window.location.hash.replace('#day-', '');
                if (hashDayId) {
                    targetDayId = hashDayId;
                }
            }

            showDay(targetDayId, false);

        })();
    </script>
@endpush