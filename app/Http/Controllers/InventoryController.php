<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Models\Item;
use App\Models\Trees;
use App\Services\EffectService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $rows = Inventory::with('item')
            ->where('user_id', $request->user()->id)
            ->where('quantity', '>', 0)
            ->get()
            ->map(fn ($r) => [
                'item_id' => $r->item_id,
                'name' => $r->item->name,
                'description' => $r->item->description,
                'effect_type' => $r->item->effect_type,
                'quantity' => $r->quantity,
            ]);

        return response()->json($rows->values());
    }

    public function use(Request $request, Item $item)
    {
        $data = $request->validate([
            'tree_id' => ['required', 'integer', 'exists:trees,id'],
        ]);

        return DB::transaction(function () use ($request, $item, $data) {
            $tree = Trees::whereKey($data['tree_id'])->lockForUpdate()->firstOrFail();

            // 403 si el árbol no es del usuario (reutiliza tu policy)
            $this->authorize('care', $tree);

            if ($tree->status !== 'ACTIVE') {
                return response()->json([
                    'error' => 'No se puede usar un ítem en un árbol con estado '.$tree->status.'.',
                    'status' => $tree->status,
                ], 409);
            }

            $inv = Inventory::where('user_id', $request->user()->id)
                ->where('item_id', $item->id)
                ->lockForUpdate()
                ->first();

            if (! $inv || $inv->quantity < 1) {
                return response()->json(['error' => 'No tienes unidades de este ítem.'], 409);
            }

            $inv->decrement('quantity');
            EffectService::apply($tree, $item); // si lanza excepción, todo se revierte

            return response()->json([
                'message' => 'Ítem usado con éxito',
                'quantity' => $inv->fresh()->quantity,
            ]);
        });
    }
}
