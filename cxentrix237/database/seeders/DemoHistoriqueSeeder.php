<?php

namespace Database\Seeders;

use App\Enums\Priorite;
use App\Enums\StatutAction;
use App\Enums\StatutEvaluation;
use App\Enums\TypeObservation;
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
 * Historique de démonstration du salon VIP DOUALAIR : juillet, août et septembre 2026,
 * évaluations clôturées, pour les tableaux de bord et la recette R5 (comparaisons sur 3 mois).
 *
 * Juillet, calculé à la main :
 * D1 = 75,18 · D2 = 66,04 · D3 = 74,49 · D4 = 41,67 · D5 = 50,00 → score global 63,54.
 */
class DemoHistoriqueSeeder extends Seeder
{
    public const ANNEE = 2026;

    /**
     * Saisies du consultant par mois : [code => [valeur, note]].
     *
     * @var array<int, array<string, array{0: ?float, 1: ?int}>>
     */
    public const MESURES = [
        7 => [
            'AV-D1-01' => [4, null], 'AV-D1-02' => [90, null], 'AV-D1-03' => [100, null], 'AV-D1-04' => [85, null], 'AV-D1-05' => [40, null],
            'AV-D2-04' => [5, null],
            'AV-D3-01' => [null, 3], 'AV-D3-02' => [null, 3], 'AV-D3-03' => [96, null], 'AV-D3-04' => [null, 2],
            'AV-D4-01' => [null, 2], 'AV-D4-02' => [null, 2], 'AV-D4-03' => [null, 1],
        ],
        8 => [
            'AV-D1-01' => [3.5, null], 'AV-D1-02' => [92, null], 'AV-D1-03' => [100, null], 'AV-D1-04' => [88, null], 'AV-D1-05' => [55, null],
            'AV-D2-04' => [4, null],
            'AV-D3-01' => [null, 3], 'AV-D3-02' => [null, 4], 'AV-D3-03' => [97, null], 'AV-D3-04' => [null, 3],
            'AV-D4-01' => [null, 2], 'AV-D4-02' => [null, 3], 'AV-D4-03' => [null, 1],
        ],
        9 => [
            'AV-D1-01' => [3, null], 'AV-D1-02' => [93, null], 'AV-D1-03' => [100, null], 'AV-D1-04' => [90, null], 'AV-D1-05' => [50, null],
            'AV-D2-04' => [4.5, null],
            'AV-D3-01' => [null, 3], 'AV-D3-02' => [null, 4], 'AV-D3-03' => [98, null], 'AV-D3-04' => [null, 3],
            'AV-D4-01' => [null, 2], 'AV-D4-02' => [null, 3], 'AV-D4-03' => [null, 1],
        ],
    ];

    /**
     * 40 réponses QR par mois : [note => nombre de réponses].
     * Juillet : CSAT 60 %, NPS +10, CES 60 %.
     *
     * @var array<int, array<string, array<int, int>>>
     */
    public const REPONSES = [
        7 => ['csat' => [5 => 10, 4 => 14, 3 => 8, 2 => 5, 1 => 3], 'nps' => [10 => 8, 9 => 6, 8 => 10, 7 => 6, 6 => 4, 4 => 4, 2 => 2], 'ces' => [7 => 8, 6 => 10, 5 => 6, 4 => 8, 3 => 5, 1 => 3]],
        8 => ['csat' => [5 => 12, 4 => 14, 3 => 7, 2 => 4, 1 => 3], 'nps' => [10 => 9, 9 => 7, 8 => 9, 7 => 6, 6 => 4, 5 => 3, 3 => 2], 'ces' => [7 => 9, 6 => 10, 5 => 7, 4 => 7, 3 => 4, 2 => 3]],
        9 => ['csat' => [5 => 13, 4 => 14, 3 => 7, 2 => 4, 1 => 2], 'nps' => [10 => 10, 9 => 8, 8 => 8, 7 => 5, 6 => 4, 4 => 3, 2 => 2], 'ces' => [7 => 10, 6 => 10, 5 => 7, 4 => 7, 3 => 4, 1 => 2]],
    ];

