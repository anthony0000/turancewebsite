<?php

// Only the rules the public contact form uses; anything else falls back to Laravel's English.
return [
    'required' => 'El campo «:attribute» es obligatorio.',
    'string' => 'El campo «:attribute» debe ser un texto.',
    'email' => 'El campo «:attribute» debe ser una dirección de correo válida.',
    'in' => 'La opción elegida en «:attribute» no es válida.',
    'max' => ['string' => 'El campo «:attribute» no debe superar los :max caracteres.'],
    'min' => ['string' => 'El campo «:attribute» debe tener al menos :min caracteres.'],

    'attributes' => [
        'name' => 'nombre completo',
        'email' => 'correo electrónico',
        'topic' => 'tema',
        'promo_code' => 'código promocional',
        'biggest_challenge' => 'mayor reto',
        'problem_duration' => 'duración del problema',
        'previous_attempts' => 'intentos anteriores',
        'message' => 'más contexto',
        'contact_context' => 'formulario',
    ],
];
