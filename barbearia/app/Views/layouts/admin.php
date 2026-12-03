<?php
/** @var string $content */
use App\Core\Auth;

$shop = (string)setting('shop_name');
$brand = preg_match('/^#[0-9a-fA-F]{6}$/', (string)setting('brand_color')) ? setting('brand_color') : '#c9a24b';
$u = Auth::user();
$role = $u['role'] ?? '';
$nav = $nav ?? '';
$menu = [
    ['Operação', null, null],
    ['dashboard', 'Painel', '/admin', ['admin', 'reception', 'barber']],
    ['agenda', 'Agenda', '/admin/agenda', ['admin', 'reception', 'barber']],
    ['agendamentos', 'Agendamentos', '/admin/agendamentos', ['admin', 'reception', 'barber']],
    ['clientes', 'Clientes', '/admin/clientes', ['admin', 'reception', 'barber']],
    ['comissoes', 'Comissões', '/admin/comissoes', ['admin', 'reception', 'barber']],
    ['Cadastros', null, null],
    ['servicos', 'Serviços', '/admin/servicos', ['admin', 'reception']],
    ['equipe', 'Equipe e horários', '/admin/equipe', ['admin', 'reception']],
    ['folgas', 'Folgas e feriados', '/admin/folgas', ['admin', 'reception']],
    ['produtos', 'Produtos e estoque', '/admin/produtos', ['admin', 'reception']],
    ['vendas', 'Vendas de balcão', '/admin/vendas', ['admin', 'reception']],
    ['Comunicação', null, null],
    ['whatsapp', 'WhatsApp', '/admin/whatsapp', ['admin', 'reception']],
    ['avaliacoes', 'Avaliações', '/admin/avaliacoes', ['admin', 'reception']],
    ['galeria', 'Galeria de cortes', '/admin/galeria', ['admin', 'reception']],
    ['Gestão', null, null],
    ['financeiro', 'Financeiro', '/admin/financeiro', ['admin']],
    ['relatorios', 'Relatórios', '/admin/relatorios', ['admin']],
    ['config', 'Configurações', '/admin/configuracoes', ['admin']],
    ['usuarios', 'Usuários', '/admin/usuarios', ['admin']],
    ['auditoria', 'Auditoria', '/admin/auditoria', ['admin']],
];
?><!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
  <meta name="base-url" content="<?= e(base_path_url()) ?>">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e(($title ?? 'Painel') . ' — ' . $shop) ?></title>
  <link rel="icon" href="<?= e(url('assets/img/icon.png')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
  <style>:root{--brand:<?= e($brand) ?>}</style>
  <script defer src="<?= e(asset('js/app.js')) ?>"></script>
  <script defer src="<?= e(asset('js/admin.js')) ?>"></script>
</head>
<body class="admin">
<div class="shell">
  <aside class="sidebar">
    <a class="logo" href="<?= e(url('/admin')) ?>"><span class="mark"></span><?= e($shop) ?></a>
    <?php
    $pendingGroup = null;
    $printed = false;
    foreach ($menu as $m) {
        if ($m[1] === null) {          // cabeçalho de grupo: só imprime se algum item dele for visível
            $pendingGroup = $m[0];
            $printed = false;
            continue;
        }
        [$key, $label, $href, $roles] = $m;
        if (!in_array($role, $roles, true)) {
            continue;
        }
        if ($pendingGroup !== null && !$printed) {
            echo '<div class="grp">' . e($pendingGroup) . '</div>';
            $printed = true;
        }
        echo '<a class="nav' . ($nav === $key ? ' on' : '') . '" href="' . e(url($href)) . '">' . e($label) . '</a>';
    }
    ?>
    <div class="grp">Atalhos</div>
    <a class="nav" href="<?= e(url('/')) ?>" target="_blank" rel="noopener">Ver site</a>
    <a class="nav<?= $nav === 'conta' ? ' on' : '' ?>" href="<?= e(url('/admin/conta')) ?>">Minha conta</a>
    <?php if (is_app()): ?><a class="nav" href="app://config">Trocar servidor</a><?php endif; ?>
  </aside>
  <div class="main">
    <div class="topbar">
      <button class="btn btn-ghost btn-sm menu-btn" type="button" data-menu aria-label="Menu">☰ Menu</button>
      <a class="btn btn-primary btn-sm" href="<?= e(url('/admin/agendamentos/novo')) ?>">+ Novo agendamento</a>
      <div class="row">
        <span class="muted small"><?= e($u['name'] ?? '') ?></span>
        <form method="post" action="<?= e(url('/logout')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-sm btn-ghost" type="submit" data-keep>Sair</button></form>
      </div>
    </div>
    <div class="content">
      <?php partial('partials/flash'); ?>
      <?= $content ?>
    </div>
  </div>
</div>
</body>
</html>
