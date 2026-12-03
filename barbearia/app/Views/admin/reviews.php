<div class="page-head"><h1>Avaliações</h1></div>
<?php if ($summary): ?>
<div class="grid c4 mb">
  <?php foreach ($summary as $s): ?><div class="card kpi"><div class="l"><?= e($s['name']) ?></div><div class="v"><?= e(num($s['avg'], 1)) ?> ★</div><div class="muted small"><?= (int)$s['total'] ?> avaliações</div></div><?php endforeach; ?>
</div>
<?php endif; ?>
<div class="card">
  <p class="muted small">Notas 1 e 2 ficam ocultas até você publicar (você pode conversar com o cliente antes). Só avaliações publicadas com comentário e nota 4+ aparecem na página inicial.</p>
  <?php if (!$rows): ?><p class="muted">Ainda não há avaliações.</p><?php endif; ?>
  <?php foreach ($rows as $r): ?>
    <div class="svc">
      <div>
        <span class="stars"><?= e(star_html((float)$r['rating'])) ?></span> <strong><?= e($r['cname']) ?></strong> <span class="muted small">→ <?= e($r['bname']) ?> · <?= e(fdate($r['created_at'], 'd/m/Y')) ?></span>
        <?php if ($r['comment']): ?><div>“<?= e($r['comment']) ?>”</div><?php endif; ?>
      </div>
      <?php if (\App\Core\Auth::is('admin')): ?>
        <form method="post" action="<?= e(url('/admin/avaliacoes/' . $r['id'] . '/publicar')) ?>" class="inline-form"><?= csrf_field() ?>
          <button class="btn btn-sm <?= $r['published'] ? '' : 'btn-primary' ?>" type="submit"><?= $r['published'] ? 'Ocultar' : 'Publicar' ?></button></form>
      <?php else: ?><span class="badge"><?= $r['published'] ? 'publicada' : 'oculta' ?></span><?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
