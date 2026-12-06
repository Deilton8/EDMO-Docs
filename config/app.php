<?php

declare(strict_types=1);

/**
 * Configuração padrão. NÃO edite este ficheiro para guardar credenciais:
 * o instalador gera `config/local.php`, que sobrepõe estes valores.
 */
return [
    'app' => [
        'name'     => 'EDMO Docs',
        'debug'    => false,
        'timezone' => 'Africa/Maputo',
        // Deixe vazio para detecção automática (recomendado).
        'base_url' => '',
        // Só active se o site estiver atrás de um proxy/CDN de confiança (ex.: Cloudflare).
        'trust_proxy_headers' => false,
    ],
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => '',
        'user' => '',
        'pass' => '',
    ],
    'session' => [
        'name'             => 'edmo_sid',
        'idle_timeout'     => 7200,   // 2 horas sem actividade
        'absolute_timeout' => 43200,  // 12 horas no máximo
    ],
    'security' => [
        'login_max_attempts'   => 5,   // por e-mail
        'login_max_ip_attempts' => 25, // por IP
        'login_window_minutes' => 15,
        'password_min_length'  => 8,
    ],
];
