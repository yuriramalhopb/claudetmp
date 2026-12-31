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

<form class="card form" method="post" action="/admin/aparencia/capa" enctype="multipart/form-data">
    <h2>Foto de capa</h2>
    <p class="muted">É a imagem grande do topo da página inicial. Use uma foto deitada da turma na trilha (ideal: 2000 px de largura ou mais).</p>
    <?= $csrf->field() ?>
    <?php if ($heroPreview && $heroMode !== 'art'): ?><img class="cover-preview" src="<?= e($heroPreview) ?>" alt="Capa atual"><?php endif; ?>
    <label class="check"><input type="radio" name="hero_mode" value="auto"<?= checked($heroMode === 'auto') ?>> Usar foto (a enviada abaixo ou, sem ela, a mais recente da galeria)</label>
    <label class="check"><input type="radio" name="hero_mode" value="art"<?= checked($heroMode === 'art') ?>> Usar a ilustração de montanhas</label>
    <label>Enviar foto de capa (JPG, PNG ou WEBP)
        <input type="file" name="hero" accept="image/jpeg,image/png,image/webp">
    </label>
    <?php if ($heroUploaded): ?><label class="check"><input type="checkbox" name="remove_hero" value="1"> Remover a foto enviada</label><?php endif; ?>
    <button class="btn btn-primary" type="submit">Salvar capa</button>
</form>
