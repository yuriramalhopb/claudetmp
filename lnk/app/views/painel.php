<div class="cartoes">
  <?php foreach ([1 => ['Acessos hoje', 'ontem até esta hora'], 7 => ['Últimos 7 dias', 'os 7 dias antes'], 30 => ['Últimos 30 dias', 'os 30 dias antes']] as $n => [$nome, $base]):
      ['atual' => $atual, 'antes' => $antes] = $comparado[$n];
      $variacao = $antes ? (int) round(($atual - $antes) / $antes * 100) : null;
  ?>
    <div><span><?= $nome ?></span><b><?= $this->num($atual) ?></b>
      <span title="<?= $this->e("$base: " . $this->num($antes)) ?>">
        <?= match (true) {
            $variacao === null => 'sem base para comparar',
            $variacao === 0    => "igual a $base",
            default            => ($variacao > 0 ? '▲ ' : '▼ ') . abs($variacao) . "% sobre $base",
        } ?>
      </span>
    </div>
  <?php endforeach ?>
  <div><span>Acessos no total</span><b><?= $this->num($totais['cliques']) ?></b></div>
  <div><span>URLs</span><b><?= $this->num($totais['urls']) ?></b></div>
  <a href="<?= $this->e($this->url('_/urls', ['status' => 'bloqueada'])) ?>"><span>Bloqueadas</span><b><?= $this->num($restritas['bloqueadas']) ?></b></a>
  <a href="<?= $this->e($this->url('_/urls', ['status' => 'inativa'])) ?>"><span>Inativas</span><b><?= $this->num($restritas['inativas']) ?></b></a>
</div>

<section class="caixa">
  <h2>Acessos por dia (30 dias)</h2>
  <?php $this->parcial('grafico', ['dias' => $dias]) ?>
</section>

<?php $this->parcial('perfil', ['perfil' => $perfil, 'quando' => 'últimos 30 dias']) ?>

<div class="duas">
<?php foreach (['Mais acessadas nos últimos 30 dias' => $top30, 'Mais acessadas desde sempre' => $topGeral] as $nome => $lista): ?>
  <section class="caixa">
    <h2><?= $this->e($nome) ?></h2>
    <table class="fixa">
      <tr><th class="c-chave">URL curta</th><th>Destino</th><th class="num c-num">Acessos</th></tr>
      <?php foreach ($lista as $r): ?>
        <tr>
          <td class="corta"><a href="<?= $this->e($this->url('_/url', ['k' => $r['keyword']])) ?>">/<?= $this->e($r['keyword']) ?></a></td>
          <td class="corta" title="<?= $this->e($r['url']) ?>"><?= $this->e($r['url']) ?></td>
          <td class="num"><?= $this->num($r['clicks']) ?></td>
        </tr>
      <?php endforeach ?>
      <?php if (!$lista): ?><tr><td colspan="3" class="fraco">Nenhum acesso.</td></tr><?php endif ?>
    </table>
  </section>
<?php endforeach ?>
</div>
