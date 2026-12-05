<?php use App\Directory\AttributeCatalog; $self = url('/usuarios/' . rawurlencode($u['sam'])); ?>
<form method="post" action="<?= e($self . '/editar') ?>" class="split" autocomplete="off">
  <?= csrf_field() ?>
  <input type="hidden" name="version" value="<?= e($version) ?>">
  <section class="card">
    <div class="card-h"><h2>Editar perfil de <?= e($u['attrs']['displayName'] ?: $u['sam']) ?></h2><a href="<?= e($self) ?>" class="small">← voltar sem salvar</a></div>
    <?php if ($errors): ?><ul class="errors" role="alert"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul><?php endif; ?>

    <?php foreach (AttributeCatalog::sections() as $section => $keys): ?>
      <div class="sec-title"><?= e($section) ?></div>
      <div class="fields">
      <?php foreach ($keys as $k): $f = AttributeCatalog::FIELDS[$k]; $wide = in_array($f['type'], ['multiline'], true) || $k === 'description' || $k === 'displayName'; ?>
        <div class="field<?= $wide ? ' wide' : '' ?>">
          <label for="f_<?= e($k) ?>"><?= e($f['label']) ?><?= !empty($f['required']) ? ' *' : '' ?><?= !empty($f['sensitive']) ? '<span class="tag">sensível</span>' : '' ?></label>
          <?php if ($f['type'] === 'multiline'): ?>
            <textarea id="f_<?= e($k) ?>" name="f[<?= e($k) ?>]" maxlength="<?= (int) $f['max'] ?>" data-orig="<?= e($u['attrs'][$k]) ?>"><?= e($values[$k] ?? '') ?></textarea>
          <?php else: ?>
            <input id="f_<?= e($k) ?>" name="f[<?= e($k) ?>]" value="<?= e($values[$k] ?? '') ?>" maxlength="<?= (int) $f['max'] ?>" data-orig="<?= e($u['attrs'][$k]) ?>"
              <?= $f['type'] === 'email' ? 'type="email"' : 'type="text"' ?>>
          <?php endif; ?>
          <?php if ($k === 'sAMAccountName'): ?><div class="hint">Até 20 caracteres. Mudar o logon afeta o login e mapeamentos de rede do usuário.</div><?php endif; ?>
          <?php if ($k === 'st'): ?><div class="hint">Sigla com 2 letras, ex.: SP.</div><?php endif; ?>
        </div>
      <?php endforeach; ?>
      </div>
    <?php endforeach; ?>

    <div class="sec-title">Justificativa (obrigatória, vai para a auditoria e para o e-mail)</div>
    <div class="fields">
      <div class="field wide"><label for="reason">Motivo da alteração * <span class="counter" id="reason-count"></span></label>
        <textarea id="reason" name="reason" required minlength="10" maxlength="500" placeholder="Ex.: Casamento — atualização do sobrenome conforme solicitação do RH."><?= e($reason) ?></textarea></div>
      <div class="field"><label for="ticket">Nº do chamado (opcional)</label><input id="ticket" name="ticket" value="<?= e($ticket) ?>" maxlength="40" placeholder="CH-12345"></div>
      <div class="field"><label><span class="hint">Confirmações</span></label>
        <label class="check"><input type="checkbox" name="confirm_sam" value="1"> <span>Estou ciente de que alterar o <b>logon</b> tem impacto no usuário</span></label></div>
    </div>
    <div class="sticky-save">
      <button class="btn btn-primary" type="submit">Gravar no AD e avisar por e-mail</button>
      <a class="btn" href="<?= e($self) ?>">Cancelar</a>
    </div>
  </section>
  <aside class="grid">
    <section class="card">
      <div class="card-h"><h2>O que vai acontecer</h2></div>
      <ol class="how">
        <li>Os campos são validados e comparados com o AD.</li>
        <li>As diferenças são gravadas no AD com a conta de serviço.</li>
        <li>Cada atributo (de → para) entra na <b>auditoria</b> com seu nome, IP e justificativa.</li>
        <li>Todos os destinatários cadastrados recebem o e-mail — os marcados como <b>ocultos</b> vão em CCO.</li>
      </ol>
    </section>
    <section class="card"><div class="card-h"><h2>Conta</h2></div>
      <dl class="kv"><dt>DN</dt><dd class="mono"><?= e($u['dn']) ?></dd><dt>Alterado em</dt><dd><?= e(fmt_dt($u['changed'])) ?></dd></dl></section>
  </aside>
</form>
