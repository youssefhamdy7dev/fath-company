<x-modal-form id="createStrawberryBillModal" title="صرف فاتورة فراولة">

    @php
        $grouped = $truck->totals_by_box_class['by_box_class'];
        $grandTotal = $truck->totals_by_box_class['total_amount'];
    @endphp

    <form id="createStrawberryBillForm" method="POST" action="{{ route('strawberry-bills.store') }}"
        data-grand-total="{{ $grandTotal }}" data-freight="{{ $truck->freight }}" autocomplete="off">

        @csrf

        <input type="hidden" name="strawberry_truck_id" value="{{ $truck->id }}">
        <input type="hidden" name="grand_total" value="{{ $grandTotal }}">

        <div class="mb-3">
            <label for="strawberry_billing_date" class="form-label">
                تاريخ الصرف
            </label>

            <input id="strawberry_billing_date" type="text" name="billing_date" class="form-control globdatepicker"
                value="{{ old('billing_date') }}">

            <div class="invalid-feedback"></div>
        </div>

        <div class="mb-3">
            <label for="strawberry_percentage" class="form-label">
                العمولة (%)
            </label>

            <input id="strawberry_percentage" type="number" name="percentage" min="0" max="100"
                step="any" class="form-control">

            <div class="invalid-feedback"></div>
        </div>

        <div class="mb-3">
            <label for="strawberry_expenses" class="form-label">
                مصاريف / خوارج
            </label>

            <input id="strawberry_expenses" type="number" name="expenses" min="0" class="form-control"
                placeholder="كتابة إجمالى خوارج فقط ، التفاصيل فالملاحظات...">

            <div class="invalid-feedback"></div>
        </div>

        <div class="mb-3">
            <label for="strawberry_notes" class="form-label">
                ملاحظات
            </label>

            <input id="strawberry_notes" type="text" name="notes" class="form-control">

            <div class="invalid-feedback"></div>
        </div>

        <h5 class="mt-4 mb-2 text-center">الفاتورة</h5>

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
                    @foreach ($grouped as $boxClass => $priceGroups)
                        @foreach ($priceGroups as $price => $totals)
                            @php
                                $effectivePrice = str_starts_with((string) $price, 'box_')
                                    ? $totals['box_price']
                                    : $totals['unit_price'];
                            @endphp

                            <tr class="fw-bold">
                                <td>
                                    {{ transform_numeric_value($totals['total_boxes']) }}
                                </td>

                                <td>
                                    {{ transform_numeric_value($totals['total_weight'] ?? 0) }}
                                </td>

                                <td>
                                    {{ transform_numbers($effectivePrice) }}
                                </td>

                                <td>
                                    {{ transform_numeric_value($totals['total_amount']) }}
                                </td>
                            </tr>
                        @endforeach
                    @endforeach

                    <tr class="table-light fw-bold fs-5">
                        <td colspan="3" class="text-danger">الإجمالي</td>
                        <td class="text-danger">
                            {{ transform_numeric_value($grandTotal) }}
                        </td>
                    </tr>

                    <tr class="table-light fw-bold fs-5">
                        <td colspan="3">العمولة</td>
                        <td id="strawberry_percentage_value"></td>
                    </tr>

                    <tr class="table-light fw-bold fs-5">
                        <td colspan="3">النولون</td>
                        <td>{{ transform_numeric_value($truck->freight) }}</td>
                    </tr>

                    <tr class="table-light fw-bold fs-5">
                        <td colspan="3">مصاريف / خوارج</td>
                        <td id="strawberry_expenses_value"></td>
                    </tr>

                    <tr class="table-light fw-bold fs-5">
                        <td colspan="3" class="text-success">صافى الفاتورة</td>
                        <td class="text-success" id="strawberry_final_total"></td>
                    </tr>
                </tbody>

            </table>
        </div>

        {{-- Hidden inputs for bill items --}}
        <div class="d-none">
            @foreach ($grouped as $boxClass => $priceGroups)
                @foreach ($priceGroups as $price => $totals)
                    @php
                        $effectivePrice = str_starts_with((string) $price, 'box_')
                            ? $totals['box_price']
                            : $totals['unit_price'];

                        $groupIndex = $loop->parent->index;
                        $itemIndex = $loop->index;
                    @endphp

                    <input type="hidden" name="items[{{ $groupIndex }}][{{ $itemIndex }}][box_class]"
                        value="{{ $boxClass }}">

                    <input type="hidden" name="items[{{ $groupIndex }}][{{ $itemIndex }}][price]"
                        value="{{ $effectivePrice }}">

                    <input type="hidden" name="items[{{ $groupIndex }}][{{ $itemIndex }}][total_boxes]"
                        value="{{ $totals['total_boxes'] }}">

                    <input type="hidden" name="items[{{ $groupIndex }}][{{ $itemIndex }}][total_weight]"
                        value="{{ $totals['total_weight'] ?? 0 }}">

                    <input type="hidden" name="items[{{ $groupIndex }}][{{ $itemIndex }}][total_amount]"
                        value="{{ $totals['total_amount'] }}">
                @endforeach
            @endforeach
        </div>

        <div class="text-center mt-4">
            <button type="submit" class="btn btn-primary px-4">
                صرف <i class="bi bi-save ps-1"></i>
            </button>

            <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">
                إلغاء
            </button>
        </div>

    </form>

