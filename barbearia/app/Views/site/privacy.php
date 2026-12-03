<section class="section">
  <div class="container narrow" style="width:min(760px,100% - 32px)">
    <h1>Privacidade</h1>
    <p>A <strong><?= e((string)setting('shop_name')) ?></strong> usa seus dados apenas para gerenciar seus agendamentos e atendimentos.</p>
    <h3>O que guardamos</h3>
    <p>Nome, WhatsApp, e-mail e aniversário (se você informar), histórico de atendimentos e suas avaliações.</p>
    <h3>Mensagens no WhatsApp</h3>
    <p>Se você aceitar, enviamos confirmação, lembretes do horário, pedido de avaliação e, ocasionalmente, avisos e promoções. Para parar de receber, peça à barbearia para desativar suas mensagens.</p>
    <h3>Seus direitos (LGPD)</h3>
    <p>Você pode pedir acesso, correção ou exclusão dos seus dados a qualquer momento falando com a barbearia<?= setting('shop_phone') ? ' pelo telefone ' . e((string)setting('shop_phone')) : '' ?>.</p>
    <p>Não vendemos nem compartilhamos seus dados com terceiros, exceto o provedor de WhatsApp usado para enviar as mensagens.</p>
  </div>
</section>
