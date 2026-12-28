<?php
/*
 * Configuração do encurtador.
 *
 * Copie para config.php e preencha:   cp config.exemplo.php config.php
 * O config.php fica FORA da pasta public/. Ele tem senha: não coloque no Git.
 */
return [
    // ── Site ──────────────────────────────────────────────
    'NOME_SITE' => 'Encurtador',
    'SITE_URL'  => 'https://lnk.exemplo.jus.br',   // endereço dos links curtos
    'TIMEZONE'  => 'America/Sao_Paulo',

    // ── Banco de dados (o atual) ──────────────────────────
    'DB_HOST'   => '127.0.0.1',
    'DB_PORT'   => '3306',
    'DB_NAME'   => 'NOME_DO_BANCO',
    'DB_USER'   => 'lnk_app',
    'DB_PASS'   => '',
    'DB_PREFIX' => 'yourls_',

    // ── Rede ──────────────────────────────────────────────
    // IPs dos proxies ou balanceadores na frente do site. Vazio = usa o IP da conexão.
    'PROXIES_CONFIAVEIS' => '',
    // Redes que abrem login, painel e API. Vazio = qualquer uma (inclusive a internet).
    // O redirecionamento é sempre público. Exemplo: '10.0.0.0/8, 192.168.0.0/16'
    'REDES_PERMITIDAS' => '',

    // ── Segurança ─────────────────────────────────────────
    // Obrigatória: assina a auditoria. NÃO mude depois de usar e guarde uma cópia.
    // Para gerar:  php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
    'APP_CHAVE' => '',

    // ── Links ─────────────────────────────────────────────
    'PALAVRAS_RESERVADAS' => '',         // códigos proibidos, separados por vírgula
    'DOMINIOS_PERMITIDOS' => '',         // sites aceitos sem aviso. Vazio = qualquer um
    'DOMINIOS_MODO'       => 'avisar',   // site de fora: 'avisar' ou 'recusar'

    // ── Auditoria ─────────────────────────────────────────
    'AUDITORIA_SYSLOG' => '0',           // '1' = copia o selo de cada registro para o syslog
];
