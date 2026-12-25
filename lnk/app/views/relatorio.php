<section class="caixa">
  <h1>Relatório</h1>
  <form class="filtros" method="get">
    <label class="linha">De <input type="date" name="de" value="<?= $de->format('Y-m-d') ?>"></label>
    <label class="linha">Até <input type="date" name="ate" value="<?= $ate->format('Y-m-d') ?>"></label>
    <button>Gerar</button>
    <a class="botao leve" href="<?= $this->e($this->url('_/relatorio.csv', ['de' => $de->format('Y-m-d'), 'ate' => $ate->format('Y-m-d')])) ?>">Baixar CSV</a>
    <button type="button" class="leve" data-imprimir>Imprimir / salvar PDF</button>
  </form>
  <p>Período de <b><?= $de->format('d/m/Y') ?></b> a <b><?= $ate->format('d/m/Y') ?></b></p>
  <p class="so-impressao">Emitido em <?= date('d/m/Y H:i') ?> por <?= $this->e($this->auth->usuario()['login']) ?></p>
</section>

<div class="cartoes quatro">
  <?php foreach ([
      'Acessos' => $resumo['acessos'], 'IPs diferentes' => $resumo['ips'], 'URLs acessadas' => $resumo['acessadas'],
      'URLs criadas' => $resumo['criadas'], 'Robôs e prévias' => $resumo['robos'],
      'Bloqueios' => $acoes['url_bloqueada'] ?? 0, 'Inativações' => $acoes['url_inativada'] ?? 0,
      'Tentativas barradas' => ($acoes['acesso_bloqueado'] ?? 0) + ($acoes['acesso_inativo'] ?? 0),
  ] as $nome => $valor): ?>
    <div><span><?= $nome ?></span><b><?= $this->num($valor) ?></b></div>
  <?php endforeach ?>
</div>

<section class="caixa">
  <h2>Acessos por <?= $mensal ? 'mês' : 'dia' ?></h2>
  <?php $this->parcial('grafico', ['dias' => $serie, 'mensal' => $mensal]) ?>
</section>

<?php $this->parcial('perfil', ['perfil' => $perfil, 'quando' => 'no período']) ?>

<section class="caixa">
  <h2>URLs mais acessadas no período (até 50)</h2>
  <div class="rolagem">
  <table>
    <tr><th>URL curta</th><th>Destino</th><th class="num">Acessos</th><th class="num">IPs</th></tr>
    <?php foreach ($urls as $r): ?>
      <tr>
        <td><a href="<?= $this->e($this->url('_/url', ['k' => $r['keyword']])) ?>">/<?= $this->e($r['keyword']) ?></a></td>
        <td class="corta largo"><?= $this->e($r['url']) ?></td>
        <td class="num"><?= $this->num($r['acessos']) ?></td>
        <td class="num"><?= $this->num($r['ips']) ?></td>
      </tr>
    <?php endforeach ?>
    <?php if (!$urls): ?><tr><td colspan="4" class="fraco">Nenhum acesso no período.</td></tr><?php endif ?>
  </table>
  </div>
</section>
