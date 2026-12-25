<?php /* Recebe $perfil (Lnk\Acesso\Perfil) e $quando (texto do período). */ ?>
<?php if ($perfil['total']): ?>
<section class="caixa">
  <h2>Perfil dos acessos <small class="fraco"><?= $this->e($quando) ?></small></h2>
  <div class="perfil">
    <?php foreach ($perfil['grupos'] as $grupo => $itens): $soma = array_sum($itens); ?>
      <div>
        <h3><?= $grupo ?></h3>
        <table class="barras">
          <?php foreach ($itens as $nome => $n): $pct = $n / $soma * 100; ?>
            <tr>
              <td class="corta" title="<?= $this->e($nome) ?>"><?= $this->e($nome) ?></td>
              <td class="trilho"><svg viewBox="0 0 100 8" preserveAspectRatio="none" aria-hidden="true"><rect class="barra" width="<?= round(max(1, $pct), 1) ?>" height="8"/></svg></td>
              <td class="num"><?= $this->num($n) ?></td>
              <td class="num fraco"><?= $pct < 1 ? '<1' : round($pct) ?>%</td>
            </tr>
          <?php endforeach ?>
        </table>
      </div>
    <?php endforeach ?>
  </div>
  <h3>Horário do dia</h3>
  <?php $this->parcial('grafico', ['dias' => $perfil['horas'], 'horas' => true]) ?>
</section>
<?php endif ?>
