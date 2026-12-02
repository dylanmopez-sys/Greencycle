<?php

namespace App\Services;

use App\Models\ActiveEffect;
use App\Models\Trees;

class CareService
{
    public const COOLDOWN_MINUTES = 60;

    public const ACCELERATED_COOLDOWN_MINUTES = 30;

    public const CARES_PER_LEVEL = 5;

    public const SPECIAL_CARES_PER_LEVEL = 3;

    public const MAX_LEVEL = 10;

    // Indica si el arbol tiene un efecto vigente del tipo indicado
    public static function hasActiveEffect(Trees $tree, string $type): bool
    {
        return ActiveEffect::where('tree_id', $tree->id)
            ->where('effect_type', $type)
            ->where('expires_at', '>', now())
            ->exists();
    }

    // Indica si el arbol puede recibir un cuidado en este momento
    public static function isReady(Trees $tree): bool
    {
        return $tree->status === 'ACTIVE'
            && (! $tree->next_care_at || now()->gte($tree->next_care_at));
    }

    // Aplica un cuidado (el arbol ya debe estar bloqueado y validado)
    public static function apply(Trees $tree): void
    {
        $required = self::hasActiveEffect($tree, 'SPECIAL_SEED')
            ? self::SPECIAL_CARES_PER_LEVEL
            : self::CARES_PER_LEVEL;

        $cooldown = self::hasActiveEffect($tree, 'ACCELERATOR')
            ? self::ACCELERATED_COOLDOWN_MINUTES
            : self::COOLDOWN_MINUTES;

        $tree->progress += 1;
        $tree->health = min(100, $tree->health + 20);

        if ($tree->progress >= $required) {
            $tree->level += 1;
            $tree->progress = 0;
        }

        if ($tree->level >= self::MAX_LEVEL) {
            $tree->level = self::MAX_LEVEL;
            $tree->status = 'MATURE';
        }

        $tree->last_cared_at = now();
        $tree->next_care_at = now()->addMinutes($cooldown);
        $tree->save();
    }
}
