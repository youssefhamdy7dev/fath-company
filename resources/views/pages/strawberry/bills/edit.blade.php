@extends('layouts.app')

@section('content')
    <div class="card shadow-sm p-4 mt-3">

        <div class="d-flex justify-content-end w-100 mb-3">
            <a href="{{ route('strawberry-bills.index') }}" class="btn btn-info">
                العودة إلى قائمة فواتير الفراولة
                <i class="bi bi-receipt ps-1"></i>
            </a>
        </div>

        <form id="editStrawberryBillForm" method="POST" dir="rtl"
            action="{{ route('strawberry-bills.update', $bill->id) }}" class="mx-auto w-75" autocomplete="off">
            @csrf
            @method('PUT')

            <div class="d-flex justify-content-center">
                <div class="w-50">

                    <div class="mb-3">
                        <label class="form-label">تاريخ الصرف</label>

                        <input type="text" name="billing_date" class="form-control globdatepicker"
                            value="{{ $bill->billing_date->format('Y-m-d') }}">

                        <div class="invalid-feedback"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">العمولة (%)</label>

                        <input type="number" name="percentage" class="form-control" min="0" max="100"
                            step="any" value="{{ $bill->percentage }}">

                        <div class="invalid-feedback"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">مصاريف / خوارج</label>

                        <input type="number" name="expenses" class="form-control" value="{{ $bill->expenses }}"
                            placeholder="كتابة إجمالى خوارج فقط ، التفاصيل فالملاحظات...">

                        <div class="invalid-feedback"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">ملاحظات</label>

                        <input type="text" name="notes" class="form-control" value="{{ $bill->notes }}">

                        <div class="invalid-feedback"></div>
                    </div>

                    <input type="hidden" name="grand_total" value="{{ $bill->grand_total }}">
                </div>
            </div>

            <h5 class="mt-4 mb-2 text-center">الفاتورة</h5>

            <div class="card shadow-sm p-4">
                <div class="table-responsive">
                    <table class="table table-secondary table-bordered text-center align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>عدد</th>
                                <th>وزن</th>
                                <th>فئة</th>
                                <th>مبلغ</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($bill->items as $item)
                                <tr class="fw-bold">
                                    <td>
                                        {{ transform_numeric_value($item->total_boxes) }}
                                    </td>

                                    <td>
                                        {{ transform_numeric_value($item->total_weight) }}
                                    </td>

                                    <td>
                                        {{ transform_numbers($item->price) }}
                                    </td>

                                    <td>
                                        {{ transform_numeric_value($item->total_amount) }}
                                    </td>

                                    <input type="hidden" name="items[{{ $loop->index }}][id]"
                                        value="{{ $item->id }}">

                                    <input type="hidden" name="items[{{ $loop->index }}][box_class]"
                                        value="{{ $item->box_class }}">

                                    <input type="hidden" name="items[{{ $loop->index }}][price]"
                                        value="{{ $item->price }}">

                                    <input type="hidden" name="items[{{ $loop->index }}][total_boxes]"
                                        value="{{ $item->total_boxes }}">

                                    <input type="hidden" name="items[{{ $loop->index }}][total_weight]"
                                        value="{{ $item->total_weight }}">

                                    <input type="hidden" name="items[{{ $loop->index }}][total_amount]"
                                        value="{{ $item->total_amount }}">
                                </tr>
                            @endforeach

                            <tr class="table-light fw-bold fs-5">
                                <td colspan="3" class="text-danger">الإجمالي</td>
                                <td class="text-danger">
                                    {{ transform_numeric_value($bill->grand_total) }}
                                </td>
                            </tr>

                            <tr class="table-light fw-bold fs-5">
                                <td colspan="3">العمولة</td>
                                <td id="strawberry_percentage_value"></td>
                            </tr>

                            <tr class="table-light fw-bold fs-5">
                                <td colspan="3">النولون</td>
                                <td>
                                    {{ transform_numeric_value($bill->strawberryTruck->freight) }}
                                </td>
                            </tr>

                            <tr class="table-light fw-bold fs-5">
                                <td colspan="3">الخوارج / المصاريف</td>
                                <td id="strawberry_expenses_value"></td>
                            </tr>

                            <tr class="table-light fw-bold fs-4">
                                <td colspan="3" class="text-success">صافى الفاتورة</td>
                                <td class="text-success" id="strawberry_final_total"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="text-center mt-4">
                <button type="submit" class="btn btn-primary px-4">
                    حفظ التعديلات
                    <i class="bi bi-save ps-1"></i>
                </button>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('editStrawberryBillForm');

            const grandTotal = {{ (int) $bill->grand_total }};
            const freight = {{ (int) $bill->strawberryTruck->freight }};

            const percentageInput = form.querySelector('[name="percentage"]');
            const expensesInput = form.querySelector('[name="expenses"]');

            const percentageValue = document.getElementById(
                'strawberry_percentage_value'
            );

            const expensesValue = document.getElementById(
                'strawberry_expenses_value'
            );

            const finalTotal = document.getElementById(
                'strawberry_final_total'
            );

            const transformNumbers = (number) => {
                const western = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
                const eastern = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];

                return String(number)
                    .split('')
                    .map(char => western.includes(char) ?
                        eastern[western.indexOf(char)] :
                        char
                    )
                    .join('');
            };

            const calculate = () => {
                const percentage = parseFloat(percentageInput.value) || 0;
                const expenses = parseFloat(expensesInput.value) || 0;

                const percentageAmount = Math.floor(
                    (percentage / 100) * grandTotal
                );

                const expensesAmount = Math.floor(expenses);

                const netAmount = grandTotal - (
                    freight + percentageAmount + expensesAmount
                );

                percentageValue.textContent = transformNumbers(percentageAmount);
                expensesValue.textContent = transformNumbers(expensesAmount);
                finalTotal.textContent = transformNumbers(netAmount);
            };

            percentageInput.addEventListener('input', calculate);
            expensesInput.addEventListener('input', calculate);

            calculate();

            form.addEventListener('submit', function(event) {
                event.preventDefault();

                const submitButton = form.querySelector(
                    'button[type="submit"]'
                );

                const originalButtonText = submitButton.innerHTML;

                submitButton.disabled = true;
                submitButton.innerHTML = 'جارٍ الحفظ...';

                form.querySelectorAll('.is-invalid').forEach(element => {
                    element.classList.remove('is-invalid');
                });

                form.querySelectorAll('.invalid-feedback').forEach(element => {
                    element.textContent = '';
                });

                fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        body: new FormData(form),
                    })
                    .then(async response => {
                        const result = await response.json();

                        if (!response.ok) {
                            throw result;
                        }

                        return result;
                    })
                    .then(result => {
                        window.location.href = result.redirect_url;
                    })
                    .catch(error => {
                        if (error.errors) {
                            Object.entries(error.errors).forEach(([field, messages]) => {
                                const inputName = field
                                    .replace(/\.(\d+)/g, '[$1]')
                                    .replace(/\.(\w+)/g, '[$1]');

                                const input = form.querySelector(
                                    `[name="${inputName}"]`
                                );

                                if (!input) return;

                                input.classList.add('is-invalid');

                                const feedback = input.parentElement
                                    ?.querySelector('.invalid-feedback');

                                if (feedback) {
                                    feedback.textContent = messages[0];
                                }
                            });
                        } else {
                            alert('خطأ أثناء تحديث الفاتورة');
                        }

                        submitButton.disabled = false;
                        submitButton.innerHTML = originalButtonText;
                    });
            });
        });
    </script>
@endsection
