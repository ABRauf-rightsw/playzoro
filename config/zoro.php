<?php

return [
    'email_verification' => env('ZORO_EMAIL_VERIFICATION', true),
    'payouts' => env('ZORO_PAYOUTS', false),
    'zone' => 'Asia/Karachi',
    'permissions' => ['users', 'plans', 'finance', 'wallet', 'games', 'content', 'support', 'reports', 'security', 'settings', 'roles', 'rewards'],
    'catalog' => [
        'plans' => ['description' => 'string', 'price' => 'integer|min:0|max:1000000', 'icon' => 'string', 'color' => 'hex_color', 'starts' => 'array|min:1|max:144', 'minutes' => 'integer|between:1,1440', 'window' => 'integer|between:1,1440', 'coins' => 'integer|between:1,100000', 'percent' => 'integer|between:1,1000', 'days' => 'integer|between:0,3650', 'cap' => 'integer|between:1,10000000', 'parallel' => 'integer|between:1,144', 'cooldown' => 'integer|between:0,1440', 'recover' => 'boolean', 'mining' => 'boolean', 'benefits' => 'array', 'featured' => 'boolean', 'ads' => 'boolean'],
        'methods' => ['details' => 'string', 'receipt' => 'boolean', 'payout' => 'boolean'],
        'games' => ['description' => 'string', 'icon' => 'string', 'category' => 'string', 'thumbnail' => 'nullable|string', 'difficulty' => 'integer|between:1,3', 'seconds' => 'integer|between:15,180', 'max' => 'integer|between:1,10000', 'divisor' => 'integer|between:1,10000', 'daily' => 'integer|min:1', 'plays' => 'integer|between:1,100', 'cooldown' => 'integer|min:0', 'minimum' => 'integer|min:1', 'plans' => 'array', 'featured' => 'boolean', 'leaderboard' => 'boolean', 'maintenance' => 'boolean'],
        'rewards' => ['metric' => 'in:checkin,streak,mining,games', 'target' => 'integer|min:1', 'coins' => 'integer|between:1,10000', 'icon' => 'string', 'expires' => 'nullable|date'],
        'ads' => ['placement' => 'in:public,dashboard,mining,games,before,after,result,sidebar,mobile,mining-start,game-start,game-break', 'banner' => 'nullable|string', 'url' => 'nullable|url:https', 'provider' => 'nullable|in:banner,adsterra,direct', 'script' => 'nullable|string|max:500', 'interval' => 'nullable|integer|between:5,3600', 'duration' => 'nullable|integer|between:1,30', 'games' => 'array', 'repeat' => 'boolean', 'from' => 'nullable|date', 'until' => 'nullable|date', 'plans' => 'array'],
        'features' => ['body' => 'string', 'icon' => 'string'],
        'sections' => ['body' => 'string', 'icon' => 'string'],
        'pages' => ['body' => 'string'],
        'faqs' => ['body' => 'string'],
        'announcements' => ['body' => 'string', 'plan' => 'nullable|integer', 'from' => 'nullable|date', 'until' => 'nullable|date'],
        'menu' => ['path' => 'string'],
        'media' => ['path' => 'string'],
        'site' => ['eyebrow' => 'string', 'join_note' => 'string', 'payment_note' => 'string', 'signup' => 'string', 'login' => 'string', 'demo_title' => 'string', 'demo_note' => 'string', 'demo_seconds' => 'integer|between:3,60', 'demo_button' => 'string', 'demo_replay' => 'string', 'support_label' => 'string', 'featured_label' => 'string', 'plan_button' => 'string', 'free_button' => 'string', 'game_button' => 'string', 'headline' => 'string', 'accent' => 'hex_color', 'description' => 'string', 'primary' => 'string', 'secondary' => 'string', 'logo' => 'string', 'background' => 'nullable|string', 'motion' => 'boolean', 'contact' => 'email', 'footer' => 'string', 'seo' => 'string', 'share' => 'nullable|string', 'maintenance' => 'nullable|string'],
        'settings' => ['referrals' => 'boolean', 'referral_coins' => 'integer|between:1,1000000', 'qualifying_sessions' => 'integer|between:0,1000', 'daily_cap' => 'integer|min:1', 'rankings' => 'array', 'redemption' => 'boolean', 'coins_per_pkr' => 'integer|between:1,1000000', 'minimum' => 'integer|min:1', 'maximum' => 'integer|min:1|max:100000000', 'daily' => 'integer|min:1', 'fee_pkr' => 'integer|min:0', 'eligible' => 'array', 'email' => 'boolean', 'upgrade' => 'in:replace,wait', 'finish_active' => 'boolean'],
    ],
];
