<div class="row g-3 w-100 mb-4 text-start">

    <div class="col-md-3">
        <label for="strawberryBillDateFrom" class="form-label">
            فواتير بداية من تاريخ:
        </label>

        <input type="date" id="strawberryBillDateFrom" class="globdatepicker form-control">
    </div>

    <div class="col-md-3">
        <label for="strawberryBillDateTo" class="form-label">
            إلى تاريخ:
        </label>

        <input type="date" id="strawberryBillDateTo" class="globdatepicker form-control">
    </div>

    <div class="col-md-3">
        <label class="form-label">العملاء:</label>

        <div class="dropdown strawberry-bill-filter-dropdown">
            <button class="btn btn-outline-secondary dropdown-toggle w-100 text-start" type="button"
                data-bs-toggle="dropdown" data-bs-auto-close="outside">

                العملاء

                <span id="strawberryClientsSelectionCount" class="ms-1 text-muted">
                    (الكل)
                </span>
            </button>

            <div class="dropdown-menu w-100 p-2 strawberry-bill-filter-menu">

                <div class="d-flex justify-content-between mb-2">
                    <button type="button" class="btn btn-sm btn-link p-0" id="selectAllStrawberryClients">
                        تحديد الكل
                    </button>

                    <button type="button" class="btn btn-sm btn-link text-danger p-0"
                        id="clearStrawberryClientsSelection">
                        إلغاء التحديد
                    </button>
                </div>

                <hr class="my-2">

                <div class="strawberry-bill-filter-options">
                    @foreach ($clientOptions as $client)
                        <div class="form-check">
                            <input class="form-check-input strawberry-bill-client-checkbox" type="checkbox"
                                value="{{ $client->id }}" id="strawberryBillClient{{ $client->id }}" checked>

                            <label class="form-check-label" for="strawberryBillClient{{ $client->id }}">
                                {{ $client->name }}
                            </label>
                        </div>
                    @endforeach
                    <div class="form-check">
                        <input class="form-check-input strawberry-bill-client-checkbox" type="checkbox"
                            value="unassigned" id="strawberryBillClientUnassigned" checked>

                        <label class="form-check-label" for="strawberryBillClientUnassigned">
                            مشتروات
                        </label>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <div class="col-md-3">
        <label class="form-label">الأصناف:</label>

        <div class="dropdown strawberry-bill-filter-dropdown">
            <button class="btn btn-outline-secondary dropdown-toggle w-100 text-start" type="button"
                data-bs-toggle="dropdown" data-bs-auto-close="outside">

                الأصناف

                <span id="strawberryFruitsSelectionCount" class="ms-1 text-muted">
                    (الكل)
                </span>
            </button>

            <div class="dropdown-menu w-100 p-2 strawberry-bill-filter-menu">

                <div class="d-flex justify-content-between mb-2">
                    <button type="button" class="btn btn-sm btn-link p-0" id="selectAllStrawberryFruits">
                        تحديد الكل
                    </button>

                    <button type="button" class="btn btn-sm btn-link text-danger p-0"
                        id="clearStrawberryFruitsSelection">
                        إلغاء التحديد
                    </button>
                </div>

                <hr class="my-2">

                <div class="strawberry-bill-filter-options">
                    @foreach ($fruitTypes as $index => $fruitType)
                        <div class="form-check">
                            <input class="form-check-input strawberry-bill-fruit-checkbox" type="checkbox"
                                value="{{ $fruitType }}" id="strawberryBillFruit{{ $index }}" checked>

                            <label class="form-check-label" for="strawberryBillFruit{{ $index }}">
                                {{ $fruitType }}
                            </label>
                        </div>
                    @endforeach
                </div>

            </div>
        </div>
    </div>

    <div class="col-12 text-end">
        <button type="button" id="resetStrawberryBillFilters" class="btn btn-outline-danger">

            إلغاء البحث
            <i class="ps-1 bi bi-x-circle"></i>
        </button>
    </div>

</div>

<style>
    .strawberry-bill-filter-menu {
        max-height: 280px;
        overflow-y: auto;
    }

    .strawberry-bill-filter-options {
        max-height: 210px;
        overflow-y: auto;
    }

    .strawberry-bill-filter-options .form-check {
        padding: 5px 28px 5px 0;
    }

    .strawberry-bill-filter-options .form-check-input {
        float: right;
        margin-right: -1.5em;
        margin-left: 0;
    }

    .strawberry-bill-filter-options .form-check-label {
        display: block;
        cursor: pointer;
    }
</style>
