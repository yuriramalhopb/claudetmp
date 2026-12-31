<?php
$checklist = [
    'Piloto' => ['Capacete e óculos', 'Botas de trilha', 'Joelheiras e cotoveleiras', 'Colete de proteção', 'Luvas', 'CNH e documento da moto', 'Remédios de uso pessoal'],
    'Moto' => ['Combustível no tanque', 'Pneus calibrados', 'Corrente ajustada e lubrificada', 'Freios revisados', 'Óleo e água no nível', 'Câmara de ar reserva'],
    'Mochila' => ['Água (mínimo 1,5 L)', 'Lanche', 'Ferramentas básicas', 'Cinta para reboque', 'Celular carregado', 'Kit de primeiros socorros', 'Capa de chuva'],
];
$levels = [
    'leve' => ['Leve', 'Estradão e trilha aberta. Boa para estrear.'],
    'moderado' => ['Moderado', 'Subidas, barro e alguns obstáculos. Pede alguma prática.'],
    'pesado' => ['Pesado', 'Trechos técnicos, erosões e muito esforço físico.'],
    'extremo' => ['Extremo', 'Para pilotos experientes, com preparo e moto em ordem.'],
];
$faq = [
    'Como faço para participar?' => 'Faça o cadastro de trilheiro, espere a aprovação da organização e toque em “Eu vou!” na trilha escolhida.',
    'Preciso aceitar algum termo?' => 'As trilhas que exigem termo de responsabilidade mostram o texto na hora de confirmar presença.',
    'Como pago uma inscrição?' => 'Quando a trilha é paga pelo site, aparece um QR Code Pix na página dela. Depois de pagar, toque em “Já paguei”.',
    'Onde vejo o percurso?' => 'As trilhas com GPX mostram o mapa na própria página. Trilheiros aprovados podem baixar o arquivo.',
    'Dá para instalar no celular?' => 'Sim. Veja o passo a passo na página “Instalar o app”.',
    'Quem vê meus dados de saúde?' => 'Tipo sanguíneo e contato de emergência são visíveis apenas para a administração.',
];
?>
<section class="page-head">
    <div class="container">
        <p class="eyebrow">Antes da largada</p>
        <h1>Guia do <span>trilheiro</span></h1>
        <p class="lead">Checklist para não esquecer nada, o que significa cada nível e as dúvidas mais comuns.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head"><div><p class="eyebrow">Marque o que já está pronto</p><h2>Checklist da trilha</h2></div></div>
        <div data-checklist>
            <div class="check-progress">
                <strong data-check-count>0 itens</strong>
                <progress value="0" max="1" aria-label="Progresso do checklist"></progress>
                <button class="btn btn-ghost btn-sm" type="button" data-check-reset>Limpar</button>
            </div>
            <div class="checklist">
                <?php $i = 0; foreach ($checklist as $group => $items): ?>
                    <fieldset>
                        <legend><?= e($group) ?></legend>
                        <?php foreach ($items as $item): ?>
                            <label><input type="checkbox" data-item="<?= $i++ ?>"><span><?= e($item) ?></span></label>
                        <?php endforeach; ?>
                    </fieldset>
                <?php endforeach; ?>
            </div>
            <p class="hint">Suas marcações ficam salvas só neste aparelho.</p>
        </div>
    </div>
</section>

<section class="section section-alt topo">
    <div class="container">
        <div class="section-head"><div><p class="eyebrow">Escolha a sua</p><h2>Níveis de trilha</h2></div></div>
        <div class="level-grid" data-reveal>
            <?php foreach ($levels as $key => [$label, $text]): ?>
                <article>
                    <?= level_meter($key) ?>
                    <h3><?= e($label) ?></h3>
                    <p><?= e($text) ?></p>
                    <a class="link-more" href="/agenda?nivel=<?= e($key) ?>">Ver trilhas <?= icon('arrow') ?></a>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="narrow faq">
        <div class="section-head"><div><p class="eyebrow">Perguntas</p><h2>Dúvidas frequentes</h2></div></div>
        <?php foreach ($faq as $q => $a): ?>
            <details><summary><?= e($q) ?></summary><div><?= e($a) ?></div></details>
        <?php endforeach; ?>
        <p class="actions"><a class="btn btn-primary" href="/contato">Ainda com dúvida? Fale com a turma</a></p>
    </div>
</section>
