<?php

// Only the rules the public contact form uses; anything else falls back to Laravel's English.
return [
    'required' => '请填写“:attribute”。',
    'string' => '“:attribute”必须是文本。',
    'email' => '“:attribute”必须是有效的电子邮箱地址。',
    'in' => '所选的“:attribute”无效。',
    'max' => ['string' => '“:attribute”不能超过 :max 个字符。'],
    'min' => ['string' => '“:attribute”至少需要 :min 个字符。'],

    'attributes' => [
        'name' => '姓名',
        'email' => '电子邮箱',
        'topic' => '讨论主题',
        'promo_code' => '优惠码',
        'biggest_challenge' => '最大挑战',
        'problem_duration' => '问题存在时间',
        'previous_attempts' => '以往尝试',
        'message' => '项目补充说明',
        'contact_context' => '表单',
    ],
];
