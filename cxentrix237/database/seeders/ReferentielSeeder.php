<?php

namespace Database\Seeders;

use App\Enums\CleSatisfaction;
use App\Enums\SensIndicateur;
use App\Enums\TypeIndicateur;
use App\Models\Dimension;
use App\Models\Indicateur;
use App\Models\Module;
use App\Models\Periode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Données de référence du socle CXENTRIX237 : dimensions, modules, pondérations,
 * référentiel d'indicateurs Aviation (CDC §7.7) et périodes. Peut être relancé sans doublon.
 */
class ReferentielSeeder extends Seeder
{
    /**
     * @var list<array{code: string, libelle: string, poids: float}>
     */
    private const DIMENSIONS = [
        ['code' => 'D1', 'libelle' => 'Excellence opérationnelle', 'poids' => 25],
        ['code' => 'D2', 'libelle' => 'Satisfaction et fidélisation client', 'poids' => 25],
        ['code' => 'D3', 'libelle' => 'Performance du personnel', 'poids' => 20],
        ['code' => 'D4', 'libelle' => 'Qualité de l\'expérience client', 'poids' => 20],
        ['code' => 'D5', 'libelle' => 'Amélioration continue', 'poids' => 10],
    ];

    /**
     * @var list<array{code: string, nom: string, description: string}>
     */
    private const MODULES = [
        ['code' => 'HOSPITALITY', 'nom' => 'CXENTRIX237 Hospitality', 'description' => 'Hôtellerie et hébergement'],
        ['code' => 'RESTAURANT', 'nom' => 'CXENTRIX237 Restaurant', 'description' => 'Restauration'],
        ['code' => 'AVIATION', 'nom' => 'CXENTRIX237 Aviation', 'description' => 'Aéroports, salons VIP et compagnies aériennes'],
        ['code' => 'MOBILITY', 'nom' => 'CXENTRIX237 Mobility', 'description' => 'Transport et mobilité'],
        ['code' => 'BANKING', 'nom' => 'CXENTRIX237 Banking', 'description' => 'Banques et agences'],
    ];

    /**
     * Référentiel du pilote salon VIP DOUALAIR SA (CDC §7.7).
     *
     * @var list<array{0: string, 1: string, 2: string, 3: TypeIndicateur, 4: SensIndicateur, 5: ?string, 6: float, 7: string, 8: ?CleSatisfaction}>
     */
    private const INDICATEURS_AVIATION = [
        // [code, dimension, libellé, type, sens, unité, objectif, source, clé satisfaction]
        ['AV-D1-01', 'D1', 'Délai de prise en charge à l\'arrivée au salon', TypeIndicateur::Delai, SensIndicateur::Inverse, 'min', 2, 'Observation', null],
        ['AV-D1-02', 'D1', 'Disponibilité des services (Wi-Fi, buffet, sanitaires, prises)', TypeIndicateur::Taux, SensIndicateur::Normal, '%', 95, 'Check-list', null],
        ['AV-D1-03', 'D1', 'Respect des procédures d\'accès (contrôle carte d\'embarquement / éligibilité)', TypeIndicateur::Taux, SensIndicateur::Normal, '%', 100, 'Observation', null],
        ['AV-D1-04', 'D1', 'Information embarquement transmise à temps', TypeIndicateur::Taux, SensIndicateur::Normal, '%', 98, 'Observation', null],
        ['AV-D1-05', 'D1', 'Propreté et réapprovisionnement des espaces', TypeIndicateur::Taux, SensIndicateur::Normal, '%', 90, 'Check-list', null],
        ['AV-D2-01', 'D2', 'CSAT global du salon', TypeIndicateur::Satisfaction, SensIndicateur::Normal, '%', 85, 'Questionnaire QR', CleSatisfaction::Csat],
        ['AV-D2-02', 'D2', 'NPS', TypeIndicateur::Satisfaction, SensIndicateur::Normal, 'pts', 40, 'Questionnaire QR', CleSatisfaction::Nps],
        ['AV-D2-03', 'D2', 'CES (facilité d\'accès et de service)', TypeIndicateur::Satisfaction, SensIndicateur::Normal, '%', 80, 'Questionnaire QR', CleSatisfaction::Ces],
        ['AV-D2-04', 'D2', 'Taux de réclamations', TypeIndicateur::Taux, SensIndicateur::Inverse, '%', 2, 'Registre', null],
        ['AV-D3-01', 'D3', 'Accueil souriant et salutation personnalisée', TypeIndicateur::Note0A4, SensIndicateur::Normal, '/4', 3, 'Observation', null],
        ['AV-D3-02', 'D3', 'Tenue et présentation professionnelle', TypeIndicateur::Note0A4, SensIndicateur::Normal, '/4', 3, 'Observation', null],
        ['AV-D3-03', 'D3', 'Ponctualité du personnel à la prise de poste', TypeIndicateur::Taux, SensIndicateur::Normal, '%', 98, 'Planning', null],
        ['AV-D3-04', 'D3', 'Maîtrise de l\'information (vols, services, procédures)', TypeIndicateur::Note0A4, SensIndicateur::Normal, '/4', 3, 'Observation', null],
        ['AV-D4-01', 'D4', 'Fluidité du parcours (accueil → installation → embarquement)', TypeIndicateur::Note0A4, SensIndicateur::Normal, '/4', 3, 'Observation + QR', null],
        ['AV-D4-02', 'D4', 'Personnalisation (nom utilisé, préférences connues)', TypeIndicateur::Note0A4, SensIndicateur::Normal, '/4', 3, 'Observation', null],
        ['AV-D4-03', 'D4', 'Gestion des retards et des attentes', TypeIndicateur::Note0A4, SensIndicateur::Normal, '/4', 3, 'Observation + QR', null],
        ['AV-D5-01', 'D5', 'Actions correctives clôturées dans les délais', TypeIndicateur::Taux, SensIndicateur::Normal, '%', 80, 'Plan d\'action', null],
    ];

