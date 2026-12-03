<section class="section">
  <div class="container narrow center">
    <h1><?= (int)$status ?> — <?= e($title) ?></h1>
    <p class="muted pre-line"><?= e($message) ?></p>
    <p><a class="btn btn-primary" href="<?= e(url('/')) ?>">Voltar ao início</a></p>
  </div>
</section>
