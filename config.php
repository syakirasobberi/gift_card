<?php
function birthday_default_config(): array
{
    return [
        'friendName' => 'My Close Friend',
        'senderName' => 'Your Friend',
        'coverNote' => 'A little birthday surprise is tied up with love. Pull the ribbon to read your gift card.',
        'birthdayLine' => 'Today is all about celebrating the kind, funny, unforgettable person you are.',
        'secretNote' => 'Small reminder: you are deeply appreciated, not just today, but on every normal day too. Keep being wonderfully you.',
        'wishes' => [
            'May this year bring you quiet wins, loud laughter, and every little thing your heart has been hoping for.',
            'Thank you for being the friend who makes ordinary days feel brighter.',
            'I hope this birthday feels as special as the friendship you have given me.'
        ],
        'photos' => [
            ['src' => 'assets/photo1.jpg', 'caption' => 'Our first favorite memory'],
            ['src' => 'assets/photo2.jpg', 'caption' => 'The laugh I will always remember'],
            ['src' => 'assets/photo3.jpg', 'caption' => 'A tiny moment that means a lot'],
            ['src' => 'assets/photo4.jpg', 'caption' => 'More memories, more birthdays, more us']
        ]
    ];
}

function birthday_config_path(): string
{
    return __DIR__ . '/data/config.json';
}

function birthday_load_config(): array
{
    $defaults = birthday_default_config();
    $path = birthday_config_path();

    if (!is_file($path)) {
        return $defaults;
    }

    $saved = json_decode((string) file_get_contents($path), true);

    if (!is_array($saved)) {
        return $defaults;
    }

    $config = array_replace_recursive($defaults, $saved);
    $config['wishes'] = array_values(array_filter($config['wishes'] ?? [], 'strlen'));
    $config['photos'] = array_values($config['photos'] ?? []);

    return $config;
}

function birthday_save_config(array $config): bool
{
    $directory = dirname(birthday_config_path());

    if (!is_dir($directory)) {
        mkdir($directory, 0775, true);
    }

    return file_put_contents(
        birthday_config_path(),
        json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
    ) !== false;
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
