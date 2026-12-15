<?php
// Uso: php coletar_dhcp.php   (PHP 7.4+, Windows, com mbstring)
if (PHP_SAPI !== 'cli') exit("Somente CLI\n");

const DHCP_USER = 'INTRAJUS\\usuario';
const DHCP_PASS = 'senha';
const SERVERS   = ['darin-brath.intrajus.tjrn', 'lynne-stepro.intrajus.tjrn'];
const OUTPUT    = 'C:\\xampp\\htdocs\\dhcp\\dhcpsnapshot\\dhcp-snapshot.json';

// Transporte: o DHCP do Windows só é acessível via CIM/RPC, então o PS roda aqui dentro.
// Credenciais vão por variável de ambiente (não aparecem na linha de comando).
const PS = <<<'PS'
$ErrorActionPreference='Stop'; $ProgressPreference='SilentlyContinue'
[Console]::OutputEncoding=[Text.Encoding]::UTF8
try {
  $cred=New-Object PSCredential($env:DHCP_USER,(ConvertTo-SecureString $env:DHCP_PASS -AsPlainText -Force))
  $s=New-CimSession -ComputerName $env:DHCP_SERVER -Credential $cred
  try {
    $sc=@(Get-DhcpServerv4Scope -CimSession $s)
    [ordered]@{
      scopes=@($sc|%{[ordered]@{scope_id="$($_.ScopeId)";name=$_.Name;start_ip="$($_.StartRange)";end_ip="$($_.EndRange)";subnet_mask="$($_.SubnetMask)";state="$($_.State)"}})
      leases=@($sc|Get-DhcpServerv4Lease -CimSession $s|%{[ordered]@{scope_id="$($_.ScopeId)";hostname=$_.HostName;client_id=$_.ClientId;ip_address="$($_.IPAddress)";lease_expires=$(if($_.LeaseExpiryTime){$_.LeaseExpiryTime.ToString('o')});address_state="$($_.AddressState)"}})
      reservations=@($sc|Get-DhcpServerv4Reservation -CimSession $s|%{[ordered]@{scope_id="$($_.ScopeId)";name=$_.Name;client_id=$_.ClientId;ip_address="$($_.IPAddress)";description=$_.Description}})
    } | ConvertTo-Json -Depth 5 -Compress
  } finally { Remove-CimSession $s }
} catch { @{error=$_.Exception.Message} | ConvertTo-Json -Compress }
PS;

function coletar(string $server): array
{
    $cmd = ['powershell', '-NoProfile', '-NonInteractive', '-EncodedCommand',
            base64_encode(mb_convert_encoding(PS, 'UTF-16LE', 'UTF-8'))];
    $env = array_merge(getenv(), ['DHCP_USER' => DHCP_USER, 'DHCP_PASS' => DHCP_PASS, 'DHCP_SERVER' => $server]);

    $p = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env);
    if (!is_resource($p)) return ['error' => 'não foi possível iniciar o powershell'];
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]);
    stream_get_contents($pipes[2]);
    proc_close($p);

    $r = json_decode(trim($out), true);
    if (!is_array($r))      return ['error' => 'saída inválida: ' . substr($out, 0, 200)];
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
