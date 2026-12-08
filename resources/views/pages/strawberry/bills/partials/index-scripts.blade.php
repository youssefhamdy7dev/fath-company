<script>
    document.addEventListener('DOMContentLoaded', function() {
        const dateFrom = document.getElementById('strawberryBillDateFrom');
        const dateTo = document.getElementById('strawberryBillDateTo');

        const clientCheckboxes = document.querySelectorAll(
            '.strawberry-bill-client-checkbox'
        );

        const fruitCheckboxes = document.querySelectorAll(
            '.strawberry-bill-fruit-checkbox'
        );

        const clientsCount = document.getElementById(
            'strawberryClientsSelectionCount'
        );

        const fruitsCount = document.getElementById(
            'strawberryFruitsSelectionCount'
        );

        const resetButton = document.getElementById(
            'resetStrawberryBillFilters'
        );

        const noBillsFound = document.getElementById(
            'noStrawberryBillsFound'
        );

        const clientGroups = document.querySelectorAll(
            '.strawberry-bill-client-group'
        );

        const pageSize = 5;

        // Initially clear selections without hiding any bills.
        clientCheckboxes.forEach(checkbox => {
            checkbox.checked = false;
        });

        fruitCheckboxes.forEach(checkbox => {
            checkbox.checked = false;
        });

        function getSelectedValues(checkboxes) {
            return Array.from(checkboxes)
                .filter(checkbox => checkbox.checked)
                .map(checkbox => checkbox.value);
        }

        function hasActiveFilters() {
            return Boolean(
                dateFrom.value ||
                dateTo.value ||
                getSelectedValues(clientCheckboxes).length ||
                getSelectedValues(fruitCheckboxes).length
            );
        }

        function updateDropdownLabels() {
            const selectedClients = Array.from(clientCheckboxes)
                .filter(checkbox => checkbox.checked).length;

            const selectedFruits = Array.from(fruitCheckboxes)
                .filter(checkbox => checkbox.checked).length;

            clientsCount.textContent =
                selectedClients === 0 ||
                selectedClients === clientCheckboxes.length ?
                '(الكل)' :
                `(${selectedClients})`;

            fruitsCount.textContent =
                selectedFruits === 0 ||
                selectedFruits === fruitCheckboxes.length ?
                '(الكل)' :
                `(${selectedFruits})`;
        }

        function formatAmount(amount) {
            return new Intl.NumberFormat('ar-EG', {
                maximumFractionDigits: 0
            }).format(amount);
        }

        function getRoundedBillAmount(rawAmount) {
            const amount = Number(rawAmount) || 0;

            return Math.round(amount / 10) * 10;
        }

        function renderPagination(group, visibleRows) {
            const pagination = group.querySelector(
                '.strawberry-bill-pagination'
            );

            pagination.replaceChildren();

            const pageCount = Math.ceil(
                visibleRows.length / pageSize
            );

            if (pageCount <= 1) {
                pagination.classList.add('d-none');
                return;
            }

            pagination.classList.remove('d-none');

            let currentPage = Number(
                group.dataset.currentPage || 1
            );

            if (currentPage > pageCount) {
                currentPage = pageCount;
            }

            group.dataset.currentPage = currentPage;

            function createButton(
                label,
                page,
                disabled = false,
                active = false
            ) {
                const button = document.createElement('button');

                button.type = 'button';
                button.textContent = label;

                button.className = 'btn btn-sm mx-1 ' + (
                    active ?
                    'btn-primary' :
                    'btn-outline-primary'
                );

                button.disabled = disabled;

                button.addEventListener('click', function() {
                    group.dataset.currentPage = page;
                    applyFilters();
                });

                return button;
            }

            pagination.appendChild(
                createButton(
                    'السابق',
                    currentPage - 1,
                    currentPage === 1
                )
            );

            for (let page = 1; page <= pageCount; page++) {
                pagination.appendChild(
                    createButton(
                        page,
                        page,
                        false,
                        page === currentPage
                    )
                );
            }

            pagination.appendChild(
                createButton(
                    'التالي',
                    currentPage + 1,
                    currentPage === pageCount
                )
            );
        }

        function applyFilters() {
            const selectedClients = getSelectedValues(
                clientCheckboxes
            );

            const selectedFruits = getSelectedValues(
                fruitCheckboxes
            );

            const activeFilters = hasActiveFilters();

            let anyVisibleBill = false;

            clientGroups.forEach(group => {
                const clientId = group.dataset.clientId;

                const rows = Array.from(
                    group.querySelectorAll('.strawberry-bill-row')
                );

                const matchingRows = rows.filter(row => {
                    const billDate = row.dataset.date || '';

                    const billFruitTypes = (
                            row.dataset.fruitTypes || ''
                        )
                        .split(',')
                        .filter(Boolean);

                    const matchesStartDate = !dateFrom.value || billDate >= dateFrom.value;

                    const matchesEndDate = !dateTo.value || billDate <= dateTo.value;

                    const matchesClient =
                        selectedClients.length === 0 ||
                        selectedClients.includes(clientId);

                    const matchesFruit =
                        selectedFruits.length === 0 ||
                        selectedFruits.some(fruitType =>
                            billFruitTypes.includes(fruitType)
                        );

                    return (
                        matchesStartDate &&
                        matchesEndDate &&
                        matchesClient &&
                        matchesFruit
                    );
                });

                group.querySelector(
                    '.strawberry-bill-client-total'
                ).classList.toggle('d-none', !activeFilters);

                if (activeFilters) {
                    const total = matchingRows.reduce(
                        (sum, row) => {
                            return sum + getRoundedBillAmount(
                                row.dataset.amount
                            );
                        },
                        0
                    );

                    group.querySelector(
                        '.strawberry-bill-total-value'
                    ).textContent = formatAmount(total);

                    const pagination = group.querySelector(
                        '.strawberry-bill-pagination'
                    );

                    pagination.replaceChildren();
                    pagination.classList.add('d-none');

                    rows.forEach(row => {
                        row.style.display =
                            matchingRows.includes(row) ? '' : 'none';
                    });

                } else {
                    const currentPage = Number(
                        group.dataset.currentPage || 1
                    );

                    const startIndex = (currentPage - 1) * pageSize;
                    const endIndex = startIndex + pageSize;

                    rows.forEach(row => {
                        row.style.display = 'none';
                    });

                    matchingRows
                        .slice(startIndex, endIndex)
                        .forEach(row => {
                            row.style.display = '';
                        });

                    renderPagination(group, matchingRows);
                }

                const groupHasBills = matchingRows.length > 0;

                group.classList.toggle('d-none', !groupHasBills);

                if (groupHasBills) {
                    anyVisibleBill = true;
                }
            });

            noBillsFound.classList.toggle('d-none', anyVisibleBill);
        }

        function resetFilters() {
            dateFrom.value = '';
            dateTo.value = '';

            clientCheckboxes.forEach(checkbox => {
                checkbox.checked = false;
            });

            fruitCheckboxes.forEach(checkbox => {
                checkbox.checked = false;
            });

            clientGroups.forEach(group => {
                group.dataset.currentPage = 1;
            });

            updateDropdownLabels();
            applyFilters();
        }

        function handleFilterChange() {
            clientGroups.forEach(group => {
                group.dataset.currentPage = 1;
            });

            updateDropdownLabels();
            applyFilters();
        }

        dateFrom.addEventListener('change', handleFilterChange);
        dateTo.addEventListener('change', handleFilterChange);

        clientCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', handleFilterChange);
        });

        fruitCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', handleFilterChange);
        });

        document.getElementById(
            'selectAllStrawberryClients'
        ).addEventListener('click', function() {
            clientCheckboxes.forEach(checkbox => {
                checkbox.checked = true;
            });

            handleFilterChange();
        });

        document.getElementById(
            'clearStrawberryClientsSelection'
        ).addEventListener('click', function() {
            clientCheckboxes.forEach(checkbox => {
                checkbox.checked = false;
            });

            handleFilterChange();
        });

        document.getElementById(
            'selectAllStrawberryFruits'
        ).addEventListener('click', function() {
            fruitCheckboxes.forEach(checkbox => {
                checkbox.checked = true;
            });

            handleFilterChange();
        });

        document.getElementById(
            'clearStrawberryFruitsSelection'
        ).addEventListener('click', function() {
            fruitCheckboxes.forEach(checkbox => {
                checkbox.checked = false;
            });

            handleFilterChange();
        });

        resetButton.addEventListener('click', resetFilters);

        updateDropdownLabels();
        applyFilters();

        initDeleteHandler('strawberryBill');
    });
</script>
