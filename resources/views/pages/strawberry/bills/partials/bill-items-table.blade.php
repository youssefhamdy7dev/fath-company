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

                        $itemIndex = $loop->index;
                        $groupIndex = $loop->parent->index;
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

                    @if ($editable)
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
                    @endif
                @endforeach
            @endforeach

            <tr class="table-light fw-bold fs-5">
                <td colspan="3" class="text-danger">الإجمالي</td>
                <td class="text-danger">
                    {{ transform_numeric_value($grandTotal) }}
                </td>
            </tr>

            @if ($editable)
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
            @endif

        </tbody>
    </table>
</div>
