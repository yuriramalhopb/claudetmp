<?php
declare(strict_types=1);

// Uso: php bin/usuario.php criar LOGIN [admin|usuario]
//      php bin/usuario.php importar /caminho/do/antigo/user/config.php
//      php bin/usuario.php sem-2fa LOGIN      (perdeu o celular)

use Lnk\Auth\Senha;
use Lnk\Nucleo\ErroValidacao;

PHP_SAPI === 'cli' || exit(1);
$app = require __DIR__ . '/../app/bootstrap.php';
[, $comando, $alvo, $perfil] = array_pad($argv, 4, '');

try {
    if ($comando === 'criar' && $alvo !== '') {
        fwrite(STDOUT, 'Senha (mín. 10): ');
        $terminal = stream_isatty(STDIN);
        $terminal && shell_exec('stty -echo');
        $senha = rtrim((string) fgets(STDIN), "\r\n");
        $terminal && shell_exec('stty echo');
        $app->usuarios->criar($alvo, Senha::gerar($senha), $perfil ?: 'admin');
        $app->auditoria->registrar('usuario_criado', null, ['login' => $alvo, 'via' => 'terminal']);
        echo "\nUsuário $alvo criado.\n";
    } elseif ($comando === 'importar' && is_readable($alvo)) {
        // Lê o arquivo como texto; o config antigo não é executado.
        $texto = (string) file_get_contents($alvo);
        if (!preg_match('/\$yourls_user_passwords\s*=\s*(?:\[|array\s*\()(.*?)(?:\]|\))\s*;/s', $texto, $bloco)) {
            exit("Não encontrei \$yourls_user_passwords nesse arquivo.\n");
        }
        $linhas = preg_replace('/^\s*(#|\/\/).*$/m', '', $bloco[1]);
        preg_match_all('/[\'"]([^\'"]+)[\'"]\s*=>\s*[\'"]([^\'"]*)[\'"]/', $linhas, $pares, PREG_SET_ORDER);
        foreach ($pares as [, $login, $hash]) {
            if ($app->usuarios->porLogin($login)) {
                echo "já existe: $login\n";
                continue;
            }
            if (!str_starts_with($hash, 'phpass:') && !str_starts_with($hash, 'md5:')) {
                $hash = password_hash($hash, PASSWORD_DEFAULT); // senha em texto puro no config antigo
            }
            $app->usuarios->criar($login, $hash, 'admin');
            $app->auditoria->registrar('usuario_criado', null, ['login' => $login, 'via' => 'importacao']);
            echo "importado (mesma senha de antes): $login\n";
        }
        if (preg_match('/\$yourls_reserved_URL\s*=\s*(?:\[|array\s*\()(.*?)(?:\]|\))\s*;/s', $texto, $r)) {
            preg_match_all('/[\'"]([^\'"]+)[\'"]/', $r[1], $p);
            echo "\nColoque no .env:\nPALAVRAS_RESERVADAS=" . implode(',', $p[1]) . "\n";
        }
    } elseif ($comando === 'sem-2fa' && $u = $app->usuarios->porLogin($alvo)) {
        $app->usuarios->definirTotp((int) $u['id'], null);
        $app->auditoria->registrar('2fa_desativado', null, ['login' => $alvo, 'via' => 'terminal']);
        echo "Segundo fator removido de $alvo.\n";
    } else {
        exit("Uso: php bin/usuario.php criar LOGIN [admin|usuario]\n     php bin/usuario.php importar CONFIG_ANTIGO.php\n     php bin/usuario.php sem-2fa LOGIN\n");
    }
} catch (ErroValidacao $ex) {
    exit($ex->getMessage() . "\n");
}
