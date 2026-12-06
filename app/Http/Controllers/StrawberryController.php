<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\StrawberryFinancialService;
use App\Support\CustomerLocations;

class StrawberryController extends Controller
{
    public function index()
    {
        return view('pages.strawberry.home');
    }

    /**
     * Display customers who have Strawberry purchases.
     */
    public function strawberryIndex()
    {
        $locations = CustomerLocations::all();
        $places = CustomerLocations::places();

        /*
    |--------------------------------------------------------------------------
    | 1. Fetch customers who have Strawberry purchases
    |--------------------------------------------------------------------------
    */

        $customers = Customer::query()
            ->select([
                'id',
                'name',
                'phone',
                'location',
            ])
            ->whereNotIn('name', ['نقدية', 'المحل'])
            ->whereHas('strawberryPurchases')
            ->orderByRaw(
                "FIELD(location, '" . implode("','", $locations) . "')"
            )
            ->orderBy('name')
            ->get();

        /*
    |--------------------------------------------------------------------------
    | 2. Aggregate Strawberry financial totals for all customers
    |--------------------------------------------------------------------------
    */

        $customerIds = $customers->pluck('id')->all();

        $financialService = app(StrawberryFinancialService::class);

        $financialTotals = $financialService->totalsByCustomer($customerIds);

        /*
    |--------------------------------------------------------------------------
    | 3. Calculate Strawberry balances in memory
    |--------------------------------------------------------------------------
    */

        $balancesByCustomer = collect();

        foreach ($customers as $customer) {
            $totals = $financialTotals->get($customer->id);

            // Strawberry balance starts at zero; do not include customer.account.
            $balance = $financialService->calculateBalance(
                $totals->purchase_total ?? 0,
                $totals->payment_total ?? 0,
                $totals->discount_total ?? 0
            );

            $balancesByCustomer->put($customer->id, $balance);
        }

        return view('pages.strawberry.customers', compact(
            'customers',
            'locations',
            'places',
            'balancesByCustomer',
        ));
    }
}
