<?php use App\Directory\AttributeCatalog; $a = $u['attrs']; ?>
<?php if ($block): ?><div class="readonly-banner"><b>Somente leitura.</b> <?= e($block) ?></div><?php endif; ?>
<div class="split">
  <section class="card">
    <div class="card-h">
      <h2><?= e($a['displayName'] ?: $u['sam']) ?> <span class="chip <?= $u['enabled'] ? 'ok' : 'erro' ?>"><?= $u['enabled'] ? '✓ Ativo' : '✕ Desativado' ?></span></h2>
      <?php if (!$block): ?><a class="btn btn-primary btn-sm" href="<?= e(url('/usuarios/' . rawurlencode($u['sam']) . '/editar')) ?>">Editar perfil</a><?php endif; ?>
    </div>
    <?php foreach (AttributeCatalog::sections() as $section => $keys): ?>
      <div class="sec-title"><?= e($section) ?></div>
      <dl class="kv sec-kv">
        <?php foreach ($keys as $k): ?><dt><?= e(AttributeCatalog::label($k)) ?></dt><dd><?= $a[$k] === '' ? '<span class="muted">—</span>' : nl2br(e($a[$k])) ?></dd><?php endforeach; ?>
      </dl>
    <?php endforeach; ?>
  </section>
  <aside class="grid">
    <section class="card">
      <div class="card-h"><h2>Diretório</h2></div>
      <dl class="kv">
        <dt>DN</dt><dd class="mono"><?= e($u['dn']) ?></dd>
        <dt>Criado em</dt><dd><?= e(fmt_dt($u['created'])) ?></dd>
        <dt>Alterado em</dt><dd><?= e(fmt_dt($u['changed'])) ?></dd>
        <dt>Último logon</dt><dd><?= e(fmt_dt($u['last_logon'])) ?></dd>
        <dt>Grupos</dt><dd><?= $u['groups'] ? e(implode(', ', array_slice($u['groups'], 0, 10))) : '—' ?></dd>
      </dl>
    </section>
    <section class="card">
      <div class="card-h"><h2>Histórico de alterações</h2></div>
      <?php if (!$history): ?><p class="muted">Nenhuma alteração registrada por este sistema.</p><?php endif; ?>
      <ol class="timeline">
      <?php foreach ($history as $h): ?>
        <li class="tl-<?= e($h['result']) ?>"><span class="tl-dot" aria-hidden="true"><?= $h['result'] === 'ok' ? '✎' : '!' ?></span>
          <div><div class="tl-t"><?= e($h['attribute'] ? AttributeCatalog::label($h['attribute']) : 'Falha no AD') ?></div>
          <div class="tl-m"><?= e(fmt_dt($h['created_at'], 'd/m/Y H:i')) ?> · <?= e($h['actor_name'] ?: $h['actor_sam']) ?></div>
          <?php if ($h['attribute']): ?><div class="diff"><del><?= e($h['old_value'] === '' ? '(vazio)' : $h['old_value']) ?></del><ins><?= e($h['new_value'] === '' ? '(vazio)' : $h['new_value']) ?></ins></div><?php endif; ?></div></li>
      <?php endforeach; ?>
      </ol>
    </section>
  </aside>
</div>
