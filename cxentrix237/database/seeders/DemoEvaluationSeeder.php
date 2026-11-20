<?php

namespace Database\Seeders;

use App\Enums\Priorite;
use App\Enums\StatutAction;
use App\Enums\StatutEvaluation;
use App\Models\ActionCorrective;
use App\Models\Evaluation;
use App\Models\Indicateur;
use App\Models\Mesure;
use App\Models\Periode;
use App\Models\ReponseClient;
use App\Models\Site;
use App\Models\Utilisateur;
use App\Services\CalculEvaluationService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Évaluation de démonstration du salon VIP DOUALAIR pour octobre 2026, dont les résultats
 * ont été calculés à la main (recette R1) :
 *
 * D1 = 83,74 · D2 = 78,18 · D3 = 91,67 · D4 = 50,00 · D5 = 60,00 → score global 74,81 (Conforme).
 *
 * Les 50 réponses QR retenues donnent CSAT = 70 %, NPS = +30, CES = 70 % (recette R2).
 * Une réponse écartée et une réponse de novembre sont volontairement ignorées par le calcul.
 */
class DemoEvaluationSeeder extends Seeder
{
    public const MOIS = 10;

    public const ANNEE = 2026;

    /**
     * Saisies du consultant : [code => [valeur, note, non applicable]].
     *
     * @var array<string, array{0: ?float, 1: ?int, 2: bool}>
     */
    public const MESURES = [
        'AV-D1-01' => [2.5, null, false],
        'AV-D1-02' => [92, null, false],
        'AV-D1-03' => [100, null, false],
        'AV-D1-04' => [90, null, false],
        'AV-D1-05' => [45, null, false],
        'AV-D2-04' => [4, null, false],
        'AV-D3-01' => [null, 3, false],
        'AV-D3-02' => [null, 4, false],
        'AV-D3-03' => [98, null, false],
        'AV-D3-04' => [null, null, true],
        'AV-D4-01' => [null, 2, false],
        'AV-D4-02' => [null, 3, false],
        'AV-D4-03' => [null, 1, false],
    ];

    /**
     * Répartition des 50 réponses : [note => nombre de réponses].
     *
     * @var array<string, array<int, int>>
     */
    public const REPARTITION_REPONSES = [
        'csat' => [5 => 20, 4 => 15, 3 => 8, 2 => 5, 1 => 2],
        'nps' => [10 => 15, 9 => 10, 8 => 10, 7 => 5, 6 => 5, 3 => 5],
        'ces' => [7 => 12, 6 => 13, 5 => 10, 4 => 8, 2 => 7],
    ];

    /**
     * Commentaires d'octobre, sur la réponse d'indice donné (promoteurs, passif, détracteur).
     *
     * @var array<int, string>
     */
    public const COMMENTAIRES = [
        0 => 'Accueil chaleureux, personnel très professionnel. Le Wi-Fi a bien fonctionné.',
        5 => 'Buffet bien garni et espace propre. Parfait avant un long vol.',
        30 => 'Salon agréable mais un peu bruyant aux heures de pointe.',
        46 => 'Nous n’avons pas été informés du retard du vol, il a fallu demander.',
    ];

    public function run(CalculEvaluationService $calcul): void
    {
        $site = Site::with('pointsContact')->where('nom_site', 'Salon VIP DOUALAIR')->firstOrFail();
        $periode = Periode::where(['mois' => self::MOIS, 'annee' => self::ANNEE])->firstOrFail();
        $consultant = Utilisateur::where('email', 'consultant@cxentrix237.test')->firstOrFail();
        $responsable = Utilisateur::where('email', 'responsable@doualair.test')->firstOrFail();

        $this->creerReponses($site, $periode, $consultant);
        $this->completerCommentaires($site, $periode);

        $evaluation = Evaluation::firstOrCreate(
            ['id_site' => $site->id_site, 'id_periode' => $periode->id_periode],
            ['statut' => StatutEvaluation::Ouverte, 'date_ouverture' => $periode->debut(), 'id_utilisateur' => $consultant->id_utilisateur],
        );

        if ($evaluation->statut->estFigee()) {
            return;
        }

        $this->saisirMesures($evaluation, $consultant);
        $this->creerActions($evaluation, $consultant, $responsable);

        $calcul->calculer($evaluation);
    }

    private function saisirMesures(Evaluation $evaluation, Utilisateur $consultant): void
    {
        $indicateurs = Indicateur::whereIn('code', array_keys(self::MESURES))->pluck('id_indicateur', 'code');

        Mesure::upsert(
            collect(self::MESURES)->map(fn (array $mesure, string $code): array => [
                'id_evaluation' => $evaluation->id_evaluation,
                'id_indicateur' => $indicateurs[$code],
                'valeur' => $mesure[0],
                'note' => $mesure[1],
                'non_applicable' => $mesure[2],
                'date_saisie' => now(),
                'id_saisi_par' => $consultant->id_utilisateur,
            ])->values()->all(),
            ['id_evaluation', 'id_indicateur'],
            ['valeur', 'note', 'non_applicable', 'date_saisie', 'id_saisi_par'],
        );
    }

