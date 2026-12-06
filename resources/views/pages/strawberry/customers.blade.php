@extends('layouts.app')

<title>شركة الفتح | زبائن الفراولة</title>

@section('content')
    <style>
        #selectedPlacesAlert {
            display: none;
            direction: rtl;
            text-align: right;
        }
    </style>

    <div class="card shadow-sm p-4 align-items-center align-content-center text-center mt-3">

        <x-alerts.session-status />

        <div class="d-flex justify-content-between w-100 mb-3">

            <div class="d-flex align-items-center gap-2">

                <label>الإسم:</label>

                <input type="text" id="searchName" class="form-control" placeholder="ابحث بالاسم">

                <label>المنطقة:</label>

                {{-- Places multi-select --}}
                <x-places-dropdown :places="$places" :selected-place-keys="[]" checkbox-class="place-filter-checkbox"
                    button-class="btn btn-outline-secondary d-flex justify-content-between align-items-center"
                    :empty-means-all="true" />

            </div>

            <div>

                <a href="{{ route('strawberry') }}" class="btn btn-dark">
                    الرجوع للقائمة السابقة <i class="bi bi-arrow-up-left ps-1"></i>
                </a>

            </div>

        </div>

        {{-- Selected places information --}}
        <div class="alert alert-primary text-center w-100 py-2 mb-3" id="selectedPlacesAlert">
            <span id="selectedPlacesText">يتم عرض جميع المناطق</span>
        </div>

        <h1 class="mt-2 mb-4">قائمة زبائن <span class="badge bg-danger">الفراولة</span></h1>

        <div id="customersTableWrapper" class="table-responsive w-100">

            <table class="table table-light table-bordered table-hover align-middle text-center">

                <thead>
                    <tr class="table-dark">
                        <th>#</th>
                        <th>إجمالى حساب الزبون (الفراولة)</th>
                        <th>الإسم</th>
                        <th>رقم الهاتف</th>
                        <th>المنطقة</th>
                        <th>إجراءات</th>
                    </tr>
                </thead>

                <tbody id="customersTableBody">

                    @php
                        $currentLocation = null;
                    @endphp

                    @forelse ($customers as $customer)
                        @if ($currentLocation !== $customer->location)
                            <tr class="table-info">
                                <td colspan="6" class="text-center fw-bold">
                                    {{ $customer->location }}
                                </td>
                            </tr>

                            @php
                                $currentLocation = $customer->location;
                            @endphp
                        @endif

                        @php
                            // Use the Strawberry balance calculated by the controller.
                            // Do NOT call $customer->current_balance here.
                            $balance = $balancesByCustomer->get($customer->id, 0);
                        @endphp

                        <tr class="table-danger">
                            <th scope="row">
                                {{ transform_numeric_value($loop->iteration) }}
                            </th>

                            <td class="fw-bolder fs-5 {{ $balance > 0 ? 'text-danger' : 'text-muted' }}">
                                {{ $balance > 0 ? transform_numeric_value($balance) : '-' }}
                            </td>

                            <td>{{ $customer->name }}</td>

                            <td class="{{ $customer->phone == null ? 'text-muted' : '' }}">
                                {{ $customer->phone ?? 'لم يتم تسجيل رقم هاتف' }}
                            </td>

                            <td>{{ $customer->location }}</td>

                            <td>
                                <a href="{{ route('customers.show', $customer->id) }}" class="btn btn-dark btn-sm">
                                    عرض <i class="bi bi-eye-fill"></i>
                                </a>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="6" class="fw-bolder fs-5 text-muted">
                                لا يوجد
                            </td>
                        </tr>
                    @endforelse

                    {{-- Frontend no-results row --}}
                    <tr id="noCustomersRow" style="display: none;">
                        <td colspan="6" class="fw-bolder fs-5 text-muted">
                            لا يوجد
                        </td>
                    </tr>

                </tbody>

            </table>

        </div>

    </div>

    <x-scroll-button />

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const nameInput = document.getElementById('searchName');

            const placeCheckboxes = document.querySelectorAll(
                '.place-filter-checkbox'
            );

            const dropdownButton = document.getElementById(
                'placesDropdownLabel'
            );

            const selectedPlacesAlert = document.getElementById(
                'selectedPlacesAlert'
            );

            const selectedPlacesText = document.getElementById(
                'selectedPlacesText'
            );

            const tbody = document.getElementById('customersTableBody');

            const noCustomersRow = document.getElementById('noCustomersRow');


            /*
            |--------------------------------------------------------------------------
            | 1. Initialize filters
            |--------------------------------------------------------------------------
            */

            nameInput.value = '';

            /*
            |--------------------------------------------------------------------------
            | 2. Get all available groups
            |--------------------------------------------------------------------------
            */

            const allPlaceKeys = Array.from(placeCheckboxes).map(
                checkbox => checkbox.value
            );


            /*
            |--------------------------------------------------------------------------
            | 3. Cache customer rows
            |--------------------------------------------------------------------------
            */

            const customerGroups = [];

            let currentGroup = null;

            Array.from(tbody.children).forEach(row => {

                // Location header
                if (row.classList.contains('table-info')) {

                    currentGroup = {
                        header: row,
                        customers: []
                    };

                    customerGroups.push(currentGroup);

                    return;
                }

                // Skip no-results row
                if (row.id === 'noCustomersRow') return;

                // Cache customer information
                const customer = {
                    row: row,

                    name: (row.children[2]?.textContent || '')
                        .trim()
                        .toLowerCase(),

                    location: (row.children[4]?.textContent || '').trim()
                };

                // Group customers by location
                if (currentGroup) {

                    currentGroup.customers.push(customer);

                } else {

                    customerGroups.push({
                        header: null,
                        customers: [customer]
                    });

                }

            });


            /*
            |--------------------------------------------------------------------------
            | 4. Get selected locations
            |--------------------------------------------------------------------------
            */

            function getSelectedLocations() {

                const checkedCount = Array.from(placeCheckboxes)
                    .filter(checkbox => checkbox.checked).length;

                // No selection or all selected means show all locations.
                if (
                    checkedCount === 0 ||
                    checkedCount === allPlaceKeys.length
                ) {
                    return null;
                }

                const selectedLocations = new Set();

                placeCheckboxes.forEach(checkbox => {

                    if (checkbox.checked) {

                        const locations = JSON.parse(
                            checkbox.dataset.locations
                        );

                        locations.forEach(location => {
                            selectedLocations.add(location);
                        });

                    }

                });

                return selectedLocations;
            }


            /*
            |--------------------------------------------------------------------------
            | 5. Update dropdown and selection information
            |--------------------------------------------------------------------------
            */

            function updatePlaceSelection() {

                const checkedCount = Array.from(placeCheckboxes)
                    .filter(checkbox => checkbox.checked).length;

                const effectiveCount = checkedCount === 0 ?
                    allPlaceKeys.length :
                    checkedCount;

                if (
                    checkedCount === 0 ||
                    checkedCount === allPlaceKeys.length
                ) {

                    dropdownButton.textContent = 'كل المناطق';

                    selectedPlacesText.textContent =
                        'يتم عرض جميع المناطق';

                    selectedPlacesAlert.style.display = 'none';

                } else {

                    dropdownButton.textContent =
                        `تم تحديد ${checkedCount} مناطق`;

                    const selectedNames = Array.from(placeCheckboxes)
                        .filter(checkbox => checkbox.checked)
                        .map(checkbox => checkbox.value);

                    selectedPlacesText.textContent =
                        selectedNames.join('، ');

                    selectedPlacesAlert.style.display = 'block';

                }

            }


            /*
            |--------------------------------------------------------------------------
            | 6. Apply filters
            |--------------------------------------------------------------------------
            */

            function applyFilters() {

                const nameValue = nameInput.value.trim().toLowerCase();

                const selectedLocations = getSelectedLocations();

                let totalVisibleCustomers = 0;
                let currentIndex = 0;

                customerGroups.forEach(group => {

                    let hasVisibleCustomers = false;

                    group.customers.forEach(customer => {

                        const matchesName = customer.name.includes(nameValue);

                        const matchesLocation =
                            selectedLocations === null ||
                            selectedLocations.has(customer.location);

                        const visible = matchesName && matchesLocation;

                        customer.row.style.display = visible ? '' : 'none';

                        if (visible) {

                            hasVisibleCustomers = true;

                            totalVisibleCustomers++;

                            currentIndex++;

                            customer.row.children[0].textContent = currentIndex.toLocaleString(
                                'ar-EG');
                        }

                    });

                    // Show or hide location header
                    if (group.header) {

                        group.header.style.display =
                            hasVisibleCustomers ? '' : 'none';

                    }

                });

                // Show or hide no-results message
                noCustomersRow.style.display =
                    totalVisibleCustomers === 0 ? '' : 'none';

            }


            /*
            |--------------------------------------------------------------------------
            | 7. Name search - debounce 250ms
            |--------------------------------------------------------------------------
            */

            let searchTimeout;

            nameInput.addEventListener('input', function() {

                clearTimeout(searchTimeout);

                searchTimeout = setTimeout(applyFilters, 250);

            });


            /*
            |--------------------------------------------------------------------------
            | 8. Location filtering - immediate
            |--------------------------------------------------------------------------
            */

            placeCheckboxes.forEach(checkbox => {

                checkbox.addEventListener('change', function() {

                    updatePlaceSelection();

                    applyFilters();

                });

            });


            /*
            |--------------------------------------------------------------------------
            | 9. Initial setup
            |--------------------------------------------------------------------------
            */

            updatePlaceSelection();

            applyFilters();

        });
    </script>
@endsection
