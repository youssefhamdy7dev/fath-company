<h3 class="mt-4 text-primary fw-bold text-center">
    <a href="{{ route('customers.show', $data['customer']->id) }}">
        {{ $data['customer']->name }}
    </a>
    —
    <span class="text-muted" style="font-size: smaller">
        {{ $data['customer']->location }}
        {{ transform_numbers(\Carbon\Carbon::parse($date)->locale('ar')->translatedFormat('( l d - m )')) }}
    </span>
</h3>

<div class="table-responsive mb-4">

    <table class="table table-bordered table-secondary table-hover text-center align-middle">

        <thead class="table-dark">
            <tr>
                <th>الصنف</th>
                <th>العدد</th>
                <th>حجم البرنيكة</th>
                <th>الوزن</th>
                <th>الفئة</th>
                <th class="text-danger">الإجمالى</th>
            </tr>
        </thead>

        <tbody>

            {{-- ========================================================= --}}
            {{-- NORMAL CUSTOMER PURCHASES                                --}}
            {{-- ========================================================= --}}

            @if ($data['purchases']->isNotEmpty())

                @foreach ($data['purchases'] as $row)
                    <tr>
                        <td>{{ $row->fruit_name }}</td>

                        <td>
                            {{ transform_numeric_value($row->number_of_boxes) }}
                        </td>

                        <td>{{ $row->box_type_name }}</td>

                        <td class="fw-bolder fs-5">
                            @if ($row->computed_box_price == 0)
                                {{ $row->total_weight ? transform_numeric_value($row->total_weight) : '-' }}
                            @endif
                        </td>

                        <td class="fw-bolder fs-5">
                            {{ transform_numbers($row->computed_unit_price ?: $row->computed_box_price) }}
                        </td>

                        <td class="fw-bolder fs-5">
                            {{ transform_numeric_value($row->computed_total) }}
                        </td>
                    </tr>
                @endforeach

                {{-- NORMAL PREVIOUS BALANCE --}}
                <tr class="fw-bolder fs-5 text-center">
                    <td colspan="5" class="text-danger">ما قبله</td>

                    <td class="text-danger">
                        {{ transform_numeric_value($data['remaining'] - ($data['payment'] + $data['discount'])) }}
                    </td>
                </tr>

                {{-- NORMAL FINAL BALANCE --}}
                <tr class="fw-bolder fs-5 text-center">
                    <td colspan="5">باقى حساب الدفتر</td>

                    <td>
                        {{ transform_numeric_value($data['final']) }}
                    </td>
                </tr>
            @elseif ($data['hasNormalActivity'])
                {{-- NORMAL BALANCE WITHOUT TODAY'S PURCHASES --}}
                <tr class="fw-bolder fs-5 text-center">
                    <td colspan="5">حساب الدفتر</td>

                    <td>
                        {{ transform_numeric_value($data['final']) }}
                    </td>
                </tr>

            @endif


            {{-- ========================================================= --}}
            {{-- STRAWBERRY CUSTOMER PURCHASES                             --}}
            {{-- ========================================================= --}}

            @if ($data['strawberryPurchases']->isNotEmpty())

                @foreach ($data['strawberryPurchases'] as $row)
                    <tr>
                        <td>{{ $row->fruit_name }}</td>

                        <td>
                            {{ transform_numeric_value($row->number_of_boxes) }}
                        </td>

                        <td>{{ $row->box_type_name }}</td>

                        <td class="fw-bolder fs-5">
                            @if ($row->computed_box_price == 0)
                                {{ $row->total_weight ? transform_numeric_value($row->total_weight) : '-' }}
                            @endif
                        </td>

                        <td class="fw-bolder fs-5">
                            {{ transform_numbers($row->computed_unit_price ?: $row->computed_box_price) }}
                        </td>

                        <td class="fw-bolder fs-5">
                            {{ transform_numeric_value($row->computed_total) }}
                        </td>
                    </tr>
                @endforeach

                {{-- STRAWBERRY PREVIOUS BALANCE --}}
                <tr class="fw-bolder fs-5 text-center">
                    <td colspan="5" class="text-danger">ما قبله</td>

                    <td class="text-danger">
                        {{ transform_numeric_value(
                            $data['strawberryRemaining'] - ($data['strawberryPayment'] + $data['strawberryDiscount']),
                        ) }}
                    </td>
                </tr>

                {{-- STRAWBERRY FINAL BALANCE --}}
                <tr class="fw-bolder fs-5 text-center">
                    <td colspan="5">باقى حساب الفراولة</td>

                    <td>
                        {{ transform_numeric_value($data['strawberryFinal']) }}
                    </td>
                </tr>
            @elseif ($data['hasStrawberryActivity'])
                {{-- STRAWBERRY BALANCE WITHOUT TODAY'S PURCHASES --}}
                <tr class="fw-bolder fs-5 text-center">
                    <td colspan="5">حساب الفراولة</td>

                    <td>
                        {{ transform_numeric_value($data['strawberryFinal']) }}
                    </td>
                </tr>

            @endif


            {{-- ========================================================= --}}
            {{-- COMBINED FINAL BALANCE                                    --}}
            {{-- ========================================================= --}}

            <tr class="fw-bolder fs-5 text-center">
                <td colspan="5" class="text-primary">
                    إجمالى حساب دفتر وفراولة
                </td>

                <td class="text-primary">
                    {{ transform_numeric_value($data['combinedFinal']) }}
                </td>
            </tr>

        </tbody>
    </table>

</div>
