<?php $k = $link['keyword']; $agora = date('Y-m-d H:i:s'); ?>
<?php $excluida = false; foreach ($regras as $r) { $excluida = $excluida || (!$r['encerrado_em'] && !$r['fim'] && $r['motivo'] === \Lnk\Links\Regras::EXCLUSAO && $r['inicio'] <= $agora); } ?>
<?php $curta = $this->config->urlCurta($k); ?>
<section class="caixa resultado">
  <div>
  <h1>/<?= $this->e($k) ?>
    <?php if ($excluida): ?><span class="selo bloqueada">🗑 Excluída</span>
    <?php elseif (!$vigente): ?><span class="selo ativa">✔ Ativa</span>
    <?php elseif ($vigente['tipo'] === 'bloqueio'): ?><span class="selo bloqueada">⛔ Bloqueada</span>
    <?php else: ?><span class="selo inativa">⏸ Inativa<?= $vigente['fim'] ? ' até ' . $this->data($vigente['fim']) : ' sem prazo' ?></span><?php endif ?>
  </h1>
  <div class="copiar">
    <input readonly value="<?= $this->e($curta) ?>" id="curta" aria-label="URL curta">
    <button type="button" data-copiar="curta">Copiar</button>
  </div>
  <p class="quebra">Destino: <a href="<?= $this->e($link['url']) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= $this->e($link['url']) ?></a></p>
  <?php if ($autoria): ?>
    <p>Criada por <b><?= $this->e($autoria['usuario'] ?? '—') ?></b> em <?= $this->data($autoria['data_hora']) ?>, do IP <b><?= $this->e($autoria['ip']) ?></b></p>
  <?php else: ?>
    <p class="fraco">Criada em <?= $this->data($link['timestamp']) ?> pelo IP <?= $this->e($link['ip']) ?>. Autor não registrado (link do sistema antigo).</p>
  <?php endif ?>
  </div>
  <?php $this->parcial('qr', ['chave' => $k]) ?>
</section>

<div class="cartoes">
  <div><span>Contador de acessos</span><b><?= $this->num($link['clicks']) ?></b></div>
  <div><span>Registros no log</span><b><?= $this->num($resumo['acessos']) ?></b></div>
  <div><span>IPs diferentes</span><b><?= $this->num($resumo['ips']) ?></b></div>
  <a href="<?= $this->e($this->url('_/acessos', ['tipo' => 'robos', 'k' => $k])) ?>"><span>Robôs e prévias</span><b><?= $this->num($robos) ?></b></a>
  <div><span>Último acesso</span><b class="menor"><?= $this->data($resumo['ultimo']) ?></b></div>
</div>

<section class="caixa">
  <h2>Editar link</h2>
  <form method="post">
    <?= $this->csrf() ?><input type="hidden" name="acao" value="editar">
    <label><span>Novo destino <small>(o anterior fica guardado na auditoria)</small></span>
      <input type="url" name="url" value="<?= $this->e($destino ?? $link['url']) ?>" required>
    </label>
    <label><span>Título <small>(opcional)</small></span>
      <input name="titulo" value="<?= $this->e($link['title']) ?>" maxlength="500">
    </label>
    <?php if ($destino !== null): ?>
      <label class="confirma"><input type="checkbox" name="confirmar" value="1"> Conferi o endereço e quero apontar para um site de fora</label>
    <?php endif ?>
    <button>Salvar</button>
  </form>
  <?php if (!$excluida): ?>
    <form method="post">
      <?= $this->csrf() ?><input type="hidden" name="acao" value="excluir">
      <button class="perigo" data-confirmar="Excluir o link /<?= $this->e($k) ?>?">Excluir link</button>
    </form>
  <?php endif ?>
</section>

<div class="duas">
  <section class="caixa">
    <h2>Bloquear</h2>
    <p class="fraco">Quem acessar vê “URL bloqueada”. Vale até alguém desbloquear.</p>
    <form method="post">
      <?= $this->csrf() ?><input type="hidden" name="acao" value="bloquear">
      <label>Motivo <input name="motivo" maxlength="255" required></label>
      <button class="perigo">Bloquear URL</button>
    </form>
  </section>
  <section class="caixa">
    <h2>Inativar</h2>
    <p class="fraco">Começa agora ou na data escolhida. Sem quantidade de dias, fica sem prazo.</p>
    <form method="post">
      <?= $this->csrf() ?><input type="hidden" name="acao" value="inativar">
      <div class="colunas">
        <label><span>A partir de <small>(vazio = agora)</small></span><input type="datetime-local" name="de"></label>
        <label><span>Dias <small>(vazio = sem prazo)</small></span><input type="number" name="dias" min="1" max="3650"></label>
      </div>
      <label><span>Motivo <small>(opcional)</small></span><input name="motivo" maxlength="255"></label>
      <button class="atencao">Inativar URL</button>
    </form>
  </section>
