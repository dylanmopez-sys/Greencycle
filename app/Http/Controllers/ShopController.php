<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShopController extends Controller
{
    public function index()
    {
        return response()->json(Item::orderBy('price')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'item_id' => ['required', 'integer', 'exists:items,id'],
        ]);

        return DB::transaction(function () use ($request, $data) {
            // Bloquear la fila del usuario serializa sus compras: el 2.º clic espera
            // al 1.º y ya ve el saldo actualizado.
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $item = Item::findOrFail($data['item_id']);

            if ($user->coins < $item->price) {
                return response()->json([
                    'error' => 'No tienes monedas suficientes.',
                    'coins' => $user->coins,
                ], 409);
            }

            $user->coins -= $item->price;
            $user->save();

            $inv = Inventory::firstOrCreate(
                ['user_id' => $user->id, 'item_id' => $item->id],
                ['quantity' => 0]
            );
            $inv->increment('quantity');

            Purchase::create([
                'user_id' => $user->id,
                'item_id' => $item->id,
                'quantity' => 1,
                'price_paid' => $item->price,
            ]);

            return response()->json([
                'message' => 'Compra realizada con éxito',
                'coins' => $user->coins,
                'quantity' => $inv->fresh()->quantity,
            ], 201);
        });
    }
}
