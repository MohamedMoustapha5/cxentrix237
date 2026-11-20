<?php

namespace Tests\Unit;

use App\Enums\CleSatisfaction;
use App\Enums\SensIndicateur;
use App\Enums\Statut;
use App\Enums\TypeIndicateur;
use App\Models\Indicateur;
use App\Services\ScoreCalculator;
use Database\Seeders\DemoEvaluationSeeder;
use DomainException;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Formules du chapitre 7 du CDC. Les tests « R2 » utilisent le jeu de 50 réponses de la recette.
 */
class ScoreCalculatorTest extends TestCase
{
    private ScoreCalculator $calculateur;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculateur = new ScoreCalculator;
    }

    /**
     * @return list<int>
     */
    private function reponses(string $question): array
    {
        return collect(DemoEvaluationSeeder::REPARTITION_REPONSES[$question])
            ->flatMap(fn (int $nombre, int $note): array => array_fill(0, $nombre, $note))
            ->all();
    }

    private function indicateur(array $attributs): Indicateur
    {
        return new Indicateur([
            'code' => 'TEST',
            'type' => TypeIndicateur::Taux,
            'sens' => SensIndicateur::Normal,
            'seuil' => 55,
            'poids' => 1,
            ...$attributs,
        ]);
    }

    public function test_r2_le_jeu_de_recette_contient_50_reponses_par_question(): void
    {
        foreach (['csat', 'nps', 'ces'] as $question) {
            $this->assertCount(50, $this->reponses($question), $question);
        }
    }

    public function test_r2_csat_compte_les_reponses_4_et_5(): void
    {
        // 20 « 5 » + 15 « 4 » = 35 satisfaits sur 50.
        $this->assertSame(70.0, $this->calculateur->csat($this->reponses('csat')));
        $this->assertSame(100.0, $this->calculateur->csat([4, 5]));
        $this->assertSame(0.0, $this->calculateur->csat([1, 2, 3]));
    }

    public function test_r2_nps_soustrait_les_detracteurs_des_promoteurs(): void
    {
        // 25 promoteurs (50 %) − 10 détracteurs (20 %) = +30 ; les 15 passifs (7-8) ne comptent pas.
        $this->assertSame(30.0, $this->calculateur->nps($this->reponses('nps')));
        $this->assertSame(100.0, $this->calculateur->nps([9, 10]));
        $this->assertSame(-100.0, $this->calculateur->nps([0, 6]));
        $this->assertSame(0.0, $this->calculateur->nps([7, 8]));
    }

    public function test_r2_le_nps_normalise_va_de_0_a_100(): void
    {
        $this->assertSame(65.0, $this->calculateur->npsNormalise(30));
        $this->assertSame(0.0, $this->calculateur->npsNormalise(-100));
        $this->assertSame(100.0, $this->calculateur->npsNormalise(100));
        $this->assertSame(70.0, $this->calculateur->npsNormalise(40));
    }

    public function test_r2_ces_compte_les_reponses_5_6_et_7(): void
    {
        // 12 « 7 » + 13 « 6 » + 10 « 5 » = 35 sur 50.
        $this->assertSame(70.0, $this->calculateur->ces($this->reponses('ces')));
        $this->assertSame(0.0, $this->calculateur->ces([1, 4]));
    }

    public function test_sans_reponse_la_satisfaction_n_est_pas_calculee_et_les_vides_sont_ignores(): void
    {
        $this->assertNull($this->calculateur->csat([]));
        $this->assertNull($this->calculateur->nps([null, null]));
        $this->assertSame(50.0, $this->calculateur->ces([7, null, 1]));
    }

    public function test_une_reponse_hors_echelle_est_refusee(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculateur->csat([6]);
    }

    public function test_une_note_de_0_a_4_vaut_note_fois_25(): void
    {
        $indicateur = $this->indicateur(['type' => TypeIndicateur::Note0A4, 'objectif' => 3]);

        foreach ([0 => 0.0, 1 => 25.0, 2 => 50.0, 3 => 75.0, 4 => 100.0] as $note => $score) {
            $this->assertSame($score, $this->calculateur->scoreIndicateur($indicateur, null, $note));
        }
    }

    public function test_une_note_hors_echelle_est_refusee(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculateur->scoreIndicateur($this->indicateur(['type' => TypeIndicateur::Note0A4]), null, 5);
    }

    public function test_un_indicateur_non_applicable_ou_non_saisi_est_exclu(): void
    {
        $taux = $this->indicateur(['objectif' => 95]);

        $this->assertNull($this->calculateur->scoreIndicateur($taux, 92, null, nonApplicable: true));
        $this->assertNull($this->calculateur->scoreIndicateur($taux, null, null));
        $this->assertNull($this->calculateur->scoreIndicateur($this->indicateur(['type' => TypeIndicateur::Note0A4]), null, null));
    }

    /**
     * @return array<string, array{array<string, mixed>, float, float}>
     */
    public static function scoresDeTaux(): array
    {
        return [
            'taux sous l\'objectif' => [['objectif' => 95], 92, 96.84],
            'taux au-dessus de l\'objectif plafonné à 100' => [['objectif' => 95], 110, 100.0],
            'délai inversé au-dessus de l\'objectif' => [['type' => TypeIndicateur::Delai, 'sens' => SensIndicateur::Inverse, 'objectif' => 2], 2.5, 80.0],
            'délai inversé meilleur que l\'objectif' => [['type' => TypeIndicateur::Delai, 'sens' => SensIndicateur::Inverse, 'objectif' => 2], 1, 100.0],
            'inversé à zéro (aucune réclamation)' => [['sens' => SensIndicateur::Inverse, 'objectif' => 2], 0, 100.0],
            'réclamations à 4 % pour un objectif de 2 %' => [['sens' => SensIndicateur::Inverse, 'objectif' => 2], 4, 50.0],
            'CSAT traité comme un taux' => [['type' => TypeIndicateur::Satisfaction, 'cle_satisfaction' => CleSatisfaction::Csat, 'objectif' => 85], 70, 82.35],
            'NPS +30 pour un objectif de +40 (normalisés 65 / 70)' => [['type' => TypeIndicateur::Satisfaction, 'cle_satisfaction' => CleSatisfaction::Nps, 'objectif' => 40], 30, 92.86],
            'NPS −100' => [['type' => TypeIndicateur::Satisfaction, 'cle_satisfaction' => CleSatisfaction::Nps, 'objectif' => 40], -100, 0.0],
        ];
    }

    /**
     * @param  array<string, mixed>  $attributs
     */
    #[DataProvider('scoresDeTaux')]
    public function test_score_d_un_indicateur_mesure_par_une_valeur(array $attributs, float $valeur, float $scoreAttendu): void
    {
        $this->assertSame($scoreAttendu, $this->calculateur->scoreIndicateur($this->indicateur($attributs), $valeur, null));
    }

    public function test_un_indicateur_sans_objectif_ne_peut_pas_etre_calcule(): void
    {
        $this->expectException(DomainException::class);

        $this->calculateur->scoreIndicateur($this->indicateur(['objectif' => null]), 50, null);
    }

    /**
     * @return array<string, array{float, Statut}>
     */
    public static function plagesDeStatut(): array
    {
        return [
            '0' => [0, Statut::NonConforme],
            '54,99' => [54.99, Statut::NonConforme],
            '55' => [55, Statut::ASurveiller],
            '69,99' => [69.99, Statut::ASurveiller],
            '70' => [70, Statut::Conforme],
            '84,99' => [84.99, Statut::Conforme],
            '85' => [85, Statut::Excellence],
            '100' => [100, Statut::Excellence],
        ];
    }

    #[DataProvider('plagesDeStatut')]
    public function test_statut_selon_les_plages_du_cdc(float $score, Statut $statutAttendu): void
    {
        $this->assertSame($statutAttendu, $this->calculateur->statut($score));
    }

    public function test_le_seuil_propre_a_l_indicateur_prime_sur_les_plages_generales(): void
    {
        $this->assertSame(Statut::NonConforme, $this->calculateur->statut(72, 75));
        $this->assertSame(Statut::Conforme, $this->calculateur->statut(75, 75));
        $this->assertSame(Statut::ASurveiller, $this->calculateur->statut(45, 40));
    }

    public function test_la_moyenne_ponderee_exclut_les_scores_absents(): void
    {
        $this->assertSame(91.67, $this->calculateur->moyennePonderee([
            ['score' => 75, 'poids' => 1],
            ['score' => 100, 'poids' => 1],
            ['score' => 100, 'poids' => 1],
            ['score' => null, 'poids' => 1],
        ]));
        $this->assertSame(87.5, $this->calculateur->moyennePonderee([['score' => 100, 'poids' => 3], ['score' => 50, 'poids' => 1]]));
        $this->assertNull($this->calculateur->moyennePonderee([['score' => null, 'poids' => 1]]));
        $this->assertNull($this->calculateur->moyennePonderee([]));
    }

    public function test_r1_score_global_avec_les_poids_25_25_20_20_10(): void
    {
        $dimensions = [
            ['score' => 83.74, 'poids' => 25],
            ['score' => 78.18, 'poids' => 25],
            ['score' => 91.67, 'poids' => 20],
            ['score' => 50.0, 'poids' => 20],
            ['score' => 60.0, 'poids' => 10],
        ];

        // (2093,5 + 1954,5 + 1833,4 + 1000 + 600) ÷ 100 = 74,814
        $this->assertSame(74.81, $this->calculateur->moyennePonderee($dimensions));

        // Sans D5 : 6881,4 ÷ 90 = 76,46 (poids de D5 redistribué)
        $dimensions[4]['score'] = null;
        $this->assertSame(76.46, $this->calculateur->moyennePonderee($dimensions));
    }

    public function test_d5_taux_d_actions_cloturees_dans_les_delais(): void
    {
        $this->assertSame(60.0, $this->calculateur->tauxActionsDansLesDelais(5, 3));
        $this->assertSame(100.0, $this->calculateur->tauxActionsDansLesDelais(2, 2));
        $this->assertNull($this->calculateur->tauxActionsDansLesDelais(0, 0));
    }
}
