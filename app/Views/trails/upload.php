<section class="page-head">
    <div class="container narrow">
        <p class="eyebrow">Trilhas da galera</p>
        <h1>Enviar <span>trilha</span></h1>
        <p class="lead">Gravou no Wikiloc, Strava, Garmin ou outro aplicativo? Exporte o arquivo GPX e envie aqui.</p>
    </div>
</section>
<section class="section">
    <div class="narrow">
        <form class="card form" method="post" action="/trilhas-gravadas/enviar" enctype="multipart/form-data">
            <?= $csrf->field() ?>
            <label>Nome da trilha
                <input type="text" name="title" maxlength="120" value="<?= e(old($old, 'title')) ?>" placeholder="Ex.: Volta da Pedra Grande">
            </label>
            <label>Como foi? (opcional)
                <textarea name="description" rows="3" maxlength="1000"><?= e(old($old, 'description')) ?></textarea>
            </label>
            <label>Arquivo GPX
                <input type="file" name="gpx" accept=".gpx,application/gpx+xml,application/xml,text/xml" required>
                <?= field_error($errors, 'gpx') ?>
            </label>
            <p class="hint">Por privacidade, o trecho perto da partida e da chegada é removido antes de salvar. A trilha aparece depois da aprovação.</p>
            <button class="btn btn-primary" type="submit">Enviar para aprovação</button>
        </form>
        <div class="card">
            <h3>Grave direto pelo celular</h3>
            <p>O aplicativo <strong>Ducks GPS</strong> (Android) grava a trilha com a tela apagada, guarda sem internet e envia para o site com o seu login.</p>
            <?php if (preg_match('#^https://#', $appUrl)): ?><a class="btn" href="<?= e($appUrl) ?>" rel="noopener noreferrer">Baixar o Ducks GPS</a><?php else: ?><p class="hint">Peça o arquivo de instalação para a organização.</p><?php endif; ?>
        </div>
    </div>
</section>