    /**
     * Commentaires par mois, sur la réponse d'indice donné (0 : promoteur, 20 : passif, 36 : détracteur).
     *
     * @var array<int, array<int, string>>
     */
    public const COMMENTAIRES = [
        7 => [0 => 'Personnel souriant et disponible, salon très propre.', 20 => 'Bon accueil, mais le buffet était vide en fin de matinée.', 36 => 'Plus de 5 minutes d’attente à l’entrée, personne pour nous accueillir.'],
        8 => [0 => 'Wi-Fi rapide et fauteuils confortables, merci à l’équipe.', 20 => 'Salon agréable mais bruyant aux heures de pointe.', 36 => 'Aucune information sur le retard de notre vol.'],
        9 => [0 => 'Accueil personnalisé : on m’a appelé par mon nom !', 20 => 'Correct, mais toutes les prises électriques ne fonctionnent pas.', 36 => 'Buffet peu varié et tables pas débarrassées.'],
    ];

    /**
     * Actions échues dans le mois : [description, priorité, jour d'échéance, date de vérification].
     * Juillet et août : 2 sur 4 dans les délais (D5 = 50) ; septembre : 3 sur 4 (D5 = 75).
     *
     * @var array<int, list<array{0: string, 1: Priorite, 2: int, 3: string}>>
     */
    public const ACTIONS = [
        7 => [
            ['Mettre à jour la check-list d’ouverture du salon', Priorite::Moyenne, 10, '2026-07-09'],
            ['Afficher le numéro du service client à l’accueil', Priorite::Basse, 15, '2026-07-15'],
            ['Former deux agents à la gestion des réclamations', Priorite::Haute, 20, '2026-07-28'],
            ['Réparer la climatisation de la zone détente', Priorite::Haute, 25, '2026-08-05'],
        ],
        8 => [
            ['Renforcer le nettoyage des sanitaires (passage toutes les heures)', Priorite::Haute, 8, '2026-08-07'],
            ['Installer un écran d’affichage des vols', Priorite::Moyenne, 14, '2026-08-20'],
            ['Créer un registre des réclamations', Priorite::Moyenne, 20, '2026-08-19'],
            ['Réapprovisionner le buffet toutes les 45 minutes', Priorite::Moyenne, 28, '2026-09-03'],
        ],
        9 => [
            ['Faire un briefing quotidien de l’équipe à 6 h', Priorite::Basse, 5, '2026-09-05'],
            ['Utiliser le nom du passager à l’accueil', Priorite::Moyenne, 12, '2026-09-10'],
            ['Vérifier les prises électriques chaque semaine', Priorite::Basse, 19, '2026-09-25'],
            ['Afficher les horaires d’embarquement en temps réel', Priorite::Haute, 26, '2026-09-24'],
        ],
    ];

    /**
     * @var array<int, list<array{0: TypeObservation, 1: string, 2: string}>>
     */
    public const OBSERVATIONS = [
        7 => [[TypeObservation::Constat, 'AV-D1-05', 'Réapprovisionnement irrégulier du buffet après 10 h.']],
        8 => [[TypeObservation::Constat, 'AV-D4-03', 'Retards de vol annoncés tardivement, uniquement sur demande des passagers.']],
        9 => [
            [TypeObservation::Constat, 'AV-D1-01', 'Le délai d’accueil dépasse 3 minutes aux heures de pointe (6 h – 9 h), avec un seul agent à l’entrée.'],
            [TypeObservation::PointFort, 'AV-D1-03', 'Contrôle d’éligibilité systématique et courtois, sans file d’attente.'],
            [TypeObservation::Recommandation, 'AV-D1-01', 'Placer un second agent à l’entrée de 6 h à 9 h.'],
            [TypeObservation::Recommandation, 'AV-D4-03', 'Annoncer les retards de vol aux passagers sans attendre leur demande.'],
        ],
    ];

