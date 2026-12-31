<div class="podium">
    <?php foreach ([1, 0, 2] as $pos): if (!isset($ranking[$pos])) continue; $r = $ranking[$pos]; ?>
        <a class="podium-item p<?= $pos + 1 ?>" href="/trilheiros/<?= (int) $r['id'] ?>">
            <span class="medal"><?= ['🥇', '🥈', '🥉'][$pos] ?></span>
            <img src="<?= e(avatar_url($r)) ?>" alt="">
            <strong><?= e(display_name($r)) ?></strong>
            <small><?= (int) $r['trails'] ?> trilha(s) · <?= e(number_format((int) $r['km'], 0, ',', '.')) ?> km</small>
        </a>
    <?php endforeach; ?>
</div>
