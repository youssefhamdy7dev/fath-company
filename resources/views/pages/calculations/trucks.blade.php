@extends('layouts.app')

@section('content')
    <div class="truck-calculations-page" id="truckCalculationsPage" data-endpoint="{{ route('calculations.trucks.data') }}">

        {{-- Page Header --}}
        <section class="calculation-hero mb-4">
            <div class="calculation-hero-content">
                <div class="calculation-hero-icon">
                    <i class="bi bi-calculator"></i>
                </div>

                <div>
                    <h2 class="calculation-hero-title">حسابات العربات</h2>

                    <p class="calculation-hero-description mb-0">
                        اختر الفترة والأصناف، ثم حدد العربات لحساب إجمالي المشتروات
                    </p>
                </div>
            </div>

            <div class="calculation-readonly-badge">
                <i class="bi bi-shield-check"></i>
                عرض وحساب فقط
            </div>
        </section>

        {{-- Filters --}}
        <section class="calculation-panel calculation-filters-panel mb-4">
            <div class="calculation-section-heading">
                <div>
                    <h5>تصفية النتائج</h5>
                    <p>حدد الفترة الزمنية والأصناف التي تريد عرضها</p>
                </div>

                <i class="bi bi-funnel"></i>
            </div>

            <form id="truckCalculationFilters">
                <div class="row g-3 align-items-end">

                    {{-- Start Date --}}
                    <div class="col-md-6 col-lg-3">
                        <label for="calculationStartDate" class="form-label">
                            من تاريخ
                        </label>

                        <input type="date" id="calculationStartDate" name="start_date"
                            class="form-control globdatepicker" autocomplete="off">
                    </div>

                    {{-- End Date --}}
                    <div class="col-md-6 col-lg-3">
                        <label for="calculationEndDate" class="form-label">
                            إلى تاريخ
                        </label>

                        <input type="date" id="calculationEndDate" name="end_date" class="form-control globdatepicker"
                            autocomplete="off">
                    </div>

                    {{-- Fruits --}}
                    <div class="col-12 col-lg-6">
                        <label class="form-label">الأصناف</label>

                        <div class="dropdown calculation-fruit-dropdown">
                            <button type="button" class="form-select calculation-fruit-trigger"
                                id="calculationFruitDropdown" data-bs-toggle="dropdown" data-bs-auto-close="outside"
                                aria-expanded="false">

                                <span id="calculationFruitLabel">
                                    جميع الأصناف
                                </span>
                            </button>

                            <div class="dropdown-menu calculation-fruit-menu w-100 p-3"
                                aria-labelledby="calculationFruitDropdown">

                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <button type="button" class="btn btn-sm btn-link p-0" id="selectAllCalculationFruits">
                                        تحديد الكل
                                    </button>

                                    <button type="button" class="btn btn-sm btn-link text-danger p-0"
                                        id="clearCalculationFruits">
                                        إلغاء التحديد
                                    </button>
                                </div>

                                <div class="calculation-fruit-list">
                                    @foreach ($fruits as $fruit)
                                        <label class="calculation-fruit-option">
                                            <input type="checkbox" name="fruit_ids[]" value="{{ $fruit->id }}">

                                            <span>{{ $fruit->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Filter Buttons --}}
                    <div class="col-12 d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary calculation-search-button">
                            <i class="bi bi-search"></i>
                            عرض النتائج
                        </button>

                        <button type="button" id="resetCalculationFilters" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-counterclockwise"></i>
                            تجديد البحث
                        </button>
                    </div>
                </div>
            </form>
        </section>

        {{-- Summary --}}
        <section class="calculation-summary-grid calculation-summary-section mb-4">

            <div class="calculation-summary-card">
                <div class="calculation-summary-icon">
                    <i class="bi bi-truck"></i>
                </div>

                <div>
                    <span>العربات المحددة</span>
                    <strong id="selectedTrucksCount">0</strong>
                </div>
            </div>

            <div class="calculation-summary-card calculation-summary-total">
                <div class="calculation-summary-icon">
                    <i class="bi bi-cash-stack"></i>
                </div>

                <div>
                    <span>إجمالي المشتروات المحددة</span>
                    <strong id="selectedTrucksTotal">0</strong>
                    <small>جنيه</small>
                </div>
            </div>

            <div class="calculation-summary-card">
                <div class="calculation-summary-icon">
                    <i class="bi bi-list-check"></i>
                </div>

                <div>
                    <span>العربات المحملة</span>
                    <strong id="loadedTrucksCount">0</strong>
                </div>
            </div>

        </section>

        {{-- Results --}}
        <section class="calculation-panel calculation-results-panel">

            <div class="calculation-section-heading calculation-results-heading">
                <div>
                    <h5>نتائج الحساب</h5>
                    <p>حدد العربات التي تريد إضافتها إلى الإجمالي</p>
                </div>

                <button type="button" class="btn btn-sm btn-outline-primary" id="selectVisibleTrucks" disabled>
                    <i class="bi bi-check2-square"></i>
                    تحديد العربات المعروضة
                </button>
            </div>

            {{-- Loading --}}
            <div id="calculationLoading" class="calculation-state">
                <div class="spinner-border text-primary" role="status"></div>
                <p>جاري تحميل البيانات...</p>
            </div>

            {{-- Error --}}
            <div id="calculationError" class="calculation-state d-none">
                <i class="bi bi-exclamation-circle"></i>

                <p id="calculationErrorMessage">
                    حدث خطأ أثناء تحميل البيانات
                </p>

                <button type="button" class="btn btn-outline-primary btn-sm" id="retryCalculation">
                    إعادة المحاولة
                </button>
            </div>

            {{-- Empty --}}
            <div id="calculationEmpty" class="calculation-state d-none">
                <i class="bi bi-inbox"></i>

                <h6>لا توجد نتائج</h6>

                <p>لم يتم العثور على عربات مطابقة للفلاتر المحددة</p>
            </div>

            {{-- Table --}}
            <div id="calculationResultsWrapper" class="table-responsive d-none">

                <table class="table calculation-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="text-center">تحديد</th>
                            <th>تاريخ تسجيل العربة</th>
                            <th>السائق</th>
                            <th>الحالة</th>
                            <th>الأصناف</th>
                            <th class="text-center">عدد المشتروات</th>
                            <th class="text-end">إجمالي المشتروات</th>
                        </tr>
                    </thead>

                    <tbody id="calculationResultsBody"></tbody>
                </table>
            </div>

            {{-- Load More --}}
            <div id="calculationLoadMoreWrapper" class="calculation-load-more d-none">

                <button type="button" class="btn btn-outline-primary" id="loadMoreTrucks">

                    تحميل المزيد من العربات
                    <i class="bi bi-chevron-down"></i>
                </button>
            </div>

            {{-- Footer --}}
            <div class="calculation-footer">
                <button type="button" class="btn btn-sm btn-outline-danger" id="clearTruckSelection" disabled>

                    <i class="bi bi-x-circle"></i>
                    إلغاء تحديد الكل
                </button>

                <span id="calculationResultsStatus">
                    لم يتم تحميل أي عربات بعد
                </span>
            </div>

        </section>
    </div>
@endsection

@push('scripts')
    @include('pages.calculations.partials.scripts')
@endpush