    public function run(CalculEvaluationService $calcul): void
    {
        $site = Site::with('pointsContact')->where('nom_site', 'Salon VIP DOUALAIR')->firstOrFail();
        $consultant = Utilisateur::where('email', 'consultant@cxentrix237.test')->firstOrFail();
        $responsable = Utilisateur::where('email', 'responsable@doualair.test')->firstOrFail();
        $indicateurs = Indicateur::whereIn('code', collect(self::MESURES)->flatMap(fn (array $mesures): array => array_keys($mesures))->unique())
            ->orWhereIn('code', collect(self::OBSERVATIONS)->flatten(1)->pluck(1))
            ->pluck('id_indicateur', 'code');

        foreach (self::MESURES as $mois => $mesures) {
            $periode = Periode::where(['mois' => $mois, 'annee' => self::ANNEE])->firstOrFail();
            $evaluation = Evaluation::firstOrCreate(
                ['id_site' => $site->id_site, 'id_periode' => $periode->id_periode],
                ['statut' => StatutEvaluation::Ouverte, 'date_ouverture' => $periode->debut(), 'id_utilisateur' => $consultant->id_utilisateur],
            );

            if ($evaluation->statut->estFigee()) {
                continue;
            }

            Mesure::upsert(
                collect($mesures)->map(fn (array $mesure, string $code): array => [
                    'id_evaluation' => $evaluation->id_evaluation,
                    'id_indicateur' => $indicateurs[$code],
                    'valeur' => $mesure[0],
                    'note' => $mesure[1],
                    'non_applicable' => false,
                    'date_saisie' => $periode->debut()->addDays(20),
                    'id_saisi_par' => $consultant->id_utilisateur,
                ])->values()->all(),
                ['id_evaluation', 'id_indicateur'],
                ['valeur', 'note', 'non_applicable', 'date_saisie', 'id_saisi_par'],
            );

            $this->creerReponses($site, $periode, $mois);
            $this->creerActions($evaluation, $mois, $consultant, $responsable);
            $this->creerObservations($evaluation, $mois, $indicateurs->all());

            $calcul->calculer($evaluation);
            $evaluation->forceFill(['statut' => StatutEvaluation::Cloturee, 'date_cloture' => $periode->fin()->addDays(5)->toDateString()])->save();
        }
    }

    private function creerReponses(Site $site, Periode $periode, int $mois): void
    {
        $points = $site->pointsContact->pluck('id_point');

        if (ReponseClient::whereIn('id_point', $points)->whereBetween('date_reponse', [$periode->debut(), $periode->fin()])->exists()) {
            return;
        }

        $series = collect(self::REPONSES[$mois])->map(
            fn (array $repartition): array => collect($repartition)->flatMap(fn (int $nombre, int $note): array => array_fill(0, $nombre, $note))->all()
        );

        foreach (range(0, 39) as $i) {
            ReponseClient::create([
                'csat' => $series['csat'][$i],
                'nps' => $series['nps'][$i],
                'ces' => $series['ces'][$i],
                'commentaire' => self::COMMENTAIRES[$mois][$i] ?? null,
                'consentement' => false,
                'date_reponse' => $periode->debut()->addDays($i % 28)->setTime(8 + $i % 10, $i),
                'id_point' => $points[$i % $points->count()],
            ]);
        }
    }

    private function creerActions(Evaluation $evaluation, int $mois, Utilisateur $consultant, Utilisateur $responsable): void
    {
        if ($evaluation->actionsCorrectives()->exists()) {
            return;
        }

        foreach (self::ACTIONS[$mois] as [$description, $priorite, $jour, $verification]) {
            ActionCorrective::create([
                'description' => $description,
                'priorite' => $priorite,
                'echeance' => CarbonImmutable::create(self::ANNEE, $mois, $jour),
                'statut' => StatutAction::Verifiee,
                'date_cloture' => $verification,
                'id_evaluation' => $evaluation->id_evaluation,
                'id_responsable' => $responsable->id_utilisateur,
                'id_createur' => $consultant->id_utilisateur,
            ]);
        }
    }

    /**
     * @param  array<string, int>  $indicateurs
     */
    private function creerObservations(Evaluation $evaluation, int $mois, array $indicateurs): void
    {
        if ($evaluation->observations()->exists()) {
            return;
        }

        foreach (self::OBSERVATIONS[$mois] as [$type, $code, $texte]) {
            $evaluation->observations()->create([
                'type_obs' => $type,
                'texte' => $texte,
                'id_indicateur' => $indicateurs[$code],
                'date_creation' => $evaluation->periode->debut()->addDays(22),
            ]);
        }
    }
}
