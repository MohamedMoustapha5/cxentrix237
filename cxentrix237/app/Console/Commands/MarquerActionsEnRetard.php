<?php

namespace App\Console\Commands;

use App\Services\PlanActionService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('cxentrix:actions-en-retard')]
#[Description('Passe « En retard » les actions non réalisées dont l’échéance est dépassée (UC10, tâche quotidienne)')]
class MarquerActionsEnRetard extends Command
{
    public function handle(PlanActionService $planAction): int
    {
        $nombre = $planAction->marquerEnRetard();

        $this->info("{$nombre} action(s) passée(s) « En retard ».");

        return self::SUCCESS;
    }
}
