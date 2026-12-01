<?php

return [
    'terminal_id'    => '9164a5b0-3097-4440-8d0b-533b1d5abc0b',
    'api_key'        => 'D-Ks0R9MP6gRp1eep-mJrdt8G-pQ9KdgybnJXmRQ3y8',
    'signing_secret' => 'yTEW6r1ZiUBLvL4n6F1PQumWUvS5aZ8scqgY_Or5xlY',
    'api_base'       => 'https://api.rollypay.io',

    'success_url'    => 'http://trapworld.pw/pay/success.php',
    'fail_url'       => 'http://trapworld.pw/pay/fail.php',

    'test_mode'      => false,

    'ranks' => [
        'phoenix' => 0,
        'overlord' => 0,
        'paladin' => 19,
        'guardian' => 49,
        'luxe' => 79,
        'eternity' => 129,
        'kratos' => 249,
        'summer' => 269,
        'custom' => 499,
        'sponsor' => 799,
        'downer' => 1299,
    ],

    'items' => [
        'case_donate' => 399,
        'case_donatebuy' => 149,
        'case_trapiki' => 89,
        'case_money' => 69,
        'case_aorn' => 249,
        'unban' => 59,
        'unmute' => 29,
    ],

    'currency' => [
        'key' => 'trapiki',
        'rate' => 2,
        'min' => 10,
        'max' => 5000,
    ],

    'item_names' => [
        'case_donate' => 'Кейс с донатом',
        'case_donatebuy' => 'Кейс с донатом · Старт',
        'case_trapiki' => 'Кейс с трапиками',
        'case_money' => 'Кейс с монетками',
        'case_aorn' => 'Кейс «Всё или ничего»',
        'unban' => 'Разбан',
        'unmute' => 'Размут',
        'trapiki' => 'Трапики',
    ],

    'item_commands' => [
        'case_donate' => ['bcases give %player% donate 1'],
        'case_donatebuy' => ['bcases give %player% donatebuy 1'],
        'case_trapiki' => ['bcases give %player% trapiki 1'],
        'case_money' => ['bcases give %player% money 1'],
        'case_aorn' => ['bcases give %player% aorn 1'],
        'unban' => ['unban %player%'],
        'unmute' => ['unmute %player%'],
        'trapiki' => ['points give %player% %qty%'],

        // Новогодний ивент (ny_claim.php). Проверьте названия китов и групп под свой сервер.
        'ny_santa_set' => ['kit santaset'],
        'ny_winter' => ['lp user %player% parent add winter'],
        'ny_luxe' => ['lp user %player% parent add luxe'],
        'ny_kit_winter' => ['kit winter'],
        'ny_balls' => ['points give %player% 10000'],
        'ny_snowman' => ['give %player% minecraft:snow_block 64'],
        'ny_gift_box' => ['bcases give %player% donate 1'],
        'ny_fireworks' => ['give %player% minecraft:firework_rocket 64'],
    ],

    'promo' => [
        'trapworld' => ['percent' => 10],
        'tupovik'   => ['percent' => 10],
        'itskoe'    => ['percent' => 10],
        'gtavi'     => ['percent' => 15],
    ],

    'state_file' => __DIR__ . '/../var/orders.json',
    'log_file'   => __DIR__ . '/../var/orders.log',

    'notify_webhook' => '',

    'agent_token' => 'tw_agent_9f27c4b1e8a3',

    'rcon' => [
        'enabled'  => false,
        'host'     => '127.0.0.1',
        'port'     => 25575,
        'password' => 'tw_rcon_2026_x7k2',
    ],

    'commands' => [
        'phoenix' => [],
        'overlord' => [],
        'paladin' => [],
        'guardian' => [],
        'luxe' => [],
        'eternity' => [],
        'kratos' => [],
        'summer' => [],
        'custom' => [],
        'sponsor' => [],
        'downer' => [],
    ],
];
