<?php $base = rtrim($this->config->get('SITE_URL'), '/'); ?>
<?php if ($novo): ?>
<section class="caixa">
  <h2>Token criado</h2>
  <p>Copie agora: ele não será mostrado de novo.</p>
  <div class="copiar"><input readonly class="token" id="token" value="<?= $this->e($novo) ?>"><button type="button" data-copiar="token">Copiar</button></div>
</section>
<?php endif ?>

<section class="caixa">
  <h1>API</h1>
  <p class="fraco">Um token para cada sistema. Tokens são desativados, nunca apagados.</p>
  <div class="rolagem">
  <table>
    <tr><th>Nome</th><th>Criado por</th><th>Criado em</th><th>Último uso</th><th>Situação</th><th></th></tr>
    <?php foreach ($tokens as $t): ?>
      <tr>
        <td><?= $this->e($t['nome']) ?></td>
        <td><?= $this->e($t['criado_por']) ?></td>
        <td class="nq"><?= $this->data($t['criado_em']) ?></td>
        <td class="nq"><?= $this->data($t['ultimo_uso']) ?></td>
        <td><?php if ($t['ativo']): ?><span class="selo ativa">✔ Ativo</span><?php else: ?><span class="selo inativa">⏸ Inativo</span><?php endif ?></td>
        <td>
          <form method="post" class="emlinha">
            <?= $this->csrf() ?><input type="hidden" name="acao" value="<?= $t['ativo'] ? 'desativar' : 'ativar' ?>"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
            <button class="leve"><?= $t['ativo'] ? 'Desativar' : 'Ativar' ?></button>
          </form>
        </td>
      </tr>
    <?php endforeach ?>
    <?php if (!$tokens): ?><tr><td colspan="6" class="fraco">Nenhum token.</td></tr><?php endif ?>
  </table>
  </div>
  <form method="post" class="filtros">
    <?= $this->csrf() ?><input type="hidden" name="acao" value="criar">
    <input name="nome" placeholder="Nome do sistema" required maxlength="50">
    <button>Criar token</button>
  </form>
</section>

<section class="caixa">
  <h2>Como usar</h2>
  <pre>curl -X POST <?= $this->e($base) ?>/_/api/encurtar \
  -H "Authorization: Bearer SEU_TOKEN" \
  -d url=https://exemplo.gov.br/pagina -d keyword=minha-chave</pre>
  <pre>curl "<?= $this->e($base) ?>/_/api/url?k=minha-chave" -H "Authorization: Bearer SEU_TOKEN"</pre>
  <p class="fraco">Campos opcionais: keyword, titulo, valida_ate (AAAA-MM-DD) e confirmar=1 (site de fora). Aceita formulário ou JSON.</p>
</section>
