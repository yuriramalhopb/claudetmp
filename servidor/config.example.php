<?php
// Copie este arquivo para config.php e ajuste.
return [
    // Login do ADMINISTRADOR. As outras pessoas são cadastradas na página "Pessoas".
    'usuario' => 'eu',
    'senha'   => '', // obrigatória: 16 caracteres ou mais

    // Banco MySQL/MariaDB (ajuste host, nome, usuário e senha para os da sua hospedagem):
    'dsn'     => 'mysql:host=localhost;dbname=rastreador;charset=utf8mb4',
    'db_user' => 'rastreador',
    'db_pass' => 'senha-do-banco',
    // Para SQLite em vez disso (um arquivo, nada para instalar):
    // 'dsn'     => 'sqlite:' . __DIR__ . '/data/rastreador.sqlite',
    // 'db_user' => null,
    // 'db_pass' => null,

    'fuso' => 'America/Sao_Paulo', // define onde o "dia" começa e termina

    // Só coloque true para testar no seu computador
    'permitir_http' => false,
];
