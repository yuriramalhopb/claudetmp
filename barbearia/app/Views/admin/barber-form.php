<div class="page-head"><h1><?= $b ? 'Editar profissional' : 'Novo profissional' ?></h1></div>
<form method="post" action="<?= e(url($b ? '/admin/equipe/' . $b['id'] : '/admin/equipe')) ?>" enctype="multipart/form-data" class="grid c2" data-nodisable>
  <?= csrf_field() ?>
  <div class="card">
    <h3>Dados</h3>
    <?= field('Nome', 'name', $b['name'] ?? '', ['required' => true, 'maxlength' => 120]) ?>
    <?= field('Apresentação (aparece no site)', 'bio', $b['bio'] ?? '', ['maxlength' => 500]) ?>
    <?= field('WhatsApp do profissional (recebe aviso de novos agendamentos)', 'phone', $b && $b['phone'] ? \App\Services\Phone::format($b['phone']) : '', ['type' => 'tel', 'data-phone' => true]) ?>
    <div class="grid c2">
      <?= field('Comissão (%)', 'commission_pct', $b ? num($b['commission_pct'], 1) : '50', ['inputmode' => 'decimal', 'required' => true]) ?>
      <?= field('Ordem', 'sort_order', $b['sort_order'] ?? 0, ['type' => 'number']) ?>
    </div>
    <label class="field"><span>Foto</span><input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
    <?php if ($b && $b['photo']): ?>
      <img class="avatar" src="<?= e(upload_url($b['photo'])) ?>" alt="">
      <?= check('Remover foto atual', 'remove_photo', false) ?>
    <?php endif; ?>
    <?= check('Aceita agendamento online (site/app)', 'accepts_online', $b ? (bool)$b['accepts_online'] : true) ?>
    <?= check('Ativo', 'active', $b ? (bool)$b['active'] : true) ?>
  </div>

  <div class="card">
    <h3>Serviços que realiza</h3>
    <p class="hint">Deixe o preço/duração em branco para usar o padrão do serviço.</p>
    <?php $cat = ''; foreach ($services as $s): $l = $linked[(int)$s['id']] ?? null; $on = $newBarber ? true : (bool)$l; ?>
      <?php if ($s['category'] !== $cat): $cat = $s['category']; ?><div class="cat-title"><?= e($cat) ?></div><?php endif; ?>
      <div class="row" style="margin-bottom:6px">
        <label class="check" style="flex:1;min-width:160px;margin:0"><input type="checkbox" name="svc[<?= (int)$s['id'] ?>]" value="1"<?= $on ? ' checked' : '' ?>> <span><?= e($s['name']) ?> <span class="muted small">(<?= e(money($s['price'])) ?> · <?= (int)$s['duration_min'] ?>min)</span></span></label>
        <input type="text" name="price[<?= (int)$s['id'] ?>]" value="<?= e($l && $l['price'] !== null ? num($l['price']) : '') ?>" placeholder="R$" inputmode="decimal" style="width:90px;min-height:36px">
        <input type="number" name="dur[<?= (int)$s['id'] ?>]" value="<?= e($l && $l['duration_min'] !== null ? $l['duration_min'] : '') ?>" placeholder="min" min="5" max="600" style="width:80px;min-height:36px">
      </div>
    <?php endforeach; ?>
  </div>

  <div class="card" style="grid-column:1/-1">
    <h3>Horário de trabalho</h3>
    <p class="hint">Até 2 turnos por dia (ex.: manhã e tarde, com intervalo de almoço). Deixe em branco os dias de folga.</p>
    <div class="hours-grid">
      <?php foreach ([1, 2, 3, 4, 5, 6, 0] as $wd): $h = $hours[$wd] ?? []; ?>
        <strong><?= e(ucfirst(WEEKDAYS[$wd])) ?></strong>
        <?php for ($i = 0; $i < 2; $i++): ?>
          <input type="time" name="hours[<?= $wd ?>][<?= $i ?>][start]" value="<?= e($h[$i][0] ?? '') ?>" aria-label="Início turno <?= $i + 1 ?>">
          <input type="time" name="hours[<?= $wd ?>][<?= $i ?>][end]" value="<?= e($h[$i][1] ?? '') ?>" aria-label="Fim turno <?= $i + 1 ?>">
        <?php endfor; ?>
      <?php endforeach; ?>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Salvar profissional</button><a class="btn btn-ghost" href="<?= e(url('/admin/equipe')) ?>">Cancelar</a></div>
  </div>
</form>
