<div class="page-head"><h1>Vendas de balcão</h1></div>
<div class="grid c2">
  <div class="card">
    <h3>Nova venda</h3>
    <?php if (!$products): ?><p class="muted">Nenhum produto com estoque. Cadastre em <a href="<?= e(url('/admin/produtos')) ?>">Produtos</a>.</p><?php else: ?>
    <form method="post" action="<?= e(url('/admin/vendas')) ?>">
      <?= csrf_field() ?>
      <?php foreach ($products as $p): ?>
        <div class="row between" style="margin-bottom:6px">
          <span><?= e($p['name']) ?> <span class="muted small">· <?= e(money($p['price'])) ?> · estoque <?= (int)$p['stock'] ?></span></span>
          <input type="number" name="products[<?= (int)$p['id'] ?>]" min="0" max="<?= (int)$p['stock'] ?>" value="0" data-product-price="<?= e($p['price']) ?>" style="width:80px;min-height:36px">
        </div>
      <?php endforeach; ?>
      <p><strong>Total: <span id="products-total">R$ 0,00</span></strong></p>
      <div class="grid c2">
        <?= select('Forma de pagamento', 'payment_method', PAYMENT_METHODS, 'pix') ?>
        <label class="field"><span>Profissional (opcional)</span>
          <select name="barber_id"><option value="0">—</option><?php foreach ($barbers as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['name']) ?></option><?php endforeach; ?></select></label>
      </div>
      <?= field('WhatsApp do cliente (opcional)', 'customer_phone', '', ['type' => 'tel', 'data-phone' => true]) ?>
      <button class="btn btn-primary" type="submit">Registrar venda</button>
    </form>
    <?php endif; ?>
  </div>
  <div class="card">
    <h3>Últimas vendas</h3>
    <?php if (!$recent): ?><p class="muted">Sem vendas.</p><?php endif; ?>
    <?php foreach ($recent as $s): ?>
      <div class="svc">
        <div><strong>#<?= (int)$s['id'] ?></strong> · <?= e($s['items']) ?><div class="muted small"><?= e(fdate($s['created_at'], 'd/m H:i')) ?> · <?= e(PAYMENT_METHODS[$s['payment_method']] ?? '') ?><?= $s['cname'] ? ' · ' . e($s['cname']) : '' ?></div></div>
        <div class="price"><?= e(money($s['total'])) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
