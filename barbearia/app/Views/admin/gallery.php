<div class="page-head"><h1>Galeria de cortes</h1></div>
<div class="card mb">
  <form method="post" action="<?= e(url('/admin/galeria')) ?>" enctype="multipart/form-data" class="row" data-nodisable>
    <?= csrf_field() ?>
    <label class="field" style="margin:0"><span>Fotos (JPG, PNG ou WebP — até 12 por vez)</span><input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required></label>
    <label class="field" style="margin:0"><span>Legenda (opcional)</span><input type="text" name="caption" maxlength="190"></label>
    <button class="btn btn-primary" type="submit" style="align-self:flex-end">Enviar</button>
  </form>
</div>
<div class="gallery">
  <?php foreach ($rows as $g): ?>
    <div class="card" style="padding:8px">
      <img src="<?= e(upload_url($g['image'])) ?>" alt="<?= e((string)$g['caption']) ?>" loading="lazy">
      <div class="small muted" style="margin:6px 0"><?= e((string)$g['caption']) ?></div>
      <form method="post" action="<?= e(url('/admin/galeria/' . $g['id'] . '/excluir')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit" data-confirm="Remover esta foto?">Remover</button></form>
    </div>
  <?php endforeach; ?>
</div>
<?php if (!$rows): ?><p class="muted">Nenhuma foto ainda. As fotos aparecem na página inicial do site.</p><?php endif; ?>
