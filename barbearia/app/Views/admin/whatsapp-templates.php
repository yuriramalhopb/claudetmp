<div class="page-head"><h1>Modelos de mensagem</h1><a class="btn btn-ghost" href="<?= e(url('/admin/whatsapp')) ?>">← WhatsApp</a></div>
<div class="card mb">
  <p><strong>Variáveis:</strong> <code>{nome}</code> <code>{nome_completo}</code> <code>{barbearia}</code> <code>{servicos}</code> <code>{barbeiro}</code> <code>{data}</code> <code>{hora}</code> <code>{dia_semana}</code> <code>{total}</code> <code>{link}</code> (ver/remarcar/cancelar) <code>{link_avaliacao}</code> <code>{link_agendar}</code> <code>{endereco}</code> — nos avisos à equipe também <code>{cliente}</code> e <code>{telefone}</code>.</p>
  <?php if ($mode === 'cloud'): ?>
    <p class="muted small">Cloud API (Meta): fora da janela de 24h só modelos aprovados na Meta podem ser enviados. Preencha o "nome do modelo na Meta" e quantas variáveis ele usa, na ordem: {{1}}=nome, {{2}}=serviços, {{3}}=barbeiro, {{4}}=data, {{5}}=hora, {{6}}=link, {{7}}=barbearia, {{8}}=total. Sem nome de modelo, o texto livre é enviado (só funciona se o cliente falou com você nas últimas 24h).</p>
  <?php endif; ?>
</div>
<form method="post" action="<?= e(url('/admin/whatsapp/modelos')) ?>">
  <?= csrf_field() ?>
  <?php foreach ($rows as $t): ?>
    <div class="card mb">
      <div class="row between"><h3 style="margin:0"><?= e($t['label']) ?></h3>
        <label class="check" style="margin:0"><input type="checkbox" name="tpl[<?= e($t['code']) ?>][enabled]" value="1"<?= $t['enabled'] ? ' checked' : '' ?>> <span>Ativo</span></label></div>
      <textarea name="tpl[<?= e($t['code']) ?>][body]" rows="5" maxlength="2000" style="margin-top:8px"><?= e($t['body']) ?></textarea>
      <?php if ($mode === 'cloud'): ?>
        <div class="grid c2 mt">
          <label class="field"><span>Nome do modelo na Meta (opcional)</span><input type="text" name="tpl[<?= e($t['code']) ?>][wa_template]" value="<?= e((string)$t['wa_template']) ?>" pattern="[a-z0-9_]*" placeholder="confirmacao_agendamento"></label>
          <label class="field"><span>Nº de variáveis do modelo</span><input type="number" name="tpl[<?= e($t['code']) ?>][wa_params]" value="<?= (int)$t['wa_params'] ?>" min="0" max="8"></label>
        </div>
      <?php endif; ?>
      <button class="btn btn-sm btn-ghost" type="submit" formaction="<?= e(url('/admin/whatsapp/modelos/' . $t['code'] . '/restaurar')) ?>" data-confirm="Restaurar o texto original deste modelo?">Restaurar texto original</button>
    </div>
  <?php endforeach; ?>
  <button class="btn btn-primary" type="submit">Salvar todos os modelos</button>
</form>
