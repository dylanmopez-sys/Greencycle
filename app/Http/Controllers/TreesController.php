<?php

namespace App\Http\Controllers;

use App\Models\ActiveEffect;
use App\Models\Trees;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TreesController extends Controller
{
    // Plantar un arbol
    public function create(Request $request)
    {
        $tree = new Trees();
        $request->validate([
            'seed_id' => ['required', 'integer', 'exists:seeds,id'],
        ]);

        $tree->user_id = $request->user()->id;
        $tree->seed_id = $request->seed_id;
        $tree->level = 0;
        $tree->health = 100;
        $tree->progress = 0;
        $tree->status = 'ACTIVE';
        $tree->next_care_at = null;

        $tree->save();

        return response()->json($tree, 201);
    }

    // Listar los arboles del usuario
    public function index(Request $request)
    {
        $trees = Trees::where('user_id', $request->user()->id)->get();

        return response()->json($trees);
    }

    // Consultar un arbol
    public function show(Request $request, $id)
    {
        $tree = Trees::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$tree) {
            return response()->json([], 404);
        }

        return response()->json($tree);
    }

    // Aplicar un cuidado
    public function care(Request $request, Trees $tree)
    {
        $this->authorize('care', $tree);

        return DB::transaction(function () use ($tree) {
            $tree = Trees::whereKey($tree->id)->lockForUpdate()->firstOrFail();

            if ($tree->status !== 'ACTIVE') {
                return response()->json([
                    'error' => 'El árbol no puede recibir cuidados porque su estado es ' . $tree->status . '.',
                    'status' => $tree->status,
                ], 409);
            }

            if ($tree->next_care_at && now()->lt($tree->next_care_at)) {
                return response()->json([
                    'error' => 'El árbol se encuentra en período de enfriamiento.',
                    'next_care_at' => $tree->next_care_at,
                ], 409);
            }

            $tree->progress += 1;
            $tree->health = min(100, $tree->health + 20);

            if ($tree->progress >= 5) {
                $tree->level += 1;
                $tree->progress = 0;
            }

            if ($tree->level >= 10) {
                $tree->level = 10;
                $tree->status = 'MATURE';
            }

            $tree->last_cared_at = now();
            $tree->next_care_at = now()->addMinutes(60);
            $tree->save();

            return response()->json([
                'message' => 'Cuidado aplicado con éxito',
                'tree' => [
                    'id' => $tree->id,
                    'level' => $tree->level,
                    'health' => $tree->health,
                    'progress' => $tree->progress,
                    'status' => $tree->status,
                    'next_care_at' => $tree->next_care_at,
                ],
            ], 200);
        });
    }

    // Cosechar un arbol maduro
    public function harvest(Request $request, Trees $tree)
    {
        $this->authorize('harvest', $tree);

        return DB::transaction(function () use ($tree) {
            $tree = Trees::whereKey($tree->id)->lockForUpdate()->firstOrFail();

            if ($tree->status !== 'MATURE') {
                return response()->json([
                    'error' => 'Solo se puede cosechar un árbol en estado MATURE.',
                    'status' => $tree->status,
                ], 409);
            }

            $special = ActiveEffect::where('tree_id', $tree->id)
                ->where('effect_type', 'SPECIAL_SEED')
                ->exists();
            $reward = $special ? 7 : 10;

            $user = User::whereKey($tree->user_id)->lockForUpdate()->firstOrFail();
            $user->coins += $reward;
            $user->save();

            $tree->status = 'HARVESTED';
            $tree->harvested_at = now();
            $tree->save();

            return response()->json([
                'message' => 'Cosecha realizada con éxito',
                'reward' => $reward,
                'coins' => $user->coins,
                'tree' => [
                    'id' => $tree->id,
                    'status' => $tree->status,
                    'harvested_at' => $tree->harvested_at,
                ],
            ], 200);
        });
    }
}
