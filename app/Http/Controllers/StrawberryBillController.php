<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStrawberryBillRequest;
use App\Http\Requests\UpdateStrawberryBillRequest;
use App\Models\Client;
use App\Models\StrawberryBill;
use App\Models\StrawberryTruck;
use App\Models\StrawberryTruckFruit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StrawberryBillController extends Controller
{
    /**
     * Display all strawberry bills grouped by client.
     */
    public function index()
    {
        $bills = StrawberryBill::with([
            'strawberryTruck',
            'strawberryTruck.truckFruits.client',
        ])
            ->orderByDesc('billing_date')
            ->get();

        $truckFruits = $bills->flatMap(
            fn($bill) => $bill->strawberryTruck?->truckFruits ?? collect()
        );

        $clients = $truckFruits
            ->pluck('client')
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();

        $fruitTypes = $truckFruits
            ->pluck('fruit_type')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $groupedBills = $clients->map(function ($client) use ($bills) {
            $clientBills = $bills
                ->filter(function ($bill) use ($client) {
                    return $bill->strawberryTruck?->truckFruits
                        ->contains(
                            fn($truckFruit) =>
                            (int) $truckFruit->client_id === (int) $client->id
                        );
                })
                ->values();

            $clientBills->each(function ($bill) {
                $bill->setAttribute('index_bill_price', (float) $bill->bill_price);
            });

            return [
                'client' => $client,
                'bills' => $clientBills,
            ];
        });

        // Bills that contain strawberry purchases without an assigned client.
        $unassignedBills = $bills
            ->filter(function ($bill) {
                return $bill->strawberryTruck?->truckFruits
                    ->contains(fn($truckFruit) => is_null($truckFruit->client_id));
            })
            ->values();

        $unassignedBills->each(function ($bill) {
            $bill->setAttribute('index_bill_price', (float) $bill->bill_price);
        });

        if ($unassignedBills->isNotEmpty()) {
            $groupedBills->push([
                'client' => null,
                'bills' => $unassignedBills,
            ]);
        }

        $clientOptions = $clients;

        return view('pages.strawberry.bills.index', compact(
            'groupedBills',
            'clientOptions',
            'fruitTypes'
        ));
    }

    /**
     * There is no standalone bill creation page.
     */
    public function create()
    {
        return redirect()->route('strawberry-trucks.index');
    }

    /**
     * Store a new strawberry bill.
     */
    public function store(StoreStrawberryBillRequest $request)
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated) {
            $truck = StrawberryTruck::whereKey(
                $validated['strawberry_truck_id']
            )
                ->lockForUpdate()
                ->firstOrFail();

            $truck->load('truckFruits.customerPurchases');

            if ($truck->strawberryBill()->exists()) {
                throw ValidationException::withMessages([
                    'strawberry_truck_id' => 'تم صرف فاتورة لهذه العربة بالفعل.',
                ]);
            }

            if (
                (int) $truck->number_of_bought_boxes
                !== (int) $truck->total_boxes
            ) {
                throw ValidationException::withMessages([
                    'strawberry_truck_id' => 'لا يمكن صرف الفاتورة قبل اكتمال مشتروات العربة.',
                ]);
            }

            $bill = StrawberryBill::create([
                'billing_date' => $validated['billing_date'],
                'percentage' => $validated['percentage'],
                'expenses' => $validated['expenses'] ?? null,
                'grand_total' => $validated['grand_total'],
                'strawberry_truck_id' => $truck->id,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $group) {
                foreach ($group as $item) {
                    $bill->items()->create([
                        'box_class' => $item['box_class'],
                        'price' => $item['price'],
                        'total_boxes' => $item['total_boxes'],
                        'total_weight' => $item['total_weight'] ?? 0,
                        'total_amount' => $item['total_amount'],
                    ]);
                }
            }
        });

        return response()->json([
            'message' => 'تم صرف الفاتورة بنجاح',
            'redirect_url' => route('strawberry-trucks.show', $validated['strawberry_truck_id']),
        ]);
    }

    /**
     * Display a strawberry bill.
     */
    public function show(StrawberryBill $strawberryBill)
    {
        $strawberryBill->load([
            'strawberryTruck',
            'strawberryTruck.truckFruits.client',
            'items',
        ]);

        return view('pages.strawberry.bills.show', [
            'bill' => $strawberryBill,
        ]);
    }

    /**
     * Show the edit page.
     */
    public function edit(StrawberryBill $strawberryBill)
    {
        $strawberryBill->load([
            'strawberryTruck',
            'strawberryTruck.truckFruits.client',
            'items',
        ]);

        return view('pages.strawberry.bills.edit', [
            'bill' => $strawberryBill,
        ]);
    }

    /**
     * Update a strawberry bill and synchronize its items.
     */
    public function update(
        UpdateStrawberryBillRequest $request,
        StrawberryBill $strawberryBill
    ) {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $strawberryBill) {
            $submittedItems = collect($validated['items']);

            $submittedIds = $submittedItems
                ->pluck('id')
                ->filter()
                ->values();

            $existingIds = $strawberryBill->items()
                ->whereIn('id', $submittedIds)
                ->pluck('id');

            if ($existingIds->count() !== $submittedIds->count()) {
                throw ValidationException::withMessages([
                    'items' => 'بعض بنود الفاتورة غير صحيحة.',
                ]);
            }

            $strawberryBill->update([
                'billing_date' => $validated['billing_date'],
                'percentage' => $validated['percentage'],
                'expenses' => $validated['expenses'] ?? null,
                'grand_total' => $validated['grand_total'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $strawberryBill->items()
                ->whereNotIn('id', $submittedIds)
                ->delete();

            foreach ($submittedItems as $item) {
                $strawberryBill->items()->updateOrCreate(
                    ['id' => $item['id'] ?? null],
                    [
                        'box_class' => $item['box_class'],
                        'price' => $item['price'],
                        'total_boxes' => $item['total_boxes'],
                        'total_weight' => $item['total_weight'] ?? 0,
                        'total_amount' => $item['total_amount'],
                    ]
                );
            }
        });

        return response()->json([
            'message' => 'تم تحديث الفاتورة بنجاح',
            'redirect_url' => route(
                'strawberry-bills.show',
                $strawberryBill->id
            ),
        ]);
    }

    /**
     * Delete a strawberry bill.
     */
    public function destroy(StrawberryBill $strawberryBill)
    {
        $strawberryBill->delete();

        return redirect()
            ->back()
            ->with('success', 'تم حذف الفاتورة بنجاح');
    }
}
