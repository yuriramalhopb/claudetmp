<div class="page-head"><h1>Campanha de WhatsApp</h1><a class="btn btn-ghost" href="<?= e(url('/admin/whatsapp')) ?>">← WhatsApp</a></div>
<form method="post" action="<?= e(url('/admin/whatsapp/campanha')) ?>" class="card" style="max-width:680px" data-nodisable>
  <?= csrf_field() ?>
  <label class="field"><span>Para quem</span>
    <select name="segment">
      <?php foreach (['all' => 'Todos os clientes que aceitam mensagens', 'inactive' => 'Clientes sumidos (sem visita há N dias)', 'birthday' => 'Aniversariantes do mês', 'new' => 'Novos clientes (últimos 30 dias)'] as $k => $v): ?>
        <option value="<?= e($k) ?>"<?= old('segment', 'all') === $k ? ' selected' : '' ?>><?= e($v) ?></option>
      <?php endforeach; ?>
    </select></label>
  <?= field('Dias sem visita (para "sumidos")', 'days', '45', ['type' => 'number', 'min' => 7]) ?>
  <?= area('Mensagem — use {nome} para o primeiro nome', 'text', $sample, 5, ['maxlength' => 1000, 'required' => 'required']) ?>
  <p class="hint">Só recebem clientes que aceitaram mensagens e não estão bloqueados. Máximo de 500 por envio. Respeita o horário de silêncio. Evite spam: mensagens indesejadas levam ao bloqueio do número.</p>
  <div class="form-actions">
    <button class="btn" type="submit" name="action" value="preview">Ver quantos receberiam</button>
    <button class="btn btn-primary" type="submit" name="action" value="send" data-confirm="Colocar a campanha na fila de envio?"><?= $mode === 'manual' ? 'Gerar mensagens (envio manual)' : 'Enviar campanha' ?></button>
  </div>
</form>
