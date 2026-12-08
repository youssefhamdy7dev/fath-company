@if (!$truck->strawberryBill && $truck->numberOfBoughtBoxes == $truck->total_boxes)
    <div class="text-center mt-4">
        <button type="button" class="btn btn-outline-success px-5" data-bs-toggle="modal"
            data-bs-target="#createStrawberryBillModal">

            صرف الفاتورة
            <i class="bi bi-receipt-cutoff ps-1"></i>
        </button>
    </div>

    @push('modals')
        @include('pages.strawberry.bills.partials.add-bill-modal', [
            'truck' => $truck,
        ])
    @endpush
@elseif ($truck->strawberryBill)
    <div class="text-center mt-4">
        <button type="button" class="btn btn-primary px-5" data-bs-toggle="modal"
            data-bs-target="#viewStrawberryBillModal">

            عرض الفاتورة
            <i class="bi bi-receipt-cutoff ps-1"></i>
        </button>
    </div>

    @push('modals')
        @include('pages.strawberry.bills.partials.view-bill-modal', [
            'bill' => $truck->strawberryBill,
            'truck' => $truck,
        ])
    @endpush
@endif
