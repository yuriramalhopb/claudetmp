<h1>Aparência</h1>
<p class="muted">Escolha as cores do site. A mudança vale na hora para todos (site, painel, app instalado e e-mails). Use "Ver prévia" para conferir antes de aplicar.</p>
<form method="post" action="/admin/aparencia">
    <?= $csrf->field() ?>
    <div class="theme-grid">
        <?php foreach ($themes as $key => $t): ?>
            <label class="theme-card">
                <input type="radio" name="theme" value="<?= e($key) ?>"<?= checked($key === $current) ?>>
                <strong><?= e($t['label']) ?><?= $key === $current ? ' · em uso' : '' ?></strong>
                <span class="theme-swatches" aria-hidden="true">
                    <span class="sw" data-color="<?= e($t['bg']) ?>"></span>
                    <span class="sw" data-color="<?= e($t['card']) ?>"></span>
                    <span class="sw" data-color="<?= e($t['primary']) ?>"></span>
                    <span class="sw" data-color="<?= e($t['accent']) ?>"></span>
                    <span class="sw" data-color="<?= e($t['text']) ?>"></span>
                </span>
                <small class="muted"><?= e($t['desc']) ?></small>
                <span class="actions"><a class="btn btn-sm btn-ghost" href="/?tema=<?= e($key) ?>" target="_blank" rel="noopener">Ver prévia ↗</a></span>
            </label>
        <?php endforeach; ?>
    </div>
    <p><button class="btn btn-primary" type="submit">Aplicar tema</button></p>
</form>
