<?php
$cur = (string)setting('wa_driver', 'manual');
$secret = static fn(string $k) => !empty($secrets[$k]);
$sfield = static function (string $label, string $name, bool $has) {
    return '<label class="field"><span>' . e($label) . ($has ? ' <em class="muted">(já salvo — deixe em branco para manter)</em>' : '') . '</span><input type="password" name="' . e($name) . '" autocomplete="new-password" placeholder="' . ($has ? '••••••••' : '') . '"></label>';
};
?>
<div class="page-head"><h1>Configurar WhatsApp</h1><a class="btn btn-ghost" href="<?= e(url('/admin/whatsapp')) ?>">← WhatsApp</a></div>
<div class="grid c2">
  <form method="post" action="<?= e(url('/admin/whatsapp/config')) ?>" class="card" data-nodisable>
    <?= csrf_field() ?>
    <label class="field"><span>Como enviar as mensagens?</span>
      <select name="wa_driver" data-toggle=".drv">
        <?php foreach ($drivers as $k => $v): ?><option value="<?= e($k) ?>"<?= $cur === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
      </select></label>

    <div class="drv" data-when="manual"><p class="muted small">Sem custo e sem risco de bloqueio: o sistema monta cada mensagem e você só clica em "Enviar" (abre o WhatsApp do celular/computador). Ideal para começar.</p></div>
    <div class="drv" data-when="off"><p class="muted small">Nenhuma mensagem é gerada.</p></div>

    <div class="drv" data-when="cloud">
      <p class="muted small">API oficial da Meta. Crie um app em developers.facebook.com, adicione o produto WhatsApp e copie o <em>Phone Number ID</em> e um <em>token permanente</em> (usuário do sistema). Mensagens iniciadas por você exigem modelos aprovados (veja "Modelos").</p>
      <?= field('Phone Number ID', 'wa_cloud_phone_id', (string)setting('wa_cloud_phone_id')) ?>
      <?= $sfield('Token de acesso', 'wa_cloud_token', $secret('wa_cloud_token')) ?>
      <?= field('Idioma dos modelos', 'wa_cloud_lang', (string)setting('wa_cloud_lang', 'pt_BR')) ?>
    </div>

    <div class="drv" data-when="evolution">
      <p class="muted small">Evolution API v2 hospedada por você (conecta um número comum por QR Code). Use um número exclusivo da barbearia e envie com moderação.</p>
      <?= field('URL da API', 'wa_evo_url', (string)setting('wa_evo_url'), ['type' => 'url', 'placeholder' => 'https://evolution.seudominio.com']) ?>
      <?= field('Nome da instância', 'wa_evo_instance', (string)setting('wa_evo_instance')) ?>
      <?= $sfield('API Key', 'wa_evo_key', $secret('wa_evo_key')) ?>
    </div>

    <div class="drv" data-when="zapi">
      <p class="muted small">Z-API (serviço pago brasileiro). Copie ID da instância e token no painel deles.</p>
      <?= field('ID da instância', 'wa_zapi_instance', (string)setting('wa_zapi_instance')) ?>
      <?= $sfield('Token da instância', 'wa_zapi_token', $secret('wa_zapi_token')) ?>
      <?= $sfield('Client-Token (segurança da conta, se ativado)', 'wa_zapi_client_token', $secret('wa_zapi_client_token')) ?>
    </div>

    <div class="drv" data-when="webhook">
      <p class="muted small">O sistema faz um POST JSON <code>{"phone":"5511999998888","message":"texto"}</code> nesta URL — conecte a n8n, Make, Zapier ou a sua própria API de WhatsApp.</p>
      <?= field('URL do webhook', 'wa_hook_url', (string)setting('wa_hook_url'), ['type' => 'url']) ?>
      <?= $sfield('Cabeçalho Authorization (opcional)', 'wa_hook_auth', $secret('wa_hook_auth')) ?>
    </div>

    <?= field('Intervalo entre mensagens (milissegundos)', 'wa_delay_ms', (string)setting('wa_delay_ms', '1200'), ['type' => 'number', 'min' => 0, 'max' => 10000]) ?>
    <p class="hint">Um intervalo de 1 a 3 segundos reduz o risco de bloqueio em provedores não oficiais.</p>
    <button class="btn btn-primary" type="submit">Salvar</button>
  </form>

  <div>
    <div class="card mb">
      <h3>Testar</h3>
      <form method="post" action="<?= e(url('/admin/whatsapp/teste')) ?>">
        <?= csrf_field() ?>
        <?= field('Número para o teste', 'phone', '', ['type' => 'tel', 'required' => true, 'data-phone' => true, 'placeholder' => '(11) 99999-8888']) ?>
        <button class="btn" type="submit">Enviar mensagem de teste</button>
        <p class="hint mt">Salve a configuração antes de testar. No modo manual, abre o WhatsApp com a mensagem pronta.</p>
      </form>
    </div>
    <div class="card">
      <h3>Dicas importantes</h3>
      <ul class="small">
        <li>Só envie para quem aceitou (o cadastro já pergunta). Isso protege seu número e cumpre a LGPD.</li>
        <li>Os lembretes automáticos precisam do <strong>cron</strong> rodando (veja a tela WhatsApp).</li>
        <li>Mensagens de marketing (aniversário, clientes sumidos, campanhas) respeitam o horário de silêncio definido em Configurações.</li>
        <li>Segredos (tokens) ficam criptografados no banco.</li>
      </ul>
    </div>
  </div>
</div>
