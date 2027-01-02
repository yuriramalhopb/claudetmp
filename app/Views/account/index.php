<?php use App\Models\User; $u = $user; ?>
<section class="page-head">
    <div class="container">
        <p class="eyebrow">Minha conta</p>
        <h1>E aí, <span><?= e(display_name($u)) ?></span></h1>
        <?php if ($u['status'] === 'pending'): ?>
            <div class="notice notice-warning"><?= icon('clock') ?> Seu cadastro está <strong>aguardando aprovação</strong>. Assim que for aprovado você poderá confirmar presença nas trilhas e enviar fotos.</div>
        <?php endif; ?>
    </div>
</section>
<section class="section">
    <div class="container two-col">
        <div>
            <?php if ($u['status'] === 'approved'): ?>
                <div class="section-head">
                    <h2>Minhas gravações</h2>
                    <a class="link-more" href="/trilhas-gravadas/enviar">Enviar trilha <?= icon('arrow') ?></a>
                </div>
                <?php if ($myTrails): ?>
                    <div class="rec-grid">
                        <?php foreach (array_slice($myTrails, 0, 6) as $trail): ?><?= $view->partial('member-trail-card', ['trail' => $trail]) ?><?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="empty">Você ainda não enviou nenhuma trilha gravada.</p>
                <?php endif; ?>
            <?php endif; ?>
            <h2>Minhas próximas trilhas</h2>
            <?php if ($agenda): ?>
                <div class="event-grid one">
                    <?php foreach ($agenda as $event): ?><?= $view->partial('event-card', ['event' => $event]) ?><?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="empty">Você ainda não confirmou presença em nenhuma trilha. <a href="/agenda">Ver agenda</a></p>
            <?php endif; ?>
        </div>
        <aside class="stack">
        <?php if ($u['status'] === 'approved'): ?>
        <div class="rider-card">
            <header><span><?= e($siteName) ?></span><span><?= e(plate((int) $u['id'])) ?></span></header>
            <div class="rider-card-body">
                <img src="<?= e(avatar_url($u)) ?>" alt="">
                <div>
                    <h3><?= e(display_name($u)) ?></h3>
                    <div><?= e(trim(($u['bike_brand'] ?? '') . ' ' . ($u['bike_model'] ?? ''))) ?></div>
                </div>
            </div>
            <footer>
                <dl>
                    <dt>Sangue</dt><dd><?= e($u['blood_type'] ?: '—') ?></dd>
                    <dt>SOS</dt><dd><?= e($u['emergency_phone'] ?: '—') ?></dd>
                    <dt>Desde</dt><dd><?= e(date('Y', strtotime($u['created_at']))) ?></dd>
                </dl>
                <div class="qr-box" data-qr="<?= e($profileUrl) ?>" data-qr-alt="QR Code do meu perfil" data-qr-cell="3">QR</div>
            </footer>
        </div>
        <p class="hint">Sua carteirinha digital. O QR Code abre o seu perfil público; os dados de emergência aparecem só para você.</p>
        <?php endif; ?>
        <div class="card">
            <h3><?= e($u['name']) ?></h3>
            <p class="muted"><?= e($u['email']) ?></p>
            <p><span class="tag"><?= e(User::STATUS[$u['status']] ?? '') ?></span> <span class="tag"><?= e(User::ROLES[$u['role']] ?? '') ?></span></p>
            <dl class="info-list compact">
                <div><dt>Moto</dt><dd><?= e(trim(($u['bike_brand'] ?? '') . ' ' . ($u['bike_model'] ?? ''))) ?: '—' ?></dd></div>
                <div><dt>Nível</dt><dd><?= e(User::EXPERIENCE[$u['experience']] ?? '') ?></dd></div>
                <div><dt>Cidade</dt><dd><?= e($u['city']) ?: '—' ?></dd></div>
            </dl>
            <a class="btn btn-block" href="/minha-conta/editar">Editar perfil</a>
            <a class="btn btn-ghost btn-block" href="/minha-conta/2fa">Verificação em duas etapas<?= !empty($u['totp_enabled_at']) ? ' ✔' : '' ?></a>
            <?php if ($u['status'] === 'approved'): ?>
                <a class="btn btn-ghost btn-block" href="/trilheiros/<?= (int) $u['id'] ?>">Ver meu perfil público</a>
                <a class="btn btn-ghost btn-block" href="/galeria/enviar">Enviar fotos</a>
            <?php endif; ?>
        </div>
        </aside>
    </div>
</section>
