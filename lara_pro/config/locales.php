<?php

// Languages of the public website. English is the source text and has no URL prefix; every other
// language lives under its key (/fr/about) with its wording in lang/{key}.json.
// To add one: add it here, then create lang/{key}.json and lang/{key}/validation.php.
return [
    'default' => 'en',

    'supported' => [
        'en' => ['name' => 'English', 'short' => 'EN', 'hreflang' => 'en', 'og' => 'en_NG', 'price' => '$:amount', 'thousands' => ','],
        'fr' => ['name' => 'Français', 'short' => 'FR', 'hreflang' => 'fr', 'og' => 'fr_FR', 'price' => ":amount\u{00A0}$", 'thousands' => "\u{00A0}"],
        'es' => ['name' => 'Español', 'short' => 'ES', 'hreflang' => 'es', 'og' => 'es_ES', 'price' => '$:amount', 'thousands' => ','],
        'zh' => ['name' => '简体中文', 'short' => '中文', 'hreflang' => 'zh-Hans', 'og' => 'zh_CN', 'price' => '$:amount', 'thousands' => ','],
    ],
];
