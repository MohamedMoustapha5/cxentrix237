<?php

/*
|--------------------------------------------------------------------------
| Messages de validation en français
|--------------------------------------------------------------------------
|
| Règles utilisées par l'API CXENTRIX237. Une règle absente d'ici est
| affichée en anglais (APP_FALLBACK_LOCALE=en).
|
*/

return [

    'accepted' => 'Le champ :attribute doit être accepté.',
    'after_or_equal' => 'Le champ :attribute doit être une date postérieure ou égale au :date.',
    'array' => 'Le champ :attribute doit être une liste.',
    'between' => [
        'numeric' => 'Le champ :attribute doit être compris entre :min et :max.',
        'string' => 'Le champ :attribute doit contenir entre :min et :max caractères.',
    ],
    'boolean' => 'Le champ :attribute doit être vrai ou faux.',
    'confirmed' => 'La confirmation du champ :attribute ne correspond pas.',
    'date' => 'Le champ :attribute n\'est pas une date valide.',
    'decimal' => 'Le champ :attribute doit avoir :decimal décimales.',
    'distinct' => 'Le champ :attribute contient une valeur en double.',
    'email' => 'Le champ :attribute doit être une adresse e-mail valide.',
    'enum' => 'La valeur du champ :attribute n\'est pas valide.',
    'exists' => 'La valeur du champ :attribute n\'existe pas.',
    'gt' => [
        'numeric' => 'Le champ :attribute doit être supérieur à :value.',
    ],
    'gte' => [
        'numeric' => 'Le champ :attribute doit être supérieur ou égal à :value.',
    ],
    'image' => 'Le champ :attribute doit être une image.',
    'in' => 'La valeur du champ :attribute n\'est pas valide.',
    'integer' => 'Le champ :attribute doit être un nombre entier.',
    'lt' => [
        'numeric' => 'Le champ :attribute doit être inférieur à :value.',
    ],
    'lte' => [
        'numeric' => 'Le champ :attribute doit être inférieur ou égal à :value.',
    ],
    'max' => [
        'file' => 'Le fichier :attribute ne doit pas dépasser :max Ko.',
        'numeric' => 'Le champ :attribute ne doit pas dépasser :max.',
        'string' => 'Le champ :attribute ne doit pas dépasser :max caractères.',
    ],
    'mimes' => 'Le fichier :attribute doit être de type : :values.',
    'min' => [
        'numeric' => 'Le champ :attribute doit être au moins :min.',
        'string' => 'Le champ :attribute doit contenir au moins :min caractères.',
    ],
    'numeric' => 'Le champ :attribute doit être un nombre.',
    'password' => [
        'letters' => 'Le :attribute doit contenir au moins une lettre.',
        'mixed' => 'Le :attribute doit contenir au moins une majuscule et une minuscule.',
        'numbers' => 'Le :attribute doit contenir au moins un chiffre.',
        'symbols' => 'Le :attribute doit contenir au moins un symbole.',
        'uncompromised' => 'Ce :attribute est apparu dans une fuite de données : choisissez-en un autre.',
    ],
    'present' => 'Le champ :attribute doit être présent.',
    'prohibited' => 'Le champ :attribute n\'est pas autorisé.',
    'prohibited_if' => 'Le champ :attribute n\'est pas autorisé quand :other vaut :value.',
    'regex' => 'Le format du champ :attribute n\'est pas valide.',
    'required' => 'Le champ :attribute est obligatoire.',
    'required_array_keys' => 'Le champ :attribute doit contenir : :values.',
    'required_if' => 'Le champ :attribute est obligatoire quand :other vaut :value.',
    'required_unless' => 'Le champ :attribute est obligatoire sauf si :other vaut :values.',
    'size' => [
        'array' => 'Le champ :attribute doit contenir :size éléments.',
    ],
    'string' => 'Le champ :attribute doit être un texte.',
    'unique' => 'Cette valeur de :attribute est déjà utilisée.',
    'uploaded' => 'Le fichier :attribute n\'a pas pu être envoyé.',

    'attributes' => [
        'raison_sociale' => 'raison sociale',
        'secteur' => 'secteur',
        'email' => 'adresse e-mail',
        'telephone' => 'téléphone',
        'logo' => 'logo',
        'nom_site' => 'nom du site',
        'ville' => 'ville',
        'adresse' => 'adresse',
        'libelle' => 'libellé',
        'nom' => 'nom',
        'prenom' => 'prénom',
        'role' => 'rôle',
        'id_client' => 'client',
        'mot_de_passe' => 'mot de passe',
        'modules' => 'modules',
        'ponderations' => 'pondérations',
        'code' => 'code',
        'type' => 'type',
        'sens' => 'sens',
        'unite' => 'unité',
        'objectif' => 'objectif',
        'seuil' => 'seuil',
        'poids' => 'poids',
        'source' => 'source',
        'cle_satisfaction' => 'question de satisfaction',
        'id_dimension' => 'dimension',
        'ordre' => 'ordre',
        'id_periode' => 'période',
        'mesures' => 'mesures',
        'type_obs' => 'type',
        'texte' => 'texte',
        'id_indicateur' => 'indicateur',
        'description' => 'description',
        'priorite' => 'priorité',
        'echeance' => 'échéance',
        'id_responsable' => 'responsable',
    ],

];
