<div class="page-head"><h1>Comissões</h1></div>
<form class="filters" method="get" action="<?= e(url('/admin/comissoes')) ?>">
  <label class="field"><span>De</span><input type="date" name="de" value="<?= e($from) ?>"></label>
  <label class="field"><span>Até</span><input type="date" name="ate" value="<?= e($to) ?>"></label>
  <button class="btn" type="submit">Filtrar</button>
</form>
<div class="card">
  <p class="muted small">Calculada sobre o valor recebido dos serviços (já com desconto), pelo percentual do profissional na data do atendimento. Gorjetas ficam 100% com o profissional. Produtos não entram.</p>
  <div class="table-wrap"><table class="table">
    <tr><th>Profissional</th><th class="num">Atendimentos</th><th class="num">Faturado</th><th class="num">%</th><th class="num">Comissão</th><th class="num">Gorjetas</th><th class="num">Já pago</th><th class="num">A pagar</th><?php if ($canPay): ?><th></th><?php endif; ?></tr>
    <?php foreach ($rows as $r): $p = $paid[(int)$r['id']] ?? 0.0; $due = (float)$r['commission'] + (float)$r['tips'] - $p; ?>
      <tr>
        <td><strong><?= e($r['name']) ?></strong></td>
        <td class="num"><?= (int)$r['cnt'] ?></td>
        <td class="num"><?= e(money($r['base'])) ?></td>
        <td class="num"><?= e(num($r['commission_pct'], 1)) ?>%</td>
        <td class="num"><?= e(money($r['commission'])) ?></td>
        <td class="num"><?= e(money($r['tips'])) ?></td>
        <td class="num"><?= e(money($p)) ?></td>
        <td class="num"><strong><?= e(money($due)) ?></strong></td>
        <?php if ($canPay): ?>
          <td>
            <form method="post" action="<?= e(url('/admin/comissoes/pagar')) ?>" class="row" style="flex-wrap:nowrap">
              <?= csrf_field() ?><input type="hidden" name="barber_id" value="<?= (int)$r['id'] ?>">
              <input type="text" name="amount" value="<?= e($due > 0 ? num($due) : '') ?>" inputmode="decimal" style="width:100px;min-height:34px" aria-label="Valor">
              <button class="btn btn-sm" type="submit" data-confirm="Registrar pagamento de comissão para <?= e($r['name']) ?>?">Registrar pagamento</button>
            </form>
          </td>
        <?php endif; ?>
      </tr>
    <?php endforeach; ?>
  </table></div>
</div>
