<section class="section topo">
    <div class="container narrow center">
        <p class="error-code"><?= (int) $status ?></p>
        <h1><?= $status === 404 ? 'Atolou! Essa página não existe' : 'Ops, algo deu errado' ?></h1>
        <p class="lead"><?= e($message) ?></p>
        <a class="btn btn-primary" href="/">Voltar ao início</a>
        <a class="btn btn-ghost" href="/agenda">Ver as trilhas</a>
    </div>
</section>
