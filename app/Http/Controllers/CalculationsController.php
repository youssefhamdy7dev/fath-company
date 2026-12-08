<?php

namespace App\Http\Controllers;

use App\Models\Fruit;
use App\Models\Truck;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalculationsController extends Controller
{
    private const PER_PAGE = 25;

    /**
     * Display the truck calculations page.
     */
    public function index(): View
    {
        $fruits = Fruit::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('pages.calculations.trucks', compact('fruits'));
    }

    /**
     * Retrieve filtered trucks and their raw purchase data.
     *
     * This endpoint is read-only.
     * All calculations are performed by the frontend.
     */
    public function data(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'start_date' => ['nullable', 'date'],

            'end_date' => [
                'nullable',
                'date',
                function ($attribute, $value, $fail) use ($request) {
                    if (
                        $value &&
                        $request->filled('start_date') &&
                        $value < $request->input('start_date')
                    ) {
                        $fail('تاريخ النهاية يجب أن يكون بعد أو يساوي تاريخ البداية.');
                    }
                },
            ],

            'fruit_ids' => ['sometimes', 'array'],
            'fruit_ids.*' => [
                'integer',
                'distinct',
                'exists:fruits,id',
            ],
        ]);

        $query = Truck::query()
            ->select([
                'id',
                'date',
                'driver_id',
            ])
            ->with([
                'driver:id,name',

                'truckFruits' => function ($query) {
                    $query->select([
                        'truck_fruit.id',
                        'truck_fruit.truck_id',
                        'truck_fruit.fruit_id',
                        'truck_fruit.number_of_boxes',
                        'truck_fruit.unified_weight',
                        'truck_fruit.unified_unit_price',
                        'truck_fruit.unified_box_price',
                    ]);
                },

                'truckFruits.fruit:id,name',

                'truckFruits.customerPurchases' => function ($query) {
                    $query->select([
                        'id',
                        'truck_fruit_id',
                        'number_of_boxes',
                        'total_weight',
                        'unique_unit_price',
                        'unique_box_price',
                        'box_class',
                    ])->orderBy('id');
                },
            ]);

        if (!empty($filters['start_date'])) {
            $query->where('date', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->where('date', '<=', $filters['end_date']);
        }

        if (!empty($filters['fruit_ids'])) {
            $fruitIds = $filters['fruit_ids'];

            $query->whereHas('truckFruits', function (Builder $fruitQuery) use ($fruitIds) {
                $fruitQuery->whereIn('fruit_id', $fruitIds);
            });
        }

        $paginator = $query
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->cursorPaginate(self::PER_PAGE);

        $trucks = $paginator->getCollection()
            ->map(function (Truck $truck) {
                return [
                    'id' => $truck->id,
                    'show_url' => route('trucks.show', $truck->id),
                    'date' => $truck->date->format('Y-m-d'),
                    'driver' => $truck->driver?->name,

                    'fruits' => $truck->truckFruits->map(function ($truckFruit) {
                        return [
                            'name' => $truckFruit->fruit?->name,
                            'number_of_boxes' => $truckFruit->number_of_boxes,
                            'unified_weight' => $truckFruit->unified_weight,
                            'unified_unit_price' => $truckFruit->unified_unit_price,
                            'unified_box_price' => $truckFruit->unified_box_price,

                            'purchases' => $truckFruit->customerPurchases
                                ->map(function ($purchase) {
                                    return [
                                        'number_of_boxes' => $purchase->number_of_boxes,

                                        // Return the original database value.
                                        // Do not trigger the total_weight accessor.
                                        'total_weight' => $purchase->getRawOriginal('total_weight'),

                                        'unique_unit_price' => $purchase->unique_unit_price,
                                        'unique_box_price' => $purchase->unique_box_price,
                                        'box_class' => $purchase->box_class,
                                    ];
                                })
                                ->values(),
                        ];
                    })->values(),
                ];
            })
            ->values();

        return response()->json([
            'data' => $trucks,
            'next_cursor' => $paginator->nextCursor()?->encode(),
            'has_more' => $paginator->hasMorePages(),
        ]);
    }
}
