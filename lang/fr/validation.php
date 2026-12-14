<?php

return [
    'required'    => 'Le champ :attribute est obligatoire.',
    'required_if' => 'Le champ :attribute est obligatoire.',
    'email'       => 'Le champ :attribute doit être une adresse email valide.',
    'unique'      => 'Ce :attribute est déjà utilisé.',
    'exists'      => 'Le :attribute sélectionné est invalide.',
    'numeric'     => 'Le champ :attribute doit être un nombre.',
    'integer'     => 'Le champ :attribute doit être un nombre entier.',
    'date'        => "Le champ :attribute n'est pas une date valide.",
    'confirmed'   => 'La confirmation du :attribute ne correspond pas.',
    'in'          => 'Le :attribute sélectionné est invalide.',
    'array'       => 'Le champ :attribute est invalide.',
    'file'        => 'Le champ :attribute doit être un fichier.',
    'mimes'       => 'Le fichier doit être de type : :values.',
    'min'         => ['numeric' => 'Le champ :attribute doit être au moins :min.', 'string' => 'Le champ :attribute doit contenir au moins :min caractères.', 'array' => 'Sélectionnez au moins :min élément(s).', 'file' => 'Le fichier doit faire au moins :min Ko.'],
    'max'         => ['numeric' => 'Le champ :attribute ne doit pas dépasser :max.', 'string' => 'Le champ :attribute ne doit pas dépasser :max caractères.', 'array' => 'Trop d\'éléments.', 'file' => 'Le fichier ne doit pas dépasser :max Ko.'],
    'password'    => ['letters' => 'Le mot de passe doit contenir des lettres.', 'mixed' => 'Le mot de passe doit contenir majuscules et minuscules.', 'numbers' => 'Le mot de passe doit contenir un chiffre.', 'symbols' => 'Le mot de passe doit contenir un symbole.'],

    'attributes' => [
        'matricule' => 'matricule', 'prenom' => 'prénom', 'nom' => 'nom', 'email' => 'email',
        'date_naissance' => 'date de naissance', 'niveau_id' => 'niveau', 'annee_academique_id' => 'année académique',
        'password' => 'mot de passe', 'actuel' => 'mot de passe actuel', 'code' => 'code', 'intitule' => 'intitulé',
        'filiere_id' => 'filière', 'semestre_id' => 'semestre', 'module_id' => 'module', 'departement_id' => 'département',
        'coefficient' => 'coefficient', 'credits' => 'crédits', 'libelle' => 'libellé', 'fichiers' => 'fichiers',
        'motif' => 'motif', 'role' => 'rôle', 'etudiant_id' => 'étudiant',
    ],
];
