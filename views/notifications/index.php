<?php $evLabels = \App\Services\Notifier::EVENTS; ?>
<div class="split">
  <section class="card">
    <div class="card-h"><h2>Destinatários dos avisos</h2><span class="muted">Cadastrados manualmente · recebem <b>tudo</b> que for feito</span></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Nome</th><th>E-mail</th><th>Como recebe</th><th>Situação</th><?php if ($isFull): ?><th></th><?php endif; ?></tr></thead>
      <tbody>
      <?php foreach ($recipients as $r): ?>
        <tr>
          <td><b><?= e($r['name']) ?></b></td>
          <td class="mono"><?= e($r['email']) ?></td>
          <td><span class="chip <?= $r['hidden'] ? 'warn' : 'info' ?>"><?= $r['hidden'] ? '◌ Oculto (CCO)' : '● Visível (Para)' ?></span></td>
          <td><span class="chip <?= $r['active'] ? 'ok' : 'erro' ?>"><?= $r['active'] ? '✓ Ativo' : '✕ Pausado' ?></span></td>
          <?php if ($isFull): ?><td class="row-actions">
            <form method="post" action="<?= e(url('/notificacoes/' . (int) $r['id'] . '/alternar')) ?>"><?= csrf_field() ?><input type="hidden" name="field" value="hidden"><button class="btn btn-sm"><?= $r['hidden'] ? 'Tornar visível' : 'Ocultar' ?></button></form>
            <form method="post" action="<?= e(url('/notificacoes/' . (int) $r['id'] . '/alternar')) ?>"><?= csrf_field() ?><input type="hidden" name="field" value="active"><button class="btn btn-sm"><?= $r['active'] ? 'Pausar' : 'Ativar' ?></button></form>
            <form method="post" action="<?= e(url('/notificacoes/' . (int) $r['id'] . '/remover')) ?>" data-confirm="Remover este destinatário?"><?= csrf_field() ?><button class="btn btn-sm btn-danger">Remover</button></form>
          </td><?php endif; ?>
        </tr>
      <?php endforeach; ?>
      <?php if (!$recipients): ?><tr><td colspan="5" class="muted">Nenhum destinatário. Sem destinatários, ninguém é avisado das alterações.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
    <?php if (!$isFull): ?><p class="muted small">Você é N2: os endereços aparecem mascarados e só o N3 (acesso total) altera esta lista.</p><?php endif; ?>

    <div class="card-h spaced"><h2>Últimos e-mails</h2>
      <?php if ($isFull): ?><span class="row-actions">
        <form method="post" action="<?= e(url('/notificacoes/teste')) ?>"><?= csrf_field() ?><button class="btn btn-sm">Enviar e-mail de teste</button></form>
        <form method="post" action="<?= e(url('/notificacoes/reenviar')) ?>"><?= csrf_field() ?><button class="btn btn-sm">Reenviar pendentes</button></form></span><?php endif; ?></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Quando</th><th>Assunto</th><th>Para</th><th>CCO</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($queue as $m): ?>
        <tr><td class="mono"><?= e(fmt_dt($m['created_at'], 'd/m H:i')) ?></td><td><?= e($m['subject']) ?></td>
          <td class="num"><?= (int) $m['n_to'] ?></td><td class="num"><?= (int) $m['n_bcc'] ?></td>
          <td><span class="chip <?= $m['status'] === 'sent' ? 'ok' : ($m['status'] === 'failed' ? 'erro' : 'warn') ?>"><?= $m['status'] === 'sent' ? '✓ Enviado' : ($m['status'] === 'failed' ? '✕ Falhou' : '! Pendente') ?></span>
            <?php if ($m['last_error'] && $m['status'] !== 'sent'): ?><div class="muted small"><?= e($m['last_error']) ?></div><?php endif; ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$queue): ?><tr><td colspan="5" class="muted">Nenhum e-mail ainda.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>

  <aside class="grid">
    <?php if ($isFull): ?>
    <form method="post" action="<?= e(url('/notificacoes')) ?>" class="card" autocomplete="off">
      <?= csrf_field() ?>
      <div class="card-h"><h2>Novo destinatário</h2></div>
      <div class="grid">
        <label>Nome<input name="name" required maxlength="120" placeholder="Segurança da Informação"></label>
        <label>E-mail<input type="email" name="email" required maxlength="190" placeholder="seg-info@empresa.com.br"></label>
        <label class="check"><input type="checkbox" name="hidden" value="1"> <span><b>E-mail oculto (CCO)</b><br><span class="muted small">Recebe o aviso, mas ninguém — nem os outros destinatários — enxerga esse endereço.</span></span></label>
        <button class="btn btn-primary" type="submit">Cadastrar</button>
      </div>
    </form>
    <?php endif; ?>
    <section class="card">
      <div class="card-h"><h2>Quando o e-mail é enviado</h2></div>
      <ul class="how">
        <?php foreach (['usuario.alterado', 'usuario.falha', 'acesso.negado', 'destinatario.criado', 'destinatario.alterado', 'destinatario.removido'] as $ev): ?><li><?= e($evLabels[$ev]) ?></li><?php endforeach; ?>
      </ul>
      <p class="muted small">Logins comuns e consultas ficam só na auditoria, para não virar spam.</p>
    </section>
  </aside>
</div>