    private const ANNEES = [2025, 2026, 2027];

    public function run(): void
    {
        $dimensions = $this->seedDimensions();
        $modules = $this->seedModules();

        foreach ($modules as $module) {
            $module->dimensions()->syncWithoutDetaching(
                $dimensions->mapWithKeys(fn (Dimension $dimension): array => [
                    $dimension->id_dimension => ['poids' => $dimension->poids_defaut],
                ])->all()
            );
        }

        $this->seedIndicateursAviation($modules['AVIATION'], $dimensions);
        $this->seedPeriodes();
    }

    /**
     * @return Collection<string, Dimension>
     */
    private function seedDimensions()
    {
        return collect(self::DIMENSIONS)->mapWithKeys(fn (array $dimension): array => [
            $dimension['code'] => Dimension::updateOrCreate(
                ['code_dimension' => $dimension['code']],
                ['libelle' => $dimension['libelle'], 'poids_defaut' => $dimension['poids']],
            ),
        ]);
    }

    /**
     * @return Collection<string, Module>
     */
    private function seedModules()
    {
        return collect(self::MODULES)->mapWithKeys(fn (array $module): array => [
            $module['code'] => Module::updateOrCreate(
                ['code_module' => $module['code']],
                ['nom_module' => $module['nom'], 'description' => $module['description']],
            ),
        ]);
    }

    /**
     * @param  Collection<string, Dimension>  $dimensions
     */
    private function seedIndicateursAviation(Module $aviation, $dimensions): void
    {
        foreach (self::INDICATEURS_AVIATION as $ordre => [$code, $codeDimension, $libelle, $type, $sens, $unite, $objectif, $source, $cleSatisfaction]) {
            Indicateur::updateOrCreate(
                ['id_module' => $aviation->id_module, 'code' => $code],
                [
                    'libelle' => $libelle,
                    'type' => $type,
                    'sens' => $sens,
                    'unite' => $unite,
                    'objectif' => $objectif,
                    'seuil' => 55,
                    'poids' => 1,
                    'source' => $source,
                    'cle_satisfaction' => $cleSatisfaction,
                    'actif' => true,
                    'ordre' => $ordre + 1,
                    'id_dimension' => $dimensions[$codeDimension]->id_dimension,
                ],
            );
        }
    }

    private function seedPeriodes(): void
    {
        foreach (self::ANNEES as $annee) {
            foreach (range(1, 12) as $mois) {
                Periode::firstOrCreate(
                    ['mois' => $mois, 'annee' => $annee],
                    ['trimestre' => Periode::trimestreDuMois($mois)],
                );
            }
        }
    }
}
