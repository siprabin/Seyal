<?php $kinds = onboarding_kinds(); ?>
<div class="mb-2 small"><a href="<?= e(url('onboarding')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('Onboarding')) ?></a></div>
<div class="page-head">
  <h1><?= e(t('Checklist templates')) ?></h1>
  <div class="actions d-flex flex-wrap gap-2">
    <a href="<?= e(url('onboarding', ['a' => 'template', 'kind' => 'onboarding'])) ?>" class="btn btn-outline-primary"><i class="bi bi-plus-lg"></i> <?= e(t('New onboarding template')) ?></a>
    <a href="<?= e(url('onboarding', ['a' => 'template', 'kind' => 'offboarding'])) ?>" class="btn btn-outline-primary"><i class="bi bi-plus-lg"></i> <?= e(t('New exit template')) ?></a>
  </div>
</div>
<p class="text-muted small"><?= e(t('A template is copied when a checklist starts. Changing a template does not change checklists that have already started.')) ?></p>
<div class="card table-card">
  <table class="table table-hover align-middle">
    <thead class="table-light"><tr>
      <th><?= e(t('Name')) ?></th><th><?= e(t('Used for')) ?></th><th class="text-center"><?= e(t('Steps')) ?></th><th></th>
    </tr></thead>
    <tbody>
    <?php foreach ($templates as $tp): ?>
      <tr>
        <td><a href="<?= e(url('onboarding', ['a' => 'template', 'id' => $tp['id']])) ?>" class="fw-semibold text-decoration-none"><?= e($tp['name']) ?></a>
          <?php if ($tp['is_default']): ?><span class="badge bg-light text-dark ms-1"><?= e(t('Default')) ?></span><?php endif; ?></td>
        <td><span class="badge <?= $tp['kind'] === 'offboarding' ? 'bg-warning text-dark' : 'bg-info text-dark' ?>"><?= e($kinds[$tp['kind']]) ?></span></td>
        <td class="text-center"><?= (int)$tp['items'] ?></td>
        <td class="text-end">
          <form method="post" action="<?= e(url('onboarding', ['a' => 'template_delete', 'id' => $tp['id']])) ?>" class="d-inline" data-confirm="<?= e(t('Delete this template?')) ?>"><?= csrf_field() ?>
            <button class="btn btn-sm btn-outline-danger" title="<?= e(t('Delete')) ?>" aria-label="<?= e(t('Delete')) ?>"><i class="bi bi-trash"></i></button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
