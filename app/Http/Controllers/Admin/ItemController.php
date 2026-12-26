<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ItemRequest;
use App\Models\Item;
use App\Models\ItemStack;
use App\Services\ReservationService;

class ItemController extends Controller
{
    public function store(ItemStack $itemStack, ItemRequest $request)
    {
        $this->authorize('create', Item::class);
        $data = $request->validated();
        $quantity = (int) ($data['quantity'] ?? 1);
        $isIntact = $request->has('is_intact');

        if ($quantity <= 1) {
            $itemStack->items()->create([
                'name' => $data['name'] ?? null,
                'notes' => $data['notes'] ?? null,
                'is_intact' => $isIntact,
            ]);

            return back()->with('success', [__('item.created')]);
        }

        // create multiple items at once, numbered consecutively, e.g. "Beamer 4", "Beamer 5", ...
        $baseName = trim($data['name'] ?? '') ?: $itemStack->name;
        $start = $itemStack->items()->count() + 1;

        \DB::transaction(function () use ($itemStack, $quantity, $baseName, $start, $data, $isIntact) {
            for ($i = 0; $i < $quantity; $i++) {
                $itemStack->items()->create([
                    'name' => $baseName . ' ' . ($start + $i),
                    'notes' => $data['notes'] ?? null,
                    'is_intact' => $isIntact,
                ]);
            }
        });

        return back()->with('success', [__('item.created-multiple', ['count' => $quantity])]);
    }

    public function show(ItemStack $itemStack, Item $item)
    {
        $this->authorize('view', $item);

        if (request()->expectsJson()) {
            return response()->json([
                'data' => $item
            ]);
        }

        return $item;
    }

    public function showReservationByItemId(Item $item, ReservationService $reservationService)
    {
        $reservation = $reservationService->reservationByItem($item);
        abort_if($reservation === null, 404);

        return redirect(route('reservations.collect', ['reservation' => $reservation]));
    }

    public function update(ItemRequest $request, ItemStack $itemStack, Item $item)
    {
        $this->authorize('update', $item);
        $data = $request->validated();
        $data['is_intact'] = $request->has('is_intact');

        $item->update([
            'name' => $data['name'] ?? $item->name,
            'notes' => $data['notes'] ?? $item->notes,
            'is_intact' => $data['is_intact'],
        ]);

        return back();
    }

    public function destroy(ItemStack $itemStack, Item $item)
    {
        $this->authorize('delete', $item);

        $item->delete();

        return back();
    }
}
