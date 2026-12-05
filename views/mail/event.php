<?php /** @var string $title @var array $meta @var array $changes */ ?>
<!doctype html>
<html lang="pt-BR"><body style="margin:0;background:#f2f4f8;font-family:Segoe UI,Arial,sans-serif;color:#17202b">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f2f4f8;padding:24px 0"><tr><td align="center">
<table role="presentation" width="620" cellpadding="0" cellspacing="0" style="max-width:620px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #dbe1ea">
  <tr><td style="background:#0d1117;color:#ffffff;padding:18px 24px"><div style="font-size:12px;letter-spacing:.06em;text-transform:uppercase;color:#8b97a5">AlterarAD · Active Directory</div>
    <div style="font-size:20px;font-weight:700;margin-top:4px"><?= e($title) ?></div></td></tr>
  <tr><td style="padding:20px 24px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px">
      <?php foreach ($meta as $k => $v): ?><tr><td style="padding:5px 12px 5px 0;color:#5b6776;white-space:nowrap;vertical-align:top"><?= e($k) ?></td><td style="padding:5px 0;font-weight:600"><?= e((string) $v) ?></td></tr><?php endforeach; ?>
    </table>
    <?php if ($changes): ?>
    <div style="margin-top:18px;font-size:12px;text-transform:uppercase;letter-spacing:.06em;color:#5b6776">Alterações</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:8px;font-size:13px;border-collapse:collapse">
      <tr style="background:#f6f8fb"><th align="left" style="padding:8px 10px;border-bottom:1px solid #dbe1ea">Atributo</th><th align="left" style="padding:8px 10px;border-bottom:1px solid #dbe1ea">De</th><th align="left" style="padding:8px 10px;border-bottom:1px solid #dbe1ea">Para</th></tr>
      <?php foreach ($changes as $c): ?><tr>
        <td style="padding:8px 10px;border-bottom:1px solid #e8ecf2;vertical-align:top"><b><?= e(\App\Directory\AttributeCatalog::FIELDS[$c['attr']]['label'] ?? $c['attr']) ?></b></td>
        <td style="padding:8px 10px;border-bottom:1px solid #e8ecf2;color:#c8302f;vertical-align:top"><?= $c['old'] === '' ? '<i>(vazio)</i>' : nl2br(e($c['old'])) ?></td>
        <td style="padding:8px 10px;border-bottom:1px solid #e8ecf2;color:#008a17;vertical-align:top"><?= $c['new'] === '' ? '<i>(vazio)</i>' : nl2br(e($c['new'])) ?></td></tr><?php endforeach; ?>
    </table>
    <?php endif; ?>
  </td></tr>
  <tr><td style="padding:14px 24px;background:#f6f8fb;color:#5b6776;font-size:12px">Mensagem automática. Este aviso fica registrado na trilha de auditoria do AlterarAD.</td></tr>
</table></td></tr></table></body></html>