</div>

<?php if ($regras): ?>
<section class="caixa">
  <h2>Histórico de bloqueios e inativações</h2>
  <div class="rolagem">
  <table>
    <tr><th>Tipo</th><th>Início</th><th>Fim</th><th>Motivo</th><th>Por</th><th>Situação</th><th></th></tr>
    <?php foreach ($regras as $r):
        $aberta = !$r['encerrado_em'] && (!$r['fim'] || $r['fim'] > $agora);
        $agendada = $aberta && $r['inicio'] > $agora;
    ?>
      <tr>
        <td><?= $r['tipo'] === 'bloqueio' ? 'Bloqueio' : 'Inativação' ?></td>
        <td class="nq"><?= $this->data($r['inicio']) ?></td>
        <td class="nq"><?= $r['fim'] ? $this->data($r['fim']) : 'sem prazo' ?></td>
        <td><?= $this->e($r['motivo'] ?: '—') ?></td>
        <td><?= $this->e($r['criado_por']) ?></td>
        <td>
          <?php if ($r['encerrado_em']): ?>Encerrada em <?= $this->data($r['encerrado_em']) ?> por <?= $this->e($r['encerrado_por']) ?>
          <?php elseif (!$aberta): ?>Expirada
          <?php else: ?><?= $agendada ? 'Agendada' : 'Em vigor' ?><?php endif ?>
        </td>
        <td>
          <?php if ($aberta): ?>
            <form method="post">
              <?= $this->csrf() ?><input type="hidden" name="acao" value="encerrar"><input type="hidden" name="regra" value="<?= (int) $r['id'] ?>">
              <button class="leve"><?= $agendada ? 'Cancelar' : ($r['tipo'] === 'bloqueio' ? 'Desbloquear' : ($r['motivo'] === \Lnk\Links\Regras::EXCLUSAO ? 'Restaurar' : 'Reativar')) ?></button>
            </form>
          <?php endif ?>
        </td>
      </tr>
    <?php endforeach ?>
  </table>
  </div>
</section>
<?php endif ?>

<section class="caixa">
  <h2>Acessos por dia (30 dias)</h2>
  <?php $this->parcial('grafico', ['dias' => $dias]) ?>
</section>

<?php $this->parcial('perfil', ['perfil' => $perfil, 'quando' => 'últimos 30 dias']) ?>

<section class="caixa">
  <h2>IPs que mais acessaram</h2>
  <div class="rolagem">
  <table>
    <tr><th>IP</th><th class="num">Acessos</th><th>Último</th></tr>
    <?php foreach ($porIp as $r): ?>
      <tr><td><a href="<?= $this->e($this->url('_/acessos', ['k' => $k, 'ip' => $r['ip_address']])) ?>"><?= $this->e($r['ip_address']) ?></a></td>
          <td class="num"><?= $this->num($r['n']) ?></td><td><?= $this->data($r['ultimo']) ?></td></tr>
    <?php endforeach ?>
    <?php if (!$porIp): ?><tr><td colspan="3" class="fraco">Nenhum acesso.</td></tr><?php endif ?>
  </table>
  </div>
</section>

<section class="caixa">
  <h2>Quem mexeu neste link</h2>
  <?php $this->parcial('tabela_auditoria', ['registros' => $historico->itens]) ?>
  <?php if ($historico->temMais): ?><p><a href="<?= $this->e($this->url('_/auditoria', ['k' => $k])) ?>">Ver tudo na auditoria</a></p><?php endif ?>
</section>

<section class="caixa">
  <h2>Quem acessou</h2>
  <p><a class="botao leve" href="<?= $this->e($this->url('_/acessos.csv', ['k' => $k])) ?>">Baixar CSV</a></p>
  <?php $this->parcial('tabela_acessos', ['acessos' => $pagina->itens]); $this->parcial('paginacao', ['pagina' => $pagina]) ?>
</section>
