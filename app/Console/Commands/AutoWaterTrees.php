<?php

namespace App\Console\Commands;

use App\Models\ActiveEffect;
use App\Models\Trees;
use App\Services\CareService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AutoWaterTrees extends Command
{
    protected $signature = 'trees:auto-water';

    protected $description = 'Aplica cuidados automáticos a los árboles con riego automático vigente';

    // Cuida los arboles con riego vigente cuyo cooldown ya termino
    public function handle(): int
    {
        $treeIds = ActiveEffect::where('effect_type', 'AUTO_WATER')
            ->where('expires_at', '>', now())
            ->pluck('tree_id')
            ->unique();

        $cared = 0;

        foreach ($treeIds as $treeId) {
            DB::transaction(function () use ($treeId, &$cared) {
                $tree = Trees::whereKey($treeId)->lockForUpdate()->first();

                if ($tree && CareService::isReady($tree)) {
                    CareService::apply($tree);
                    $cared++;
                }
            });
        }

        $this->info("Cuidados automáticos aplicados: {$cared}");

        return self::SUCCESS;
    }
}
