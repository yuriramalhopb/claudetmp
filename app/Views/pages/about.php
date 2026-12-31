<section class="page-head">
    <div class="container">
        <p class="eyebrow">A turma</p>
        <h1>Nossa <span>história</span></h1>
        <p class="lead">Uma turma de amigos apaixonados por trilha de moto.</p>
    </div>
</section>

<section class="section">
    <div class="container two-col">
        <div>
            <p class="lead">A Ducks Offroad nasceu da vontade de juntar a galera para rodar no barro, na poeira e nas subidas que só a trilha oferece. Aqui tem espaço para quem está começando e para quem já é casca-grossa.</p>
            <div class="stat-band" data-reveal>
                <div><b data-count="<?= (int) $stats['members'] ?>"><?= (int) $stats['members'] ?></b><span>Trilheiros</span></div>
                <div><b data-count="<?= (int) $stats['events'] ?>"><?= (int) $stats['events'] ?></b><span>Trilhas</span></div>
                <div><b data-count="<?= (int) $stats['km'] ?>"><?= (int) $stats['km'] ?></b><span>Km</span></div>
                <div><b data-count="<?= (int) $stats['photos'] ?>"><?= (int) $stats['photos'] ?></b><span>Fotos</span></div>
            </div>
        </div>
        <aside class="card">
            <h3>Como participar</h3>
            <p>Faça seu cadastro de trilheiro. Depois da aprovação você confirma presença nas trilhas e pode enviar suas fotos.</p>
            <a class="btn btn-primary btn-block" href="/cadastro">Quero entrar</a>
            <a class="btn btn-ghost btn-block" href="/guia">Ler o guia do trilheiro</a>
        </aside>
    </div>
</section>

<section class="section section-alt topo">
    <div class="container">
        <div class="section-head"><div><p class="eyebrow">Nosso jeito</p><h2>Regras de ouro</h2></div></div>
        <div class="steps-grid" data-reveal>
            <div class="step"><h3>Equipamento sempre</h3><p>Capacete, botas, joelheiras, luvas e colete.</p></div>
            <div class="step"><h3>Ninguém fica para trás</h3><p>O grupo espera, ajuda e volta junto.</p></div>
            <div class="step"><h3>Respeito</h3><p>Sem lixo na trilha e devagar perto de casas e animais.</p></div>
            <div class="step"><h3>Moto em dia</h3><p>Revisão, pneus e documentação. Álcool e trilha não combinam.</p></div>
        </div>
    </div>
</section>

<?php if ($history): ?>
<section class="section">
    <div class="narrow">
        <div class="section-head"><div><p class="eyebrow">Já rodamos</p><h2>Linha do tempo</h2></div></div>
        <ol class="timeline">
            <?php foreach ($history as $h): ?>
                <li data-reveal>
                    <time datetime="<?= e(date('Y-m-d', strtotime($h['start_at']))) ?>"><?= e(date_br($h['start_at'])) ?></time>
                    <a href="/agenda/<?= (int) $h['id'] ?>"><?= e($h['title']) ?></a>
                    <span class="muted"><?= e($h['city']) ?><?= $h['distance_km'] ? ' · ' . (int) $h['distance_km'] . ' km' : '' ?><?= $h['going'] ? ' · ' . (int) $h['going'] . ' na trilha' : '' ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>
<?php endif; ?>

<?php if ($organizers): ?>
<section class="section section-alt">
    <div class="container">
        <div class="section-head"><div><p class="eyebrow">Quem puxa a fila</p><h2>Organização</h2></div></div>
        <div class="member-strip">
            <?php foreach ($organizers as $m): ?>
                <a href="/trilheiros/<?= (int) $m['id'] ?>" class="member-chip">
                    <img src="<?= e(avatar_url($m)) ?>" alt="" loading="lazy">
                    <span><?= e(display_name($m)) ?></span>
                    <?php if ($m['bike_model']): ?><small><?= e($m['bike_model']) ?></small><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
