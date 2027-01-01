<h1>Trilhas gravadas</h1>
<p class="muted">Trilhas enviadas pelos trilheiros. Confira o percurso antes de publicar: ele pode passar por propriedade particular.</p>
<?php if ($trails): ?>
<div class="table-wrap">
    <table class="table">
        <thead><tr><th>Trilha</th><th>Trilheiro</th><th>Data</th><th>Km</th><th>Origem</th><th>Situação</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($trails as $t): ?>
            <tr>
                <td><a href="/trilhas-gravadas/<?= (int) $t['id'] ?>" target="_blank"><?= e($t['title']) ?></a></td>
                <td><?= e(display_name($t)) ?></td>
                <td class="nowrap"><?= e(date('d/m/Y H:i', strtotime($t['recorded_at']))) ?></td>
                <td><?= e(number_format((float) $t['km'], 1, ',', '.')) ?></td>
                <td><?= $t['source'] === 'app' ? 'App' : 'GPX' ?></td>
                <td><span class="tag tag-status-<?= e($t['status']) ?>"><?= e(App\Models\MemberTrail::STATUS[$t['status']] ?? $t['status']) ?></span></td>
                <td class="right nowrap">
                    <?php if ($t['status'] === 'pending'): ?>
                        <form method="post" action="/admin/gravadas/<?= (int) $t['id'] ?>/aprovar" class="inline-form"><?= $csrf->field() ?><button class="btn btn-sm btn-primary" type="submit">Publicar</button></form>
                    <?php endif; ?>
                    <form method="post" action="/admin/gravadas/<?= (int) $t['id'] ?>/excluir" class="inline-form" data-confirm="Excluir esta trilha?"><?= $csrf->field() ?><button class="btn btn-sm btn-danger" type="submit">Excluir</button></form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?><p class="empty">Nenhuma trilha enviada ainda.</p><?php endif; ?>
