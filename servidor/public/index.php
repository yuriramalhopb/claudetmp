<?php
declare(strict_types=1);
require __DIR__ . '/../src/app.php';

$eu = autenticar_painel();
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://tile.openstreetmap.org; frame-ancestors 'none'");
$hoje = (new DateTime('now', new DateTimeZone(config()['fuso'])))->format('Y-m-d');
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Painel de rotas</title>
<link rel="stylesheet" href="leaflet/leaflet.css">
<link rel="stylesheet" href="<?= versao('painel.css') ?>">
</head>
<body class="app">
<header class="topo">
  <h1>Painel de rotas</h1>
  <button class="botao leve" id="atualizar" type="button">↻ Atualizar</button>
<?php if ($eu['admin']): ?>
  <a class="botao leve" href="usuarios.php">Pessoas</a>
  <a class="botao leve" href="backup.php">Backup</a>
<?php endif ?>
  <a class="botao leve" href="conta.php">Minha conta</a>
  <a class="botao leve" href="sair.php">Sair</a>
</header>

<div class="mapa-area">
  <main id="mapa"></main>
  <div id="quem" hidden></div>
  <div id="repeticao" hidden>
    <button id="tocar" class="botao" type="button" aria-label="Repetir o trajeto">▶</button>
    <input id="tempo" type="range" min="0" value="0" aria-label="Momento do trajeto">
    <output id="momento">--:--</output>
  </div>
</div>

<aside>
  <section id="secao-pessoas" hidden>
    <div class="titulo"><h2>Pessoas</h2><button id="todos" class="botao leve" type="button">Ver todos</button></div>
    <p id="resumo-conexao" class="suave"></p>
    <ul id="pessoas"></ul>
  </section>

  <div id="detalhe" hidden>
    <h2 id="nome"></h2>
    <p id="status-conexao" class="suave"></p>
    <div class="datas">
      <button id="antes" class="botao leve" type="button" aria-label="Dia anterior">‹</button>
      <input type="date" id="dia" value="<?= $hoje ?>" data-hoje="<?= $hoje ?>" aria-label="Dia">
      <button id="depois" class="botao leve" type="button" aria-label="Próximo dia">›</button>
    </div>
    <details id="filtro-horario">
      <summary>Ver só um horário</summary>
      <form id="form-filtro">
        <div class="linha-horarios">
          <label>De <input type="time" id="filtro-de"></label>
          <label>Até <input type="time" id="filtro-ate"></label>
        </div>
        <button class="botao" type="submit">Ver trecho</button>
        <button class="botao leve" type="button" id="filtro-limpar">Dia inteiro</button>
      </form>
    </details>
    <label class="opcao-mapa"><input type="checkbox" id="ver-pontos" checked> Marcar cada ponto no mapa</label>
    <p id="aviso" role="status"></p>
    <dl class="numeros">
      <div class="destaque"><dt>Distância</dt><dd id="n-km">–</dd></div>
      <div><dt>Em movimento</dt><dd id="n-movimento">–</dd></div>
      <div><dt>Parado</dt><dd id="n-parado">–</dd></div>
      <div><dt>Vel. média</dt><dd id="n-media">–</dd></div>
      <div><dt>Vel. máxima</dt><dd id="n-max">–</dd></div>
    </dl>
    <section>
      <h2>Últimos 7 dias (km)</h2>
      <div id="semana"></div>
      <details><summary>Ver em tabela</summary><table id="tabela"></table></details>
    </section>
    <section>
      <details>
        <summary><h2>Linha do tempo</h2></summary>
        <ol id="linha"></ol>
      </details>
    </section>
    <p><a class="botao leve" id="gpx" href="api.php?formato=gpx">Baixar GPX</a></p>

    <section>
      <div class="titulo"><h2>Viagens compartilháveis</h2></div>

      <div id="criar-viagem">
        <form id="form-comecar">
          <label>Nome da rota <input id="comecar-nome" maxlength="500" required placeholder="Ex.: Trilha do Sítio"></label>
          <button class="botao" type="submit">▶ Começar agora</button>
        </form>

        <details>
          <summary>Ou compartilhar um trecho que já passou hoje</summary>
          <form id="form-viagem">
            <div class="linha-horarios">
              <label>De <input type="time" id="viagem-de" required></label>
              <label>Até <input type="time" id="viagem-ate" required></label>
            </div>
            <label>Nome da rota <input id="viagem-nome" maxlength="500" required placeholder="Ex.: Trilha do Sítio"></label>
            <button class="botao leve" type="submit">Gerar link</button>
          </form>
        </details>
      </div>
      <p id="viagem-so-propria" class="suave" hidden>Só é possível começar ou compartilhar uma viagem na sua própria conta.</p>

      <p id="viagem-aviso" class="suave" hidden></p>
      <input type="search" id="busca-trilha" placeholder="Procurar por nome ou data" aria-label="Procurar trilha" hidden>
      <ul id="viagens"></ul>
    </section>
  </div>
</aside>
<script src="leaflet/leaflet.js"></script>
<script src="<?= versao('painel.js') ?>"></script>
</body>
</html>
