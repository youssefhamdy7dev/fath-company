<div class="mb-5 border rounded p-3 strawberry-bill-client-group"
    data-client-id="{{ $group['client']?->id ?? 'unassigned' }}">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h4 class="mb-0 text-primary">
            {{ $group['client']?->name ?? 'مشتروات' }}
        </h4>

        <div class="fw-bold text-secondary strawberry-bill-client-total d-none">
            إجمالي الفواتير حسب الفلتر:
            <span class="strawberry-bill-total-value text-success">0</span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-danger table-bordered table-hover align-middle text-center">

            <thead>
                <tr class="table-dark">
                    <th>#</th>
                    <th>تاريخ العربة</th>
                    <th>تاريخ الصرف</th>
                    <th class="text-danger">المبلغ</th>
                    <th>الصنف / الأصناف</th>
                    <th>ملاحظات</th>
                    <th>إجراءات</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($group['bills'] as $bill)
                    @php
                        $groupTruckFruits =
                            $bill->strawberryTruck?->truckFruits->filter(function ($truckFruit) use ($group) {
                                return $group['client']
                                    ? (int) $truckFruit->client_id === (int) $group['client']->id
                                    : is_null($truckFruit->client_id);
                            }) ?? collect();
                    @endphp
                    <tr class="strawberry-bill-row" data-date="{{ $bill->strawberryTruck?->date?->format('Y-m-d') }}"
                        data-fruit-types="{{ $groupTruckFruits->pluck('fruit_type')->unique()->implode(',') }}"
                        data-amount="{{ $bill->index_bill_price }}">

                        <td class="strawberry-bill-row-number">
                            {{ transform_numbers($loop->iteration) }}
                        </td>

                        <td class="text-primary">
                            {{ transform_numbers($bill->strawberryTruck->date->format('d-m-Y')) }}
                        </td>

                        <td class="text-danger">
                            {{ transform_numbers($bill->billing_date->format('d-m-Y')) }}
                        </td>

                        <td class="fw-bolder fs-5 text-danger">
                            {{ transform_numeric_value(round_to_nearest_tenth($bill->index_bill_price)) }}
                        </td>

                        <td>
                            {{ $groupTruckFruits->pluck('fruit_type')->unique()->implode(' - ') }}
                        </td>

                        <td>
                            {{ $bill->notes ?? 'لا يوجد ملاحظات' }}
                        </td>

                        <td>
                            <a href="{{ route('strawberry-bills.show', $bill) }}" class="btn btn-info btn-sm">
                                عرض <i class="bi bi-eye-fill"></i>
                            </a>

                            <a href="{{ route('strawberry-bills.edit', $bill) }}" class="btn btn-warning btn-sm">
                                تعديل <i class="bi bi-pencil-square ps-1"></i>
                            </a>

                            <button type="button" class="btn btn-danger btn-sm delete-btn"
                                data-id="{{ $bill->id }}"
                                data-name="{{ transform_numbers($bill->billing_date->format('d-m-Y')) }}"
                                data-url="{{ route('strawberry-bills.destroy', $bill->id) }}" data-bs-toggle="modal"
                                data-bs-target="#deleteStrawberryBillModal">
                                حذف <i class="bi bi-trash"></i>
                            </button>
                        </td>

                    </tr>
                @endforeach
            </tbody>

        </table>
    </div>

    <div class="strawberry-bill-pagination d-flex justify-content-center mt-3"></div>

</div>
