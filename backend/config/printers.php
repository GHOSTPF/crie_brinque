<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Conexão com as impressoras (rede local)
    |--------------------------------------------------------------------------
    |
    | As APIs das impressoras só existem na rede local. O servidor da API
    | precisa estar na mesma rede (ou alcançá-las por VPN).
    |
    */

    // Segundos de espera por resposta de cada impressora.
    'timeout' => (int) env('PRINTERS_TIMEOUT', 6),

    // Por segurança, a API só conversa com endereços de rede local
    // (10.x, 172.16-31.x, 192.168.x, 127.x, *.local). Libere só se as
    // impressoras forem acessadas por VPN com IP público.
    'allow_public_hosts' => (bool) env('PRINTERS_ALLOW_PUBLIC_HOSTS', false),

    // Impressora simulada, para testar as telas sem impressora real.
    'simulator' => (bool) env('PRINTERS_SIMULATOR', env('APP_ENV', 'production') !== 'production'),

];
