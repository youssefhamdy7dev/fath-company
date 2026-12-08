<script>
    document.addEventListener('DOMContentLoaded', () => {
        const page = document.getElementById('truckCalculationsPage');

        if (!page) {
            return;
        }

        const endpoint = page.dataset.endpoint;

        const elements = {
            form: document.getElementById('truckCalculationFilters'),

            startDate: document.getElementById('calculationStartDate'),
            endDate: document.getElementById('calculationEndDate'),

            fruitCheckboxes: page.querySelectorAll('input[name="fruit_ids[]"]'),
            fruitLabel: document.getElementById('calculationFruitLabel'),
            selectAllFruits: document.getElementById('selectAllCalculationFruits'),
            clearFruits: document.getElementById('clearCalculationFruits'),

            selectedCount: document.getElementById('selectedTrucksCount'),
            selectedTotal: document.getElementById('selectedTrucksTotal'),
            loadedCount: document.getElementById('loadedTrucksCount'),

            loading: document.getElementById('calculationLoading'),
            error: document.getElementById('calculationError'),
            errorMessage: document.getElementById('calculationErrorMessage'),
            empty: document.getElementById('calculationEmpty'),

            resultsWrapper: document.getElementById('calculationResultsWrapper'),
            resultsBody: document.getElementById('calculationResultsBody'),
            resultsStatus: document.getElementById('calculationResultsStatus'),

            selectVisible: document.getElementById('selectVisibleTrucks'),
            clearSelection: document.getElementById('clearTruckSelection'),

            loadMoreWrapper: document.getElementById('calculationLoadMoreWrapper'),
            loadMore: document.getElementById('loadMoreTrucks'),

            retry: document.getElementById('retryCalculation'),
            resetFilters: document.getElementById('resetCalculationFilters'),
        };

        const state = {
            trucks: new Map(),
            selectedTrucks: new Set(),

            nextCursor: null,
            hasMore: false,

            isLoading: false,
            requestVersion: 0,
            abortController: null,

            filters: new URLSearchParams(),
        };

        const numberFormatter = new Intl.NumberFormat('ar-EG', {
            maximumFractionDigits: 0,
        });

        const dateFormatter = new Intl.DateTimeFormat('ar-EG', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
        });

        /*
        |--------------------------------------------------------------------------
        | Formatting Helpers
        |--------------------------------------------------------------------------
        */

        function formatAmount(value) {
            return numberFormatter.format(value);
        }

        function formatDate(value) {
            const [year, month, day] = value.split('-').map(Number);

            return dateFormatter.format(
                new Date(year, month - 1, day)
            );
        }

        function toNumber(value) {
            if (value === null || value === undefined || value === '') {
                return null;
            }

            const number = Number(value);

            return Number.isFinite(number) ? number : null;
        }

        function createTextElement(tag, className, value) {
            const element = document.createElement(tag);

            if (className) {
                element.className = className;
            }

            element.textContent = value ?? '—';

            return element;
        }

        /*
        |--------------------------------------------------------------------------
        | Purchase Calculations
        |--------------------------------------------------------------------------
        */

        /**
         * Calculate a purchase using the existing business rules.
         *
         * Priority:
         * 1. Purchase-specific unit price, otherwise truck-fruit unit price.
         * 2. Purchase-specific box price, otherwise truck-fruit box price.
         * 3. Manually entered weight, otherwise unified weight × boxes.
         * 4. Use unit price × weight when both are truthy.
         * 5. Otherwise use box price × boxes.
         *
         * Math.trunc() matches PHP intval() behavior.
         */
        function calculatePurchase(purchase, truckFruit) {
            const boxes = toNumber(purchase.number_of_boxes) ?? 0;

            const unitPrice =
                toNumber(purchase.unique_unit_price) ??
                toNumber(truckFruit.unified_unit_price);

            const boxPrice =
                toNumber(purchase.unique_box_price) ??
                toNumber(truckFruit.unified_box_price);

            let totalWeight = toNumber(purchase.total_weight);

            if (totalWeight === null) {
                const unifiedWeight = toNumber(truckFruit.unified_weight);

                if (unifiedWeight !== null) {
                    totalWeight = unifiedWeight * boxes;
                }
            }

            if (totalWeight && unitPrice) {
                return Math.trunc(unitPrice * totalWeight);
            }

            return Math.trunc((boxPrice ?? 0) * boxes);
        }

        /**
         * Calculate all purchases belonging to one truck.
         */
        function calculateTruck(truck) {
            let totalAmount = 0;
            let purchaseCount = 0;
            let totalBoxes = 0;
            let boughtBoxes = 0;

            const fruitNames = new Set();

            truck.fruits.forEach((fruit) => {
                if (fruit.name) {
                    fruitNames.add(fruit.name);
                }

                // Total boxes loaded onto the truck
                totalBoxes += toNumber(fruit.number_of_boxes) ?? 0;

                fruit.purchases.forEach((purchase) => {
                    totalAmount += calculatePurchase(purchase, fruit);
                    purchaseCount++;

                    // Total boxes purchased
                    boughtBoxes += toNumber(purchase.number_of_boxes) ?? 0;
                });
            });

            return {
                ...truck,
                totalAmount,
                purchaseCount,
                totalBoxes,
                boughtBoxes,
                fruitNames: [...fruitNames],
            };
        }

        /*
        |--------------------------------------------------------------------------
        | Filters
        |--------------------------------------------------------------------------
        */

        function updateFruitLabel() {
            const selectedCount = Array.from(elements.fruitCheckboxes)
                .filter((checkbox) => checkbox.checked)
                .length;

            elements.fruitLabel.textContent = selectedCount ?
                `${formatAmount(selectedCount)} أصناف محددة` :
                'جميع الأصناف';
        }

        function getFilters() {
            const params = new URLSearchParams();

            if (elements.startDate.value) {
                params.set('start_date', elements.startDate.value);
            }

            if (elements.endDate.value) {
                params.set('end_date', elements.endDate.value);
            }

            elements.fruitCheckboxes.forEach((checkbox) => {
                if (checkbox.checked) {
                    params.append('fruit_ids[]', checkbox.value);
                }
            });

            return params;
        }

        /*
        |--------------------------------------------------------------------------
        | Summary
        |--------------------------------------------------------------------------
        */

        function updateSummary() {
            let selectedTotal = 0;

            state.selectedTrucks.forEach((truckId) => {
                const truck = state.trucks.get(truckId);

                if (truck) {
                    selectedTotal += truck.totalAmount;
                }
            });

            elements.selectedCount.textContent =
                formatAmount(state.selectedTrucks.size);

            elements.selectedTotal.textContent =
                formatAmount(selectedTotal);

            elements.loadedCount.textContent =
                formatAmount(state.trucks.size);

            elements.clearSelection.disabled =
                state.selectedTrucks.size === 0;

            elements.selectVisible.disabled =
                state.trucks.size === 0;
        }

        function updateResultsStatus() {
            const count = state.trucks.size;

            if (count === 0) {
                elements.resultsStatus.textContent =
                    'لم يتم تحميل أي عربات بعد';

                return;
            }

            elements.resultsStatus.textContent = state.hasMore ?
                `تم تحميل ${formatAmount(count)} عربة — توجد نتائج أخرى` :
                `تم تحميل جميع النتائج (${formatAmount(count)} عربة)`;
        }

        /*
        |--------------------------------------------------------------------------
        | Rendering
        |--------------------------------------------------------------------------
        */

        function createTruckRow(truck) {
            const row = document.createElement('tr');

            row.classList.add('calculation-clickable-row');

            row.addEventListener('click', function(event) {
                const checkboxCell = event.target.closest('td:first-child');

                // Make the entire checkbox cell clickable.
                if (checkboxCell) {
                    const checkbox = checkboxCell.querySelector('input[type="checkbox"]');

                    if (!checkbox) return;

                    // Let the checkbox handle its own click normally.
                    if (
                        event.target.closest('input[type="checkbox"]') ||
                        event.target.closest('label')
                    ) {
                        return;
                    }

                    // Clicking anywhere else in the cell toggles the checkbox.
                    checkbox.click();

                    return;
                }

                // Ignore other interactive elements.
                if (event.target.closest('button, a, input, label, select')) {
                    return;
                }

                // Open truck details in a new tab.
                window.open(truck.show_url, '_blank', 'noopener,noreferrer');
            });

            row.dataset.truckId = truck.id;

            // Selection checkbox
            const checkboxCell = document.createElement('td');
            checkboxCell.className = 'text-center';

            const checkbox = document.createElement('input');

            checkbox.type = 'checkbox';
            checkbox.className = 'form-check-input calculation-row-checkbox';
            checkbox.checked = state.selectedTrucks.has(truck.id);

            checkbox.setAttribute(
                'aria-label',
                `تحديد العربة رقم ${truck.id}`
            );

            checkboxCell.appendChild(checkbox);

            // Date
            const dateCell = createTextElement(
                'td',
                '',
                formatDate(truck.date)
            );

            // Driver
            const driverCell = createTextElement(
                'td',
                '',
                truck.driver || 'غير محدد'
            );

            // Status
            const statusCell = document.createElement('td');

            const isCompleted = truck.boughtBoxes === truck.totalBoxes;

            const statusBadge = document.createElement('span');

            statusBadge.className = isCompleted ?
                'calculation-status calculation-status-completed' :
                'calculation-status calculation-status-pending';

            statusBadge.innerHTML = isCompleted ?
                '<i class="bi bi-check-circle-fill"></i><span>تم التوزيع</span>' :
                '<i class="bi bi-hourglass-split"></i><span>جارى التوزيع</span>';

            statusCell.appendChild(statusBadge);

            // Fruits
            const fruitsCell = document.createElement('td');
            const fruitsContainer = document.createElement('div');

            fruitsContainer.className = 'calculation-fruit-tags';

            if (truck.fruitNames.length) {
                truck.fruitNames.forEach((fruitName) => {
                    fruitsContainer.appendChild(
                        createTextElement(
                            'span',
                            'calculation-fruit-tag',
                            fruitName
                        )
                    );
                });
            } else {
                fruitsContainer.textContent = '—';
            }

            fruitsCell.appendChild(fruitsContainer);

            // Number of purchases
            const purchasesCell = createTextElement(
                'td',
                'text-center',
                formatAmount(truck.purchaseCount)
            );

            // Total amount
            const amountCell = document.createElement('td');
            amountCell.className = 'text-end';

            amountCell.appendChild(
                createTextElement(
                    'strong',
                    'calculation-row-amount',
                    formatAmount(truck.totalAmount)
                )
            );

            [
                checkboxCell,
                dateCell,
                driverCell,
                statusCell,
                fruitsCell,
                purchasesCell,
                amountCell,
            ].forEach((cell) => row.appendChild(cell));

            if (state.selectedTrucks.has(truck.id)) {
                row.classList.add('is-selected');
            }

            return row;
        }

        function renderTrucks() {
            const fragment = document.createDocumentFragment();

            state.trucks.forEach((truck) => {
                fragment.appendChild(createTruckRow(truck));
            });

            elements.resultsBody.replaceChildren(fragment);

            const hasResults = state.trucks.size > 0;

            elements.resultsWrapper.classList.toggle(
                'd-none',
                !hasResults
            );

            elements.empty.classList.toggle(
                'd-none',
                hasResults || state.isLoading
            );

            elements.loadMoreWrapper.classList.toggle(
                'd-none',
                !state.hasMore
            );

            updateSummary();
            updateResultsStatus();
        }

        /*
        |--------------------------------------------------------------------------
        | Loading States
        |--------------------------------------------------------------------------
        */

        function resetResults() {
            state.trucks.clear();
            state.selectedTrucks.clear();

            state.nextCursor = null;
            state.hasMore = false;

            elements.resultsBody.replaceChildren();

            elements.resultsWrapper.classList.add('d-none');
            elements.empty.classList.add('d-none');
            elements.error.classList.add('d-none');
            elements.loadMoreWrapper.classList.add('d-none');

            updateSummary();
            updateResultsStatus();
        }

        function setLoading(isLoading, isInitialRequest = false) {
            state.isLoading = isLoading;

            if (isInitialRequest) {
                elements.loading.classList.toggle('d-none', !isLoading);
            }

            elements.loadMore.disabled = isLoading;

            elements.loadMore.innerHTML = isLoading ?
                '<span class="spinner-border spinner-border-sm me-1"></span> جاري التحميل...' :
                'تحميل المزيد من العربات <i class="bi bi-chevron-down"></i>';

            if (!isLoading) {
                elements.loading.classList.add('d-none');
            }
        }

        /*
        |--------------------------------------------------------------------------
        | API Requests
        |--------------------------------------------------------------------------
        */

        async function loadPage(cursor = null, isInitialRequest = false) {
            if (state.isLoading) {
                return;
            }

            const requestVersion = state.requestVersion;
            const controller = new AbortController();

            state.abortController = controller;

            setLoading(true, isInitialRequest);

            elements.error.classList.add('d-none');

            if (isInitialRequest) {
                elements.empty.classList.add('d-none');
            }

            const params = new URLSearchParams(state.filters);

            if (cursor) {
                params.set('cursor', cursor);
            }

            try {
                const response = await fetch(
                    `${endpoint}?${params.toString()}`, {
                        method: 'GET',
                        signal: controller.signal,

                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    }
                );

                const result = await response.json();

                // Ignore responses belonging to older searches.
                if (requestVersion !== state.requestVersion) {
                    return;
                }

                if (!response.ok) {
                    const validationMessage = result.errors ?
                        Object.values(result.errors).flat().join(' ') :
                        result.message;

                    throw new Error(
                        validationMessage || 'تعذر تحميل البيانات'
                    );
                }

                result.data.forEach((rawTruck) => {
                    const truck = calculateTruck(rawTruck);

                    state.trucks.set(truck.id, truck);
                });

                state.nextCursor = result.next_cursor;
                state.hasMore = result.has_more;

                renderTrucks();

            } catch (error) {
                if (
                    requestVersion !== state.requestVersion ||
                    error.name === 'AbortError'
                ) {
                    return;
                }

                elements.errorMessage.textContent =
                    error.message || 'حدث خطأ أثناء تحميل البيانات';

                elements.error.classList.remove('d-none');

                if (isInitialRequest && state.trucks.size === 0) {
                    elements.resultsWrapper.classList.add('d-none');
                    elements.empty.classList.add('d-none');
                }

            } finally {
                if (requestVersion === state.requestVersion) {
                    state.abortController = null;

                    setLoading(false, isInitialRequest);

                    // Keep the empty state correct after an empty response.
                    if (state.trucks.size === 0 && !elements.error.classList.contains('d-none')) {
                        elements.empty.classList.add('d-none');
                    } else if (state.trucks.size === 0) {
                        elements.empty.classList.remove('d-none');
                    }
                }
            }
        }

        /**
         * Start a new search and clear previous selections.
         */
        function loadInitialResults() {
            state.abortController?.abort();

            state.abortController = null;
            state.isLoading = false;

            state.requestVersion++;

            resetResults();

            state.filters = getFilters();

            loadPage(null, true);
        }

        /*
        |--------------------------------------------------------------------------
        | Event Listeners
        |--------------------------------------------------------------------------
        */

        // Individual truck selection
        elements.resultsBody.addEventListener('change', (event) => {
            const checkbox = event.target.closest(
                '.calculation-row-checkbox'
            );

            if (!checkbox) {
                return;
            }

            const row = checkbox.closest('tr');
            const truckId = Number(row.dataset.truckId);

            if (checkbox.checked) {
                state.selectedTrucks.add(truckId);
                row.classList.add('is-selected');
            } else {
                state.selectedTrucks.delete(truckId);
                row.classList.remove('is-selected');
            }

            updateSummary();
        });

        // Select all loaded trucks
        elements.selectVisible.addEventListener('click', () => {
            state.trucks.forEach((truck, truckId) => {
                state.selectedTrucks.add(truckId);
            });

            renderTrucks();
        });

        // Clear all selections
        elements.clearSelection.addEventListener('click', () => {
            state.selectedTrucks.clear();

            renderTrucks();
        });

        // Apply filters
        elements.form.addEventListener('submit', (event) => {
            event.preventDefault();

            if (
                elements.startDate.value &&
                elements.endDate.value &&
                elements.startDate.value > elements.endDate.value
            ) {
                elements.endDate.setCustomValidity(
                    'تاريخ النهاية يجب أن يكون بعد أو يساوي تاريخ البداية'
                );

                elements.endDate.reportValidity();
                elements.endDate.setCustomValidity('');

                return;
            }

            loadInitialResults();
        });

        // Reset filters
        elements.resetFilters.addEventListener('click', () => {
            elements.form.reset();

            // Keep Flatpickr's internal state in sync with the reset form.
            elements.startDate._flatpickr?.clear();
            elements.endDate._flatpickr?.clear();

            elements.fruitCheckboxes.forEach((checkbox) => {
                checkbox.checked = false;
            });

            updateFruitLabel();

            loadInitialResults();
        });

        // Fruit checkbox changes
        elements.fruitCheckboxes.forEach((checkbox) => {
            checkbox.addEventListener('change', updateFruitLabel);
        });

        // Select all fruits
        elements.selectAllFruits.addEventListener('click', () => {
            elements.fruitCheckboxes.forEach((checkbox) => {
                checkbox.checked = true;
            });

            updateFruitLabel();
        });

        // Clear fruit selection
        elements.clearFruits.addEventListener('click', () => {
            elements.fruitCheckboxes.forEach((checkbox) => {
                checkbox.checked = false;
            });

            updateFruitLabel();
        });

        // Load more trucks
        elements.loadMore.addEventListener('click', () => {
            if (state.hasMore && state.nextCursor) {
                loadPage(state.nextCursor);
            }
        });

        // Retry current search
        elements.retry.addEventListener('click', () => {
            loadInitialResults();
        });

        /*
        |--------------------------------------------------------------------------
        | Initial Page Setup
        |--------------------------------------------------------------------------
        */

        updateFruitLabel();
        updateSummary();

        loadInitialResults();
    });
</script>
