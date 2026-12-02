<?php

namespace App\Services;

use App\Models\ActiveEffect;
use App\Models\Item;
use App\Models\Trees;
use Illuminate\Http\Exceptions\HttpResponseException;

class EffectService
{
    // Activa el efecto de un item sobre un arbol
    public static function apply(Trees $tree, Item $item): ActiveEffect
    {
        if (CareService::hasActiveEffect($tree, $item->effect_type)) {
            throw new HttpResponseException(response()->json([
                'error' => 'Este efecto ya está activo en el árbol.',
                'effect_type' => $item->effect_type,
            ], 409));
        }

        // La semilla especial no vence: se guarda con una fecha lejana
        $expiresAt = ($item->effect_type !== 'SPECIAL_SEED' && $item->duration_minutes)
            ? now()->addMinutes($item->duration_minutes)
            : now()->addYears(10);

        return ActiveEffect::create([
            'user_id' => $tree->user_id,
            'tree_id' => $tree->id,
            'item_id' => $item->id,
            'effect_type' => $item->effect_type,
            'started_at' => now(),
            'expires_at' => $expiresAt,
        ]);
    }
}
