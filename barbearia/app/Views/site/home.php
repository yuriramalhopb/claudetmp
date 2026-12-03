<?php
$shop = (string)setting('shop_name');
$wa = (string)setting('shop_whatsapp', '');
$ig = (string)setting('shop_instagram', '');
?>
<section class="hero">
  <div class="container">
    <h1><?= e((string)setting('shop_tagline')) ?></h1>
    <p><?= e((string)setting('shop_about')) ?></p>
    <div class="row">
      <a class="btn btn-primary" href="<?= e(url('/agendar')) ?>">Agendar meu horário</a>
      <?php if ($stats && (int)$stats['total'] > 0): ?>
        <span class="muted"><span class="stars"><?= e(star_html((float)$stats['avg'])) ?></span> <?= e(num($stats['avg'], 1)) ?> · <?= (int)$stats['total'] ?> avaliações</span>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="section" id="servicos">
  <div class="container">
    <h2>Serviços e preços</h2>
    <?php if (!$services): ?><p class="muted">Em breve.</p><?php endif; ?>
    <div class="grid c2">
      <?php foreach ($services as $cat => $items): ?>
        <div class="card">
          <h3><?= e($cat) ?></h3>
          <?php foreach ($items as $s): ?>
            <div class="svc">
              <div>
                <strong><?= e($s['name']) ?></strong>
                <div class="muted small"><?= (int)$s['duration_min'] ?> min<?= $s['description'] ? ' · ' . e($s['description']) : '' ?></div>
              </div>
              <div class="price"><?= e(money($s['price'])) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <p class="mt"><a class="btn btn-primary" href="<?= e(url('/agendar')) ?>">Escolher serviço e horário</a></p>
  </div>
</section>

<?php if ($barbers): ?>
<section class="section" id="equipe">
  <div class="container">
    <h2>Nossa equipe</h2>
    <div class="grid c4">
      <?php foreach ($barbers as $b): ?>
        <div class="card team-card">
          <?php if ($b['photo']): ?><img class="avatar" src="<?= e(upload_url($b['photo'])) ?>" alt="<?= e($b['name']) ?>">
          <?php else: ?><div class="avatar"><?= e(mb_substr($b['name'], 0, 1)) ?></div><?php endif; ?>
          <h3><?= e($b['name']) ?></h3>
          <?php if ($b['rating']): ?><div class="stars"><?= e(star_html((float)$b['rating'])) ?> <span class="muted small"><?= e(num($b['rating'], 1)) ?></span></div><?php endif; ?>
          <p class="muted small"><?= e((string)$b['bio']) ?></p>
          <a class="btn btn-sm" href="<?= e(url('/agendar?barbeiro=' . (int)$b['id'])) ?>">Agendar com <?= e(explode(' ', $b['name'])[0]) ?></a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($gallery): ?>
<section class="section">
  <div class="container">
    <h2>Nossos cortes</h2>
    <div class="gallery">
      <?php foreach ($gallery as $g): ?>
        <img src="<?= e(upload_url($g['image'])) ?>" alt="<?= e((string)($g['caption'] ?: 'Corte realizado na barbearia')) ?>" loading="lazy">
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($reviews): ?>
<section class="section">
  <div class="container">
    <h2>Quem já cortou aqui</h2>
    <div class="grid c3">
      <?php foreach ($reviews as $r): ?>
        <div class="card">
          <div class="stars"><?= e(star_html((float)$r['rating'])) ?></div>
          <p>“<?= e($r['comment']) ?>”</p>
          <div class="muted small"><?= e(explode(' ', $r['cname'])[0]) ?> · com <?= e($r['bname']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section" id="contato">
  <div class="container grid c2">
    <div class="card">
      <h2>Horário de funcionamento</h2>
      <p class="pre-line"><?= e((string)setting('shop_hours_text')) ?></p>
    </div>
    <div class="card">
      <h2>Onde estamos</h2>
      <?php if (setting('shop_address')): ?><p>📍 <?= e((string)setting('shop_address')) ?></p><?php endif; ?>
      <?php if (setting('shop_phone')): ?><p>📞 <a href="tel:<?= e(preg_replace('/\D+/', '', (string)setting('shop_phone'))) ?>"><?= e((string)setting('shop_phone')) ?></a></p><?php endif; ?>
      <div class="row">
        <?php if (setting('shop_maps_url')): ?><a class="btn btn-sm" href="<?= e((string)setting('shop_maps_url')) ?>" target="_blank" rel="noopener">Como chegar</a><?php endif; ?>
        <?php if ($wa !== ''): ?><a class="btn btn-sm" href="<?= e(wa_link($wa)) ?>" target="_blank" rel="noopener">Chamar no WhatsApp</a><?php endif; ?>
        <?php if ($ig !== ''): ?><a class="btn btn-sm" href="https://instagram.com/<?= e($ig) ?>" target="_blank" rel="noopener">Instagram</a><?php endif; ?>
      </div>
    </div>
  </div>
</section>