</x-modal-form>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('createStrawberryBillForm');

        if (!form) return;

        const grandTotal = Number(form.dataset.grandTotal) || 0;
        const freight = Number(form.dataset.freight) || 0;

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

        const submitButton = form.querySelector('[type="submit"]');

        function formatNumbers(number) {
            return new Intl.NumberFormat('ar-EG', {
                maximumFractionDigits: 0
            }).format(number);
        }

        function calculate() {
            const percentage = parseFloat(percentageInput.value) || 0;
            const expenses = parseFloat(expensesInput.value) || 0;

            const percentageAmount = Math.floor(
                (percentage / 100) * grandTotal
            );

            const expensesAmount = Math.floor(expenses);

            const netAmount = grandTotal - (
                freight + percentageAmount + expensesAmount
            );

            percentageValue.textContent = formatNumbers(percentageAmount);
            expensesValue.textContent = formatNumbers(expensesAmount);

            finalTotal.textContent = formatNumbers(
                Math.round(netAmount / 10) * 10
            );
        }

        function clearErrors() {
            form.querySelectorAll('.is-invalid').forEach(element => {
                element.classList.remove('is-invalid');
            });

            form.querySelectorAll('.invalid-feedback').forEach(element => {
                element.textContent = '';
            });
        }

        function displayErrors(errors) {
            Object.entries(errors).forEach(([field, messages]) => {
                const inputName = field
                    .replace(/\.(\d+)/g, '[$1]')
                    .replace(/\.(\w+)/g, '[$1]');

                const input = form.querySelector(
                    `[name="${inputName}"]`
                );

                if (!input) return;

                input.classList.add('is-invalid');

                const feedback = input.parentElement.querySelector(
                    '.invalid-feedback'
                );

                if (feedback) {
                    feedback.textContent = messages[0];
                }
            });
        }

        async function submitForm(event) {
            event.preventDefault();

            clearErrors();

            const originalButtonText = submitButton.innerHTML;

            submitButton.disabled = true;
            submitButton.textContent = 'جارٍ الصرف...';

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: new FormData(form),
                });

                const result = await response.json();

                if (!response.ok) {
                    if (result.errors) {
                        displayErrors(result.errors);
                        return;
                    }

                    throw new Error('Request failed');
                }

                window.location.href =
                    result.redirect_url || window.location.href;

            } catch (error) {
                alert('خطأ أثناء حفظ الفاتورة');

            } finally {
                submitButton.disabled = false;
                submitButton.innerHTML = originalButtonText;
            }
        }

        percentageInput.addEventListener('input', calculate);
        expensesInput.addEventListener('input', calculate);

        form.addEventListener('submit', submitForm);

        calculate();
    });
</script>
