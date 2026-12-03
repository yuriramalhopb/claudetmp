<section class="section">
  <div class="container narrow">
    <h1>Remarcar horário</h1>
    <p class="muted">Atual: <strong><?= e(long_date(substr($a['starts_at'], 0, 10))) ?> às <?= e(ftime($a['starts_at'])) ?></strong> com <?= e($a['bname']) ?> (<?= e($a['services_names']) ?>)</p>
    <div class="card">
      <h3>Novo dia</h3>
      <div class="chips" id="day-list"><span class="muted">Carregando…</span></div>
      <h3 class="mt">Novo horário</h3>
      <div class="chips" id="time-list"><span class="muted">Escolha um dia.</span></div>
      <div class="flash error mt" id="err" hidden></div>
      <div class="form-actions">
        <button class="btn btn-primary" id="confirm" type="button" disabled>Confirmar novo horário</button>
        <a class="btn btn-ghost" href="<?= e(url('/agendamento/' . $a['token'])) ?>">Voltar</a>
      </div>
    </div>
  </div>
</section>
<script type="application/json" id="boot"><?= json_encode($boot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script defer src="<?= e(asset('js/reschedule.js')) ?>"></script>
