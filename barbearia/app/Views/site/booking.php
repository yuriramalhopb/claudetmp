<section class="section">
  <div class="container narrow" style="width:min(720px,100% - 32px)">
    <h1>Agendar horário</h1>
    <div class="steps"><span></span><span></span><span></span><span></span></div>

    <div id="step1">
      <h2>1. O que vamos fazer?</h2>
      <p class="muted small">Pode escolher mais de um serviço.</p>
      <div id="svc-list"></div>
    </div>

    <div id="step2" hidden>
      <h2>2. Com quem?</h2>
      <div id="barber-list"></div>
    </div>

    <div id="step3" hidden>
      <h2>3. Qual dia e horário?</h2>
      <div class="chips" id="day-list"></div>
      <h3 class="mt">Horários livres</h3>
      <div class="chips" id="time-list"><span class="muted">Escolha um dia.</span></div>
    </div>

    <div id="step4" hidden>
      <h2>4. Seus dados</h2>
      <form id="book-form" class="card" autocomplete="on" data-nodisable>
        <div class="hp" aria-hidden="true"><label>Não preencha <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <label class="field"><span>Seu nome</span><input type="text" name="name" required minlength="2" maxlength="120" autocomplete="name"></label>
        <label class="field"><span>WhatsApp (com DDD)</span><input type="tel" name="phone" required inputmode="tel" data-phone placeholder="(11) 99999-8888" autocomplete="tel"></label>
        <label class="field"><span>Aniversário (opcional, para uma surpresa 🎂)</span><input type="date" name="birthday"></label>
        <label class="field"><span>Observação (opcional)</span><input type="text" name="notes" maxlength="300" placeholder="Ex.: quero o mesmo corte da última vez"></label>
        <label class="check"><input type="checkbox" name="optin" checked> <span>Quero receber confirmação e lembretes do meu horário pelo WhatsApp. <a href="<?= e(url('/privacidade')) ?>" target="_blank">Privacidade</a></span></label>
        <div class="flash error" id="book-error" hidden></div>
      </form>
    </div>
  </div>
</section>

<div class="summary">
  <div class="container" style="width:min(720px,100% - 32px)">
    <div id="sum-text" class="small muted">Escolha os serviços</div>
    <div class="row">
      <button type="button" class="btn btn-ghost" id="back" hidden>Voltar</button>
      <button type="button" class="btn btn-primary" id="next" disabled>Continuar</button>
    </div>
  </div>
</div>
<script type="application/json" id="boot"><?= json_encode($boot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script defer src="<?= e(asset('js/booking.js')) ?>"></script>
