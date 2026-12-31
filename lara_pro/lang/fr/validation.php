<?php

// Only the rules the public contact form uses; anything else falls back to Laravel's English.
return [
    'required' => 'Le champ « :attribute » est obligatoire.',
    'string' => 'Le champ « :attribute » doit être un texte.',
    'email' => 'Le champ « :attribute » doit être une adresse e-mail valide.',
    'in' => 'Le choix du champ « :attribute » n’est pas valide.',
    'max' => ['string' => 'Le champ « :attribute » ne doit pas dépasser :max caractères.'],
    'min' => ['string' => 'Le champ « :attribute » doit contenir au moins :min caractères.'],

    'attributes' => [
        'name' => 'nom complet',
        'email' => 'adresse e-mail',
        'topic' => 'sujet',
        'promo_code' => 'code promo',
        'biggest_challenge' => 'plus grand défi',
        'problem_duration' => 'durée du problème',
        'previous_attempts' => 'tentatives précédentes',
        'message' => 'contexte supplémentaire',
        'contact_context' => 'formulaire',
    ],
];
