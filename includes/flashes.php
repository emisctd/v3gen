<?php foreach (get_flashes() as $f): ?>
  <div class="alert alert-<?= h($f['type']) ?> alert-dismissible fade show border-0 shadow-sm" role="alert">
    <?php
    $icons = ['success' => 'check-circle-fill', 'danger' => 'exclamation-triangle-fill',
              'warning' => 'exclamation-circle-fill', 'info' => 'info-circle-fill'];
    $icon  = $icons[$f['type']] ?? 'info-circle-fill';
    ?>
    <i class="bi bi-<?= $icon ?> me-2"></i><?= h($f['msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endforeach; ?>
