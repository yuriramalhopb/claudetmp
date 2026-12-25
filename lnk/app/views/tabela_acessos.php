<div class="rolagem">
<table>
  <tr><th>Data e hora</th><th>URL curta</th><th>IP real</th><th>Origem</th><th>Navegador</th></tr>
  <?php foreach ($acessos as $a): ?>
    <tr>
      <td class="nq"><?= $this->data($a['click_time']) ?></td>
      <td><a href="<?= $this->e($this->url('_/url', ['k' => $a['shorturl']])) ?>">/<?= $this->e($a['shorturl']) ?></a></td>
      <td class="nq">
        <?= $this->e($a['ip_address']) ?>
        <?php if ($a['ip_conexao'] && $a['ip_conexao'] !== $a['ip_address']): ?><br><small class="fraco">via <?= $this->e($a['ip_conexao']) ?></small><?php endif ?>
        <?php if ($a['cadeia_proxy'] && $a['cadeia_proxy'] !== $a['ip_address']): ?><br><small class="fraco" title="<?= $this->e($a['cadeia_proxy']) ?>">XFF: <?= $this->e(\Lnk\Nucleo\Texto::corta($a['cadeia_proxy'], 40)) ?></small><?php endif ?>
      </td>
      <td class="corta" title="<?= $this->e($a['referrer']) ?>"><?= $this->e($a['referrer'] === 'direct' ? 'direto' : $a['referrer']) ?></td>
      <?php $ua = $a['user_agent']; ?>
      <td class="corta" title="<?= $this->e($ua) ?>"><?= $this->e(\Lnk\Acesso\Robo::reconhece($ua) || \Lnk\Acesso\Navegador::navegador($ua) === 'Outro'
          ? $ua
          : implode(' · ', [\Lnk\Acesso\Navegador::aparelho($ua), \Lnk\Acesso\Navegador::navegador($ua), \Lnk\Acesso\Navegador::sistema($ua)])) ?></td>
    </tr>
  <?php endforeach ?>
  <?php if (!$acessos): ?><tr><td colspan="5" class="fraco">Nenhum acesso.</td></tr><?php endif ?>
</table>
</div>
