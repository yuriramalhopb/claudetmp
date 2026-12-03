<section class="section">
  <div class="container narrow">
    <div class="card center">
      <h1>Como foi seu atendimento?</h1>
      <p class="muted">Com <?= e($a['bname']) ?> · <?= e(fdate($a['starts_at'])) ?></p>
      <?php if ($done): ?>
        <p>✅ Você já avaliou este atendimento. Obrigado!</p>
        <a class="btn btn-primary" href="<?= e(url('/agendar')) ?>">Agendar de novo</a>
      <?php elseif ($a['status'] !== 'done'): ?>
        <p class="muted">A avaliação fica disponível depois do atendimento.</p>
      <?php else: ?>
        <form method="post" action="<?= e(url('/avaliar/' . $a['token'])) ?>">
          <?= csrf_field() ?>
          <div class="rate">
            <?php for ($i = 5; $i >= 1; $i--): ?>
              <input type="radio" name="rating" id="r<?= $i ?>" value="<?= $i ?>" required><label for="r<?= $i ?>" title="<?= $i ?> estrelas">★</label>
            <?php endfor; ?>
          </div>
          <label class="field mt"><span>Quer deixar um comentário? (opcional)</span><textarea name="comment" rows="3" maxlength="1000"></textarea></label>
          <button class="btn btn-primary btn-block" type="submit">Enviar avaliação</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</section>
