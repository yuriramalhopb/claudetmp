<?php
// Copie este arquivo para config.php e ajuste.
return [
    // Login do ADMINISTRADOR. As outras pessoas são cadastradas na página "Pessoas".
    'usuario' => 'eu',
    'senha'   => '', // obrigatória: 16 caracteres ou mais

    // Banco. Padrão: SQLite (um arquivo, nada para instalar).
    'dsn'     => 'sqlite:' . __DIR__ . '/data/rastreador.sqlite',
    'db_user' => null,
    'db_pass' => null,
    // Para MySQL/MariaDB:
    // 'dsn'     => 'mysql:host=localhost;dbname=rastreador;charset=utf8mb4',
    // 'db_user' => 'rastreador',
    // 'db_pass' => 'senha-do-banco',

    'fuso' => 'America/Sao_Paulo', // define onde o "dia" começa e termina

    // Só coloque true para testar no seu computador
    'permitir_http' => false,
];
