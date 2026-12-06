@if ($dates->count() < 1)

    <div class="card p-4 shadow-sm mb-4">
        <div class="fs-4 fw-bolder text-muted text-center">
            لا توجد مشتروات أو تحصيلات فراولة.
        </div>
    </div>
@else
    @foreach ($dates as $row)
        @php
            $dateKey = \Carbon\Carbon::parse($row->ledger_date)->format('Y-m-d');

            $rows = $groupedPurchases[$dateKey] ?? collect();
            $balance = $balances[$dateKey];
        @endphp

        {{-- Selected Date --}}
        <h4 class="mt-4 text-danger fw-bold text-center">

            {{ transform_numbers(\Carbon\Carbon::parse($dateKey)->locale('ar')->translatedFormat('l ( d-m-Y )')) }}

            @if (\App\Support\BusinessDate::isToday($dateKey))
                <span class="text-danger">- اليوم</span>
            @endif

        </h4>

        <div class="card p-4 shadow-sm mb-4">

            <div class="table-responsive mb-4">

                <table
                    class="table table-bordered {{ \App\Support\BusinessDate::isToday($dateKey) ? 'table-info' : 'table-secondary' }} table-hover text-center align-middle">

                    @if ($rows->isNotEmpty())
                        <thead class="table-dark">
                            <tr>
                                <th>الصنف</th>
                                <th>العدد</th>
                                <th>الوزن</th>
                                <th>الفئة</th>
                                <th class="text-primary">الإجمالى</th>
                                <th>النوع</th>
                                <th>حجم البرنيكة</th>
                                <th>إجراءات</th>
                            </tr>
                        </thead>

                        <tbody>

                            {{-- Strawberry Purchases --}}
                            @foreach ($rows as $purchase)
                                @php
                                    $style = $purchase->computed_class_name == 'فاخر' ? '' : 'text-danger';
                                @endphp

                                <tr>

                                    {{-- Fruit --}}
                                    <td class="{{ $style }}">
                                        {{ $purchase->fruit_name }}
                                    </td>

                                    {{-- Number of Boxes --}}
                                    <td class="{{ $style }}">
                                        {{ transform_numeric_value($purchase->number_of_boxes) }}
                                    </td>

                                    {{-- Total Weight --}}
                                    <td class="fw-bolder fs-5 {{ $style }}">
                                        {{ $purchase->total_weight ? transform_numeric_value($purchase->total_weight) : '-' }}
                                    </td>

                                    {{-- Unit/Box Price --}}
                                    <td class="fw-bolder fs-5 {{ $style }}">
                                        {{ transform_numbers($purchase->computed_unit_price ?? $purchase->computed_box_price) }}
                                    </td>

                                    {{-- Total --}}
                                    <td class="fw-bolder text-primary fs-5">
                                        {{ transform_numeric_value($purchase->computed_total) }}
                                    </td>

                                    {{-- Box Class --}}
                                    <td class="{{ $style }}">
                                        {{ $purchase->computed_class_name }}
                                    </td>

                                    {{-- Box Type --}}
                                    <td class="{{ $style }}">
                                        {{ $purchase->box_type_name }}
                                    </td>

                                    {{-- Actions --}}
                                    <td class="d-flex justify-content-center gap-2">

                                        {{-- Edit Purchase --}}
                                        <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal"
                                            data-bs-target="#editStrawberryHistoryPurchaseModal{{ $purchase->id }}">

                                            تعديل <i class="bi bi-pencil-square"></i>

                                        </button>

                                        {{-- Go to Strawberry Truck --}}
                                        <a href="{{ route('strawberry-trucks.show', $purchase->truckFruit->truck_id) }}"
                                            class="btn btn-info btn-sm">

                                            الذهاب للعربة
                                            <i class="bi bi-truck-front-fill"></i>

                                        </a>

                                    </td>

                                </tr>

                                {{-- Edit Modal --}}
                                @push('modals')
                                    @include(
                                        'pages.strawberry.customers.partials.edit-customer-purchase-modal',
                                        [
                                            'purchase' => $purchase,
                                        ]
                                    )
                                @endpush
                            @endforeach


                            {{-- Total Purchases --}}
                            <tr class="fw-bolder fs-5 text-center">

                                <td colspan="4" class="text-secondary">
                                    إجمالى المشتروات
                                </td>

                                <td>
                                    {{ transform_numeric_value($balance['totalPurchases']) }}
                                </td>

                                <td colspan="3"></td>

                            </tr>


                            {{-- Balance Before Current Date --}}
                            <tr class="fw-bolder fs-5 text-center">

                                <td colspan="4" class="text-danger">
                                    حساب الفراولة (ما قبله)
                                </td>

                                <td class="text-danger">
                                    {{ transform_numeric_value($balance['remaining']) }}
                                </td>

                                <td colspan="3"></td>

                            </tr>


                            {{-- Daily Payment --}}
                            <tr class="fw-bolder fs-5 text-center">

                                <td colspan="4" class="text-success">
                                    تحصيل
                                    {{ transform_numbers($balance['date']->locale('ar')->translatedFormat('l ( d-m-Y )')) }}
                                </td>

                                <td class="text-success">
                                    {{ transform_numeric_value($balance['payment']) }}
                                </td>

                                <td colspan="3"></td>

                            </tr>


                            {{-- Daily Discount --}}
                            @if ($balance['discount'] > 0)
                                <tr class="fw-bolder fs-5 text-center">

                                    <td colspan="4">
                                        خصم
                                    </td>

                                    <td class="text-success">
                                        {{ transform_numeric_value($balance['discount']) }}
                                    </td>

                                    <td colspan="3"></td>

                                </tr>
                            @endif


                            {{-- Remaining After Collection --}}
                            <tr class="fw-bolder fs-5 text-center">

                                <td colspan="4" class="text-primary-emphasis">
                                    باقى بعد التحصيل
                                </td>

                                <td class="text-primary-emphasis">
                                    {{ transform_numeric_value($balance['final']) }}
                                </td>

                                <td colspan="3"></td>

                            </tr>


                            {{-- Final Balance --}}
                            <tr class="fw-bolder fs-5 text-center">

                                <td colspan="4">
                                    إجمالى الحساب النهائى
                                </td>

                                <td>
                                    {{ transform_numeric_value($balance['final']) }}
                                </td>

                                <td colspan="3"></td>
                            </tr>

                        </tbody>
                    @else
                        {{-- Payment Only --}}
                        <thead class="table-success">
                            <tr>
                                <th colspan="5" class="text-success-emphasis">
                                    تحصيل
                                </th>
                            </tr>
                        </thead>

                        <tbody>

                            <tr>
                                <td colspan="5" class="text-muted fs-5 fw-bolder">
                                    لا توجد مشتروات فراولة في هذا اليوم.
                                </td>
                            </tr>

                            {{-- Previous Balance --}}
                            <tr class="fw-bolder fs-5 text-center">

                                <td colspan="4" class="text-danger">
                                    حساب الفراولة (ما قبله)
                                </td>

                                <td class="text-danger">
                                    {{ transform_numeric_value($balance['remaining']) }}
                                </td>

                            </tr>

                            {{-- Daily Payment --}}
                            <tr class="fw-bolder fs-5 text-center">

                                <td colspan="4" class="text-success">
                                    تحصيل
                                    {{ transform_numbers($balance['date']->locale('ar')->translatedFormat('l ( d-m-Y )')) }}
                                </td>

                                <td class="text-success">
                                    {{ transform_numeric_value($balance['payment']) }}
                                </td>

                            </tr>

                            {{-- Daily Discount --}}
                            @if ($balance['discount'] > 0)
                                <tr class="fw-bolder fs-5 text-center">

                                    <td colspan="4">
                                        خصم
                                    </td>

                                    <td class="text-success">
                                        {{ transform_numeric_value($balance['discount']) }}
                                    </td>

                                </tr>
                            @endif

                            {{-- Final Balance --}}
                            <tr class="fw-bolder fs-5 text-center">

                                <td colspan="4" class="text-primary-emphasis">
                                    باقى بعد التحصيل
                                </td>

                                <td class="text-primary-emphasis">
                                    {{ transform_numeric_value($balance['final']) }}
                                </td>

                            </tr>

                        </tbody>
                    @endif

                </table>

            </div>

        </div>
    @endforeach

@endif


{{-- Pagination --}}
<div class="mt-4">
    {{ $dates->links() }}
</div>
