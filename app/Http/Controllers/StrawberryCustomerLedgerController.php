<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\StrawberryFinancialService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class StrawberryCustomerLedgerController extends Controller
{
    /**
     * Display the Strawberry purchases and payments of a specific customer.
     */
    public function purchases(
        Customer $customer,
        StrawberryFinancialService $financialService
    ) {
        $dates = $this->paginateLedgerDates($customer);

        $groupedPurchases = $this->fetchGroupedPurchases($customer, $dates);
        $groupedPayments = $this->fetchGroupedPayments($customer, $dates);

        $balances = $this->computeBalances(
            $customer,
            $dates->items(),
            $groupedPurchases,
            $groupedPayments,
            $financialService
        );

        return view('pages.strawberry.customers.purchases', compact(
            'customer',
            'dates',
            'groupedPurchases',
            'groupedPayments',
            'balances'
        ));
    }

    /**
     * Paginate unique dates from the customer's Strawberry purchase and payment ledger.
     */
    private function paginateLedgerDates(Customer $customer)
    {
        return DB::table(function ($query) use ($customer) {
            $query->selectRaw('DATE(date) as ledger_date')
                ->from('strawberry_customer_purchases')
                ->where('customer_id', $customer->id)
                ->union(
                    DB::table('strawberry_customer_payments')
                        ->selectRaw('DATE(date) as ledger_date')
                        ->where('customer_id', $customer->id)
                );
        }, 'ledger')
            ->groupBy('ledger_date')
            ->orderByDesc('ledger_date')
            ->paginate(5);
    }

    /**
     * Fetch Strawberry purchases grouped by date for the selected paginated dates.
     */
    private function fetchGroupedPurchases(Customer $customer, $dates)
    {
        $selectedDates = $dates->pluck('ledger_date');

        return $customer->strawberryPurchases()
            ->whereIn(DB::raw('DATE(date)'), $selectedDates)
            ->with([
                'customer',
                'truckFruit',
                'truckFruit.truck',
                'truckFruit.truck.truckFruits',
            ])
            ->orderByDesc('date')
            ->get()
            ->groupBy(fn($purchase) => $purchase->date->format('Y-m-d'));
    }

    /**
     * Fetch Strawberry payments grouped by date for the selected paginated dates.
     */
    private function fetchGroupedPayments(Customer $customer, $dates)
    {
        $selectedDates = $dates->pluck('ledger_date');

        return $customer->strawberryPayments()
            ->whereIn(DB::raw('DATE(date)'), $selectedDates)
            ->orderByDesc('date')
            ->get()
            ->groupBy(fn($payment) => $payment->date->format('Y-m-d'));
    }

    /**
     * Compute Strawberry balances for the selected ledger dates.
     *
     * The balance before the earliest selected date is calculated once.
     * The selected dates are then processed chronologically in memory.
     */
    private function computeBalances(
        Customer $customer,
        $ledgerDates,
        $groupedPurchases,
        $groupedPayments,
        StrawberryFinancialService $financialService
    ) {
        $balances = [];

        if (empty($ledgerDates)) {
            return $balances;
        }

        $sortedDates = collect($ledgerDates)
            ->sortBy('ledger_date')
            ->values();

        $earliestDate = Carbon::parse(
            $sortedDates->first()->ledger_date
        )->format('Y-m-d');

        /*
        |--------------------------------------------------------------------------
        | 1. Calculate the Strawberry balance before the earliest selected date
        |--------------------------------------------------------------------------
        */

        $previousTotals = $financialService->totalsByCustomer(
            [$customer->id],
            $earliestDate
        )->get($customer->id);

        // Strawberry balance starts at zero; customer.account is not included.
        $runningBalance = (float) $financialService->calculateBalance(
            $previousTotals->purchase_total ?? 0,
            $previousTotals->payment_total ?? 0,
            $previousTotals->discount_total ?? 0
        );

        /*
        |--------------------------------------------------------------------------
        | 2. Calculate each selected date chronologically
        |--------------------------------------------------------------------------
        */

        foreach ($sortedDates as $row) {
            $dateKey = Carbon::parse($row->ledger_date)->format('Y-m-d');
            $carbonDate = Carbon::parse($dateKey);

            $purchases = $groupedPurchases->get($dateKey, collect());
            $payments = $groupedPayments->get($dateKey, collect());

            // Preserve the integer balance before the current date.
            $remaining = (int) $runningBalance;

            $totalPurchases = $purchases->sum('computed_total');
            $paymentAmount = $payments->sum('amount');
            $discountAmount = $payments->sum('discount');

            $final = ($remaining + $totalPurchases)
                - ($paymentAmount + $discountAmount);

            $balances[$dateKey] = [
                'date' => $carbonDate,
                'remaining' => $remaining,
                'totalPurchases' => (int) $totalPurchases,
                'payment' => (int) $paymentAmount,
                'discount' => (float) $discountAmount,
                'final' => (int) $final,
            ];

            /*
             * Keep the running balance untruncated between dates.
             * This preserves the same historical balance calculation
             * used by the normal customer ledger.
             */
            $runningBalance += $totalPurchases
                - $paymentAmount
                - $discountAmount;
        }

        return $balances;
    }
}
