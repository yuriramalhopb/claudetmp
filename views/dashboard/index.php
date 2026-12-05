<?php
use App\Services\Stats;

$first = explode(' ', trim($user['name']))[0];
$hour = (int) date('G');
$hello = $hour < 12 ? 'Bom dia' : ($hour < 18 ? 'Boa tarde' : 'Boa noite');
$pl = static fn(int $n, string $one, string $many): string => $n . ' ' . ($n === 1 ? $one : $many);
$nRec = $rec['visible'] + $rec['hidden'];
$mailLog = env('MAIL_DRIVER', 'log') !== 'smtp';
$problems = [];
if (!$adOnline) { $problems[] = 'Sem conexão com o Active Directory: não é possível alterar usuários agora.'; }
if (!$chain['ok']) { $problems[] = 'A trilha de auditoria foi adulterada a partir do registro #' . (int) $chain['broken_id'] . '. Acione a segurança da informação.'; }
$list = static function (array $rows, string $empty) { ?>
  <?php if (!$rows): ?><p class="empty"><?= e($empty) ?></p><?php endif; ?>
  <ul class="recent">
  <?php foreach ($rows as $r): ?>
    <li>
      <a class="who" href="<?= e(url('/usuarios/' . rawurlencode((string) $r['target']))) ?>"><?= e($r['target']) ?></a>
      <span class="what"><?= e(implode(', ', $r['attrs'])) ?></span>
      <span class="when"><?= e(ago($r['at'])) ?></span>
      <?php if ($r['reason']): ?><span class="why"><?= e($r['reason']) ?></span><?php endif; ?>
    </li>
  <?php endforeach; ?>
  </ul>
<?php };
?>
<div class="home">
  <?php foreach ($problems as $p): ?><div class="banner" role="alert">✕ <?= e($p) ?></div><?php endforeach; ?>

  <header class="hello">
    <h1><?= e($hello) ?>, <?= e($first) ?></h1>
    <p>Qual usuário você quer ver ou alterar?</p>
    <form method="get" action="<?= e(url('/usuarios')) ?>" role="search" class="bigsearch">
      <input type="search" name="q" placeholder="Nome, logon, e-mail, departamento ou cargo" aria-label="Buscar usuário" autocomplete="off" autofocus>
      <button class="btn btn-primary" type="submit">Buscar</button>
    </form>
  </header>

  <div class="two">
    <section class="box" aria-labelledby="h-mine">
      <h2 id="h-mine">Minhas últimas alterações</h2>
      <?php $list($mine, 'Você ainda não alterou nenhum usuário.'); ?>
    </section>
    <section class="box" aria-labelledby="h-team">
      <h2 id="h-team">Últimas da equipe</h2>
      <?php $list($team, 'Nenhuma alteração de outros operadores.'); ?>
    </section>
  </div>

  <div class="two wide-left">
    <section class="box" aria-labelledby="h-q">
      <h2 id="h-q">Qualidade do cadastro</h2>
      <?php if (!empty($quality['error']) || !$quality['total']): ?><p class="empty">Não foi possível calcular agora.</p>
      <?php else: ?>
      <p class="sub"><?= number_format($quality['total'], 0, ',', '.') ?> contas ativas. Quantas estão com cada campo preenchido:</p>
      <ul class="quality">
      <?php foreach (Stats::QUALITY as $attr => $label): $miss = (int) ($quality['missing'][$attr] ?? 0); $ok = $quality['total'] - $miss; $pct = (int) floor($ok / $quality['total'] * 100); ?>
        <li>
          <span class="ql"><?= e($label) ?></span>
          <svg class="qb" viewBox="0 0 100 8" preserveAspectRatio="none" role="img" aria-label="<?= $pct ?>% preenchido"><rect class="t" width="100" height="8" rx="4"/><rect class="f <?= $pct >= 95 ? 'good' : ($pct >= 80 ? 'warn' : 'bad') ?>" width="<?= $pct ?>" height="8" rx="4"/></svg>
          <span class="qn"><?= $pct ?>%</span>
          <?php if ($miss): ?><a class="qa" href="<?= e(url('/usuarios?falta=' . $attr)) ?>">ver <?= $miss ?> sem <?= e(mb_strtolower($label)) ?></a><?php else: ?><span class="qa done">✓ completo</span><?php endif; ?>
        </li>
      <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>

    <div class="stack">
      <section class="box" aria-labelledby="h-a">
        <h2 id="h-a">Auditoria e segurança <small>7 dias</small></h2>
        <dl class="nums">
          <div><dd><?= $week['changes'] ?></dd><dt>alterações</dt></div>
          <div><dd><?= $week['accounts'] ?></dd><dt>contas</dt></div>
          <div><dd class="<?= $week['suspicious'] ? 'neg' : '' ?>"><?= $week['suspicious'] ?></dd><dt>eventos de segurança</dt></div>
          <div><dd class="<?= $week['fails'] ? 'neg' : '' ?>"><?= $week['fails'] ?></dd><dt>recusadas pelo AD</dt></div>
        </dl>
        <?php if (!$attention): ?><p class="okline">✓ Nada exige atenção.</p><?php endif; ?>
        <ul class="att">
          <?php foreach (array_slice($attention, 0, 4) as $a): ?>
            <li class="<?= $a['level'] ?>"><a href="<?= e(url($a['href'])) ?>"><?= e($a['text']) ?></a></li>
          <?php endforeach; ?>
        </ul>
        <p class="foot-l"><span class="<?= $chain['ok'] ? 'okline' : 'negline' ?>"><?= $chain['ok'] ? '✓ Trilha íntegra' : '✕ Trilha adulterada' ?></span> · <?= number_format($chain['checked'], 0, ',', '.') ?> registros · <a href="<?= e(url('/auditoria')) ?>">Abrir auditoria</a></p>
      </section>

      <section class="box" aria-labelledby="h-m">
        <h2 id="h-m">Avisos por e-mail</h2>
        <p class="sub"><?= $nRec ? $pl($rec['visible'], 'destinatário', 'destinatários') . ' (Para) e ' . $rec['hidden'] . ' oculto(s) (CCO)' : '<span class="neg">Nenhum destinatário ativo: ninguém é avisado.</span>' ?>
          · <?= $queue ? '<span class="neg">' . $pl($queue, 'aviso não entregue', 'avisos não entregues') . '</span>' : 'fila em dia' ?><?= $mailLog ? ' · modo log (não envia de verdade)' : '' ?></p>
        <ul class="mails">
          <?php foreach ($mails as $m): ?>
            <li><span class="ms"><?= e($m['subject']) ?></span><span class="chip <?= $m['status'] === 'sent' ? 'ok' : 'erro' ?>"><?= $m['status'] === 'sent' ? '✓ enviado' : '✕ pendente' ?></span><span class="when"><?= e(ago($m['sent_at'] ?: $m['created_at'])) ?></span></li>
          <?php endforeach; ?>
        </ul>
        <p class="foot-l"><a href="<?= e(url('/notificacoes')) ?>">Gerenciar destinatários e envios</a></p>
      </section>
    </div>
  </div>
</div>
