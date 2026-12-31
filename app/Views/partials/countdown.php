<?php /** @var string $start */ ?>
<div class="countdown" data-countdown="<?= e(date('c', (int) strtotime($start))) ?>">
    <div><b data-cd="d">--</b><span>dias</span></div>
    <div><b data-cd="h">--</b><span>horas</span></div>
    <div><b data-cd="m">--</b><span>min</span></div>
    <div><b data-cd="s">--</b><span>seg</span></div>
</div>
