<?php foreach ((array)\App\Core\Session::pull('flash', []) as $f): ?>
  <div class="flash <?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div>
<?php endforeach; ?>
