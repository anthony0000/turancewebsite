<?php

// Starting prices shown on the home page and the services overview.
return [
    'plans' => [
        [
            'name' => 'Essential Presence',
            'price' => 500,
            'fit' => 'A focused, premium digital presence for founders and growing businesses.',
            'timeline' => '2–4 weeks',
            'items' => ['Discovery and direction', 'Landing page or focused website', 'Responsive build and enquiry flow', 'SEO foundation and launch support'],
        ],
        [
            'name' => 'Growth Build',
            'price' => 2500,
            'fit' => 'A custom product experience with deeper journeys, workflows or integrations.',
            'timeline' => '5–12 weeks',
            'featured' => true,
            'items' => ['Strategy and UX mapping', 'Custom interface and development', 'Dashboards, integrations or automation', 'Analytics and post-launch refinement'],
        ],
        [
            'name' => 'Flagship System',
            'price' => 6500,
            'fit' => 'An ambitious multi-surface platform or complete brand and product ecosystem.',
            'timeline' => '12+ weeks',
            'items' => ['End-to-end product direction', 'Advanced UX and technical architecture', 'Connected brand and digital systems', 'Priority launch and growth planning'],
        ],
    ],
];
