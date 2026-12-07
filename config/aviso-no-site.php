<?php

return [
    // false em sistema com banco por tenant (stancl): publique as migrations
    // (`vendor:publish --tag=aviso-no-site-migrations`) para database/migrations/tenant.
    'carregar_migrations' => env('AVISO_NO_SITE_CARREGAR_MIGRATIONS', true),

    /*
     * Rota `/_aviso-no-site/{arquivo}` que serve o painel em JS puro (painel.js,
     * painel.css, artes) para os sites Blade. Sistema só com Vue (USI) pode
     * desligar; ligada não custa nada a quem não usa o componente.
     */
    'rota_dos_arquivos' => env('AVISO_NO_SITE_ROTA_DOS_ARQUIVOS', true),

    /*
     * Escopo por cliente: a COLUNA e o RESOLVEDOR são os do `urbanodev/midia`
     * (`midia.escopo`), porque a imagem do aviso é uma Midia e os dois têm que
     * concordar sobre quem é o cliente. `obrigatorio` nulo segue o do `midia`.
     */
    'escopo' => [
        'obrigatorio' => null,
    ],

    // Fuso em que o dono escreve o início e o fim (o banco guarda em UTC).
    'fuso' => env('AVISO_NO_SITE_FUSO', 'America/Sao_Paulo'),

    // Perfil do `midia` para a imagem enviada pelo cliente (webp, lado limitado).
    'perfil_da_imagem' => 'foto',
    'colecao_da_imagem' => 'aviso-no-site',

    'limites' => [
        'titulo' => 80,
        'texto' => 600,
        'botao_rotulo' => 40,
        'imagem_alt' => 200,
        'intervalo_horas_max' => 24 * 30,
    ],

    /*
     * Quem pode usar o kit de datas (arte pronta). Classe invocável
     * `__invoke(?string $escopo): bool`, ou nula = todos podem. No USI é o
     * adicional `kit-de-datas`. Sem permissão o cliente vê o kit só como
     * amostra: não grava, e o site mostra o aviso sem a arte.
     * O aviso gravado por nós (origem `socrates`) sai com a arte sempre.
     */
    'pode_usar_kit' => null,

    /*
     * O kit de datas. `arte` é o nome do desenho em resources/js/artes/
     * (o componente ArteDoKit.vue escolhe por ele). Título e texto são a
     * sugestão que o painel preenche; o cliente edita à vontade.
     */
    'kits' => [
        'natal' => [
            'nome' => 'Natal',
            'arte' => 'natal',
            'descricao_da_arte' => 'Ilustração de Natal com ramos de pinheiro, bolas e estrelas.',
            'titulo' => 'Feliz Natal!',
            'texto' => 'Agradecemos a confiança neste ano. Desejamos a você e à sua família um Natal de paz e alegria.',
        ],
        'ano-novo' => [
            'nome' => 'Ano Novo',
            'arte' => 'ano-novo',
            'descricao_da_arte' => 'Ilustração de Ano Novo com fogos de artifício e confete dourado.',
            'titulo' => 'Feliz Ano Novo!',
            'texto' => 'Que o novo ano traga boas conquistas. Contamos com você em mais esta etapa.',
        ],
    ],
];