    /**
     * 50 réponses réparties sur le mois et les deux points de contact, plus deux réponses
     * qui ne doivent pas compter : une écartée (abusive) et une hors période.
     */
    private function creerReponses(Site $site, Periode $periode, Utilisateur $consultant): void
    {
        $points = $site->pointsContact->pluck('id_point');
        $dejaCreees = ReponseClient::whereIn('id_point', $points)
            ->whereBetween('date_reponse', [$periode->debut(), $periode->fin()->addMonth()])
            ->exists();

        if ($dejaCreees) {
            return;
        }

        $series = collect(self::REPARTITION_REPONSES)->map(
            fn (array $repartition): array => collect($repartition)->flatMap(fn (int $nombre, int $note): array => array_fill(0, $nombre, $note))->all()
        );

        foreach (range(0, 49) as $i) {
            ReponseClient::create([
                'csat' => $series['csat'][$i],
                'nps' => $series['nps'][$i],
                'ces' => $series['ces'][$i],
                'consentement' => false,
                'date_reponse' => $periode->debut()->addDays($i % 28)->setTime(9 + $i % 10, $i),
                'id_point' => $points[$i % $points->count()],
            ]);
        }

        $abusive = ReponseClient::create([
            'csat' => 1, 'nps' => 0, 'ces' => 1, 'commentaire' => 'Réponse en double',
            'date_reponse' => $periode->debut()->addDays(3)->setTime(9, 1), 'id_point' => $points[0],
        ]);
        $abusive->forceFill([
            'ecartee' => true, 'motif_ecart' => 'Doublon rapproché', 'date_ecart' => now(), 'id_ecartee_par' => $consultant->id_utilisateur,
        ])->save();

        ReponseClient::create([
            'csat' => 1, 'nps' => 0, 'ces' => 1,
            'date_reponse' => $periode->fin()->addDays(2), 'id_point' => $points[0],
        ]);
    }

    /**
     * Ajoute les commentaires de démonstration aux réponses retenues d'octobre, dans l'ordre de
     * création, sans écraser un commentaire existant (base déjà remplie avant l'étape 7).
     */
    private function completerCommentaires(Site $site, Periode $periode): void
    {
        $reponses = ReponseClient::retenues()
            ->whereIn('id_point', $site->pointsContact->pluck('id_point'))
            ->whereBetween('date_reponse', [$periode->debut(), $periode->fin()])
            ->orderBy('id_reponse')
            ->get();

        foreach (self::COMMENTAIRES as $indice => $texte) {
            $reponse = $reponses->get($indice);

            if ($reponse !== null && $reponse->commentaire === null) {
                $reponse->update(['commentaire' => $texte]);
            }
        }
    }

    /**
     * Échéances d'octobre : 5 échues (hors annulée), dont 3 vérifiées dans les délais → D5 = 60 %.
     */
    private function creerActions(Evaluation $evaluation, Utilisateur $consultant, Utilisateur $responsable): void
    {
        if ($evaluation->actionsCorrectives()->exists()) {
            return;
        }

        $jour = fn (int $mois, int $jour): CarbonImmutable => CarbonImmutable::create(self::ANNEE, $mois, $jour);

        $actions = [
            ['Réapprovisionner le buffet toutes les 30 minutes', Priorite::Haute, $jour(10, 10), StatutAction::Verifiee, $jour(10, 8)],
            ['Afficher les horaires d\'embarquement à l\'accueil', Priorite::Moyenne, $jour(10, 15), StatutAction::Verifiee, $jour(10, 15)],
            ['Former l\'équipe à la salutation personnalisée', Priorite::Moyenne, $jour(10, 20), StatutAction::Verifiee, $jour(10, 18)],
            ['Remplacer les prises électriques défectueuses', Priorite::Haute, $jour(10, 12), StatutAction::Verifiee, $jour(10, 25)],
            ['Mettre en place un registre des réclamations', Priorite::Basse, $jour(10, 25), StatutAction::EnRetard, null],
            ['Installer une borne de recharge supplémentaire', Priorite::Basse, $jour(10, 28), StatutAction::Annulee, null],
            ['Réduire le délai de prise en charge à 2 minutes', Priorite::Haute, $jour(11, 30), StatutAction::AFaire, null],
        ];

        foreach ($actions as [$description, $priorite, $echeance, $statut, $cloture]) {
            ActionCorrective::create([
                'description' => $description,
                'priorite' => $priorite,
                'echeance' => $echeance,
                'statut' => $statut,
                'date_cloture' => $cloture,
                'id_evaluation' => $evaluation->id_evaluation,
                'id_responsable' => $responsable->id_utilisateur,
                'id_createur' => $consultant->id_utilisateur,
            ]);
        }
    }
}
