@extends('layouts.app')

<title>شركة الفتح | فواتير الفراولة</title>

@section('content')
    <div class="card shadow-sm p-4 mt-3">
        <x-alerts.session-status />

        <div class="d-flex justify-content-end w-100 mb-3">
            <x-button href="{{ route('strawberry-trucks.index') }}" color="success">
                صرف فاتورة جديدة <i class="bi bi-receipt-cutoff"></i>
            </x-button>
        </div>

        <h1 class="mb-4 text-center">قائمة فواتير <span class="badge bg-danger">الفراولة</span></h1>

        @include('pages.strawberry.bills.partials.filters')

        <div id="strawberryBillsGroups">
            @forelse ($groupedBills as $group)
                @include('pages.strawberry.bills.partials.client-group', [
                    'group' => $group,
                ])
            @empty
                <p class="text-center text-muted">لا توجد فواتير فراولة بعد.</p>
            @endforelse
        </div>

        <p id="noStrawberryBillsFound" class="text-center text-muted d-none">
            لا توجد فواتير مطابقة للبحث.
        </p>
    </div>

    <x-modal id="deleteStrawberryBillModal" title="تأكيد الحذف" body="هل أنت متأكد من حذف هذه الفاتورة؟"
        confirmButtonClass="btn-danger btn-reload" />

    <form id="deleteStrawberryBillForm" method="POST" class="d-none">
        @csrf
        @method('DELETE')
    </form>

    @include('pages.strawberry.bills.partials.index-scripts')
@endsection
