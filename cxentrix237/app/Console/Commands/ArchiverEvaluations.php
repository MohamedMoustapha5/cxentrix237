<?php

namespace App\Console\Commands;

use App\Enums\StatutEvaluation;
use App\Models\Evaluation;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('cxentrix:archiver')]
#[Description('Archive les évaluations clôturées depuis plus de 24 mois (durée paramétrable)')]
class ArchiverEvaluations extends Command
{
    public function handle(): int
    {
        $mois = (int) config('cxentrix.evaluation.duree_archivage_mois');

        $archivees = Evaluation::query()
            ->where('statut', StatutEvaluation::Cloturee)
            ->whereDate('date_cloture', '<=', today()->subMonths($mois)->toDateString())
            ->update(['statut' => StatutEvaluation::Archivee, 'updated_at' => now()]);

        $this->info("{$archivees} évaluation(s) archivée(s) (clôturées depuis {$mois} mois ou plus).");

        return self::SUCCESS;
    }
}
