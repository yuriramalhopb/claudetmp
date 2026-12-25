<?php
$u = $this->auth->usuario();
$nomeSite = $this->config->get('NOME_SITE', 'Encurtador');
$img = (defined('LNK_PUBLICO') ? LNK_PUBLICO : '') . '/assets/img';
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= $this->e(isset($titulo) ? "$titulo · $nomeSite" : $nomeSite) ?></title>
<link rel="stylesheet" href="<?= $this->e($this->url('assets/app.css')) ?>">
<script src="<?= $this->e($this->url('assets/app.js')) ?>" defer></script>
</head>
<body>
<header class="topo">
  <a class="marca" href="<?= $this->e($this->url()) ?>">
    <?php if (is_file("$img/logo-esquerda.svg")): ?><img src="<?= $this->e($this->url('assets/img/logo-esquerda.svg')) ?>" alt=""><?php endif ?>
    <span><?= $this->e($nomeSite) ?></span>
    <?php if (is_file("$img/logo-direita.svg")): ?><img src="<?= $this->e($this->url('assets/img/logo-direita.svg')) ?>" alt=""><?php endif ?>
  </a>
  <?php if ($u): ?>
  <nav>
    <a href="<?= $this->e($this->url()) ?>">Encurtar</a>
    <a href="<?= $this->e($this->url('_/meus')) ?>">Meus links</a>
    <?php if ($u['perfil'] === 'admin'): ?>
      <?php foreach (['_/painel' => 'Painel', '_/urls' => 'URLs', '_/acessos' => 'Acessos', '_/relatorio' => 'Relatório',
                      '_/auditoria' => 'Auditoria', '_/usuarios' => 'Usuários', '_/tokens' => 'API'] as $rota => $nome): ?>
        <a href="<?= $this->e($this->url($rota)) ?>"><?= $nome ?></a>
      <?php endforeach ?>
    <?php endif ?>
    <span class="direita">
      <a href="<?= $this->e($this->url('_/senha')) ?>"><?= $this->e($u['login']) ?></a>
      <form method="post" action="<?= $this->e($this->url('_/logout')) ?>"><?= $this->csrf() ?><button class="link">Sair</button></form>
    </span>
  </nav>
  <?php endif ?>
</header>
<main>
  <?php foreach ($this->sessao->ativa() ? $this->sessao->avisos() : [] as [$tipo, $msg]): ?>
    <p class="aviso <?= $this->e($tipo) ?>"><?= $this->e($msg) ?></p>
  <?php endforeach ?>
  <?= $conteudo ?>
</main>
<?php if ($u): ?>
<footer>Seu IP: <?= $this->e($this->ip->ip) ?><?php if ($this->ip->ip !== $this->ip->conexao): ?> (via proxy <?= $this->e($this->ip->conexao) ?>)<?php endif ?></footer>
<?php endif ?>
</body>
</html>
