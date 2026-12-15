<?php
// Uso: php coletar_dhcp.php   (Linux, PHP 7.4+, requer: sshpass + openssh-client)
// Acessa os servidores Windows por SSH (OpenSSH Server ligado neles) e roda o PowerShell localmente lá.
if (PHP_SAPI !== 'cli') exit("Somente CLI\n");

// Variáveis de ambiente (Secret no OpenShift) têm prioridade; os valores à direita são o padrão.
define('SSH_USER', getenv('SSH_USER') ?: 'usuario@intrajus.tjrn');
define('SSH_PASS', getenv('SSH_PASS') ?: 'senha');
define('SSH_PORT', getenv('SSH_PORT') ?: '22');
define('OUTPUT',   is_dir($o = getenv('OUTPUT') ?: '/var/www/html/dhcp/dhcpsnapshot/dhcp-snapshot.json')
                   ? rtrim($o, '/') . '/dhcp-snapshot.json' : $o);   // aceita diretório ou arquivo
const SERVERS = ['darin-brath.intrajus.tjrn', 'lynne-stepro.intrajus.tjrn'];

// Roda no servidor DHCP (Windows PowerShell), sem credenciais: já executa como o usuário do SSH.
const PS = <<<'PS'
$ErrorActionPreference='Stop'; $ProgressPreference='SilentlyContinue'
[Console]::OutputEncoding=[Text.Encoding]::UTF8
try {
  $sc=@(Get-DhcpServerv4Scope)
  [ordered]@{
    scopes=@($sc|%{[ordered]@{scope_id="$($_.ScopeId)";name=$_.Name;start_ip="$($_.StartRange)";end_ip="$($_.EndRange)";subnet_mask="$($_.SubnetMask)";state="$($_.State)"}})
    leases=@($sc|Get-DhcpServerv4Lease|%{[ordered]@{scope_id="$($_.ScopeId)";hostname=$_.HostName;client_id=$_.ClientId;ip_address="$($_.IPAddress)";lease_expires=$(if($_.LeaseExpiryTime){$_.LeaseExpiryTime.ToString('o')});address_state="$($_.AddressState)"}})
    reservations=@($sc|Get-DhcpServerv4Reservation|%{[ordered]@{scope_id="$($_.ScopeId)";name=$_.Name;client_id=$_.ClientId;ip_address="$($_.IPAddress)";description=$_.Description}})
  } | ConvertTo-Json -Depth 5 -Compress
} catch { @{error=$_.Exception.Message} | ConvertTo-Json -Compress }
PS;

function coletar(string $server): array
{
    $remoto = 'powershell -NoProfile -NonInteractive -EncodedCommand '
            . base64_encode(mb_convert_encoding(PS, 'UTF-16LE', 'UTF-8'));
    $cmd = ['sshpass', '-e', 'ssh', '-p', SSH_PORT, '-l', SSH_USER,
            '-o', 'StrictHostKeyChecking=no', '-o', 'UserKnownHostsFile=/dev/null', '-o', 'LogLevel=ERROR',
            '-o', 'ConnectTimeout=15',
            '-o', 'PreferredAuthentications=password', '-o', 'PubkeyAuthentication=no',
            $server, $remoto];

    $p = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null,
                   array_merge(getenv(), ['SSHPASS' => SSH_PASS]));
    if (!is_resource($p)) return ['error' => 'não foi possível iniciar o ssh (sshpass instalado?)'];
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    proc_close($p);

    $r = json_decode(trim($out, "\xEF\xBB\xBF \r\n\t"), true);
    if (!is_array($r))      return ['error' => trim($err) ?: 'saída inválida: ' . substr($out, 0, 200)];
    if (isset($r['error'])) return ['error' => $r['error']];
    return $r;
}

$agora = gmdate('Y-m-d\TH:i:s\Z');
$servers = [];
$falhas = 0;

foreach (SERVERS as $server) {
    $r = coletar($server);
    $ok = !isset($r['error']);
    $falhas += !$ok;
    $servers[] = ['server' => $server, 'status' => $ok ? 'ok' : 'error', 'collected_at' => $agora]
        + ($ok ? [] : ['error' => $r['error']])
        + ['scopes' => $r['scopes'] ?? [], 'leases' => $r['leases'] ?? [], 'reservations' => $r['reservations'] ?? []];
    echo $server, ': ', $ok ? count($r['scopes']) . ' scopes, ' . count($r['leases']) . ' leases, ' . count($r['reservations']) . ' reservas' : 'ERRO - ' . $r['error'], "\n";
}

$json = json_encode(['generated_at' => $agora, 'servers' => $servers],
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);

// escrita atômica: tmp + rename
file_put_contents(OUTPUT . '.tmp', $json) !== false && rename(OUTPUT . '.tmp', OUTPUT)
    or exit("Falha ao gravar " . OUTPUT . "\n");

exit($falhas ? 1 : 0);
