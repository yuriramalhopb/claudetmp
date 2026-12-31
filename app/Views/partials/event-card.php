<?php
use App\Models\Event;
$ev = $event;
$time = date('H:i', strtotime($ev['start_at']));
?>
<article class="event-card<?= $ev['is_own'] ? ' is-own' : '' ?>">
    <a class="event-date" href="/agenda/<?= (int) $ev['id'] ?>" aria-label="<?= e($ev['title']) ?>">
        <span><?= month_short($ev['start_at']) ?></span>
        <strong><?= date('d', strtotime($ev['start_at'])) ?></strong>
        <small><?= e(weekday_br($ev['start_at'])) ?></small>
    </a>
    <div class="event-body">
        <div class="tags">
            <?php if ($ev['is_own']): ?><span class="tag tag-ducks">Ducks</span><?php else: ?><span class="tag">Outra turma</span><?php endif; ?>
            <?php if (!empty($ev['level'])): ?><span class="tag tag-level-<?= e($ev['level']) ?>"><?= e(Event::LEVELS[$ev['level']] ?? $ev['level']) ?></span><?php endif; ?>
        </div>
        <h3><a href="/agenda/<?= (int) $ev['id'] ?>"><?= e($ev['title']) ?></a></h3>
        <p class="meta">
            <span><?= icon('pin') ?><?= e(trim($ev['city'] . (!empty($ev['state']) ? ' / ' . $ev['state'] : ''))) ?></span>
            <?php if ($time !== '00:00'): ?><span><?= icon('clock') ?><?= str_replace(':', 'h', $time) ?></span><?php endif; ?>
            <?php if (!empty($ev['distance_km'])): ?><span><?= icon('route') ?><?= (int) $ev['distance_km'] ?> km</span><?php endif; ?>
        </p>
        <?php if (!empty($ev['price'])): ?><p class="meta"><span><?= icon('money') ?><?= e($ev['price']) ?></span></p><?php endif; ?>
        <?php if (!empty($ev['organizer']) && !$ev['is_own']): ?><p class="meta"><span><?= icon('users') ?><?= e($ev['organizer']) ?></span></p><?php endif; ?>
        <?php if (isset($ev['going']) && (int) $ev['going'] > 0): ?><p class="meta going"><?= (int) $ev['going'] ?> confirmado(s)</p><?php endif; ?>
    </div>
</article>
