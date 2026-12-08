<?php
/**
 * New channel ($c null) or a channel's details. Expects $c, $canAdmin, $members, $isMember.
 */
$editing = $c !== null;
$readOnly = $editing && (!$canAdmin || $c['archived_at']);
$memberIds = array_map(fn($m) => (int)$m['id'], $members);
$others = array_diff_key(array_map(fn($p) => $p['name'], chat_people()), array_flip(array_merge($memberIds, [uid()])));
?>
<div class="chat-pane-head">
  <?php require __DIR__ . '/_back.php'; ?>
  <?php if ($editing): ?>
    <a class="btn btn-link btn-sm px-0 me-1 d-none d-md-inline" href="<?= e(url('chat', ['c' => $c['id']])) ?>" aria-label="<?= e(t('Back to the channel')) ?>" title="<?= e(t('Back to the channel')) ?>"><i class="bi bi-arrow-left fs-5"></i></a>
  <?php endif; ?>
  <h2 class="h6 m-0 text-truncate"><?= e($editing ? t('Channel details') . ': #' . $c['name'] : t('New channel')) ?></h2>
</div>
<div class="chat-pane-scroll p-3">
  <form method="post" action="<?= e($editing ? url('chat', ['a' => 'settings', 'c' => $c['id']]) : url('chat', ['a' => 'create'])) ?>" style="max-width:560px">
    <?= csrf_field() ?>
    <div class="mb-3">
      <label class="form-label" for="ch_name"><?= e(t('Channel name')) ?></label>
      <div class="input-group">
        <span class="input-group-text">#</span>
        <input type="text" class="form-control" id="ch_name" name="name" maxlength="60" required<?= $readOnly ? ' readonly' : '' ?>
          value="<?= e(old('name', $c['name'] ?? '')) ?>" placeholder="<?= e(t('e.g. sales-team')) ?>">
      </div>
      <div class="form-text"><?= e(t('Lower-case letters, numbers and dashes. Spaces become dashes.')) ?></div>
    </div>
    <div class="mb-3">
      <label class="form-label" for="ch_topic"><?= e(t('What is it about?')) ?> <span class="text-muted small">(<?= e(t('optional')) ?>)</span></label>
      <input type="text" class="form-control" id="ch_topic" name="topic" maxlength="250"<?= $readOnly ? ' readonly' : '' ?> value="<?= e(old('topic', $c['topic'] ?? '')) ?>">
    </div>
    <?php if (!$editing): ?>
      <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" id="ch_private" name="is_private" value="1"<?= checked(old('is_private')) ?>>
        <label class="form-check-label" for="ch_private"><i class="bi bi-lock"></i> <?= e(t('Private: only the people added can find and read it')) ?></label>
      </div>
      <div class="mb-3">
        <label class="form-label" for="ch_members"><?= e(t('Add people')) ?> <span class="text-muted small">(<?= e(t('optional')) ?>)</span></label>
        <select class="form-select" id="ch_members" name="members[]" multiple size="8">
          <?php foreach ($others as $id => $name): ?><option value="<?= (int)$id ?>"><?= e($name) ?></option><?php endforeach; ?>
        </select>
        <div class="form-text"><?= e(t('Hold Ctrl (or Cmd on a Mac) to pick several people.')) ?></div>
      </div>
    <?php else: ?>
      <p class="small text-muted">
        <?= $c['is_private'] ? '<i class="bi bi-lock"></i> ' . e(t('Private channel')) : '<i class="bi bi-hash"></i> ' . e(t('Public channel')) ?>
        <?php if ($c['created_by']): ?> · <?= e(t('Created by :name on :date', ['name' => user_name((int)$c['created_by']), 'date' => fmt_date($c['created_at'])])) ?><?php endif; ?>
      </p>
    <?php endif; ?>
    <?php if (!$readOnly): ?>
      <button class="btn btn-primary"><?= e($editing ? t('Save') : t('Create channel')) ?></button>
      <a class="btn btn-link" href="<?= e($editing ? url('chat', ['c' => $c['id']]) : url('chat')) ?>"><?= e(t('Cancel')) ?></a>
    <?php endif; ?>
  </form>

  <?php if ($editing): ?>
    <hr>
    <h3 class="h6"><?= e(t('Members')) ?> <span class="badge bg-light text-dark"><?= count($members) ?></span></h3>
    <?php if ($c['is_private'] && $isMember && !$c['archived_at'] && $others): ?>
      <form method="post" action="<?= e(url('chat', ['a' => 'add_member', 'c' => $c['id']])) ?>" class="d-flex flex-wrap gap-2 align-items-start mb-3" style="max-width:560px">
        <?= csrf_field() ?>
        <select class="form-select form-select-sm flex-grow-1" name="members[]" multiple size="4" aria-label="<?= e(t('Add people')) ?>" style="min-width:220px">
          <?php foreach ($others as $id => $name): ?><option value="<?= (int)$id ?>"><?= e($name) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-outline-primary btn-sm"><i class="bi bi-person-plus"></i> <?= e(t('Add people')) ?></button>
      </form>
    <?php endif; ?>
    <ul class="list-group mb-3" style="max-width:560px">
      <?php foreach ($members as $m): ?>
        <li class="list-group-item d-flex align-items-center gap-2">
          <?= avatar($m['name'], 'avatar-sm') ?>
          <span class="min-w-0 flex-grow-1"><span class="d-block text-truncate<?= $m['is_active'] ? '' : ' text-decoration-line-through' ?>"><?= e($m['name']) ?></span>
            <?php if ($m['designation']): ?><span class="d-block small text-muted text-truncate"><?= e($m['designation']) ?></span><?php endif; ?></span>
          <?php if ((int)$m['id'] === (int)$c['created_by']): ?><span class="badge bg-primary-subtle text-primary-emphasis"><?= e(t('Creator')) ?></span><?php endif; ?>
          <?php if ($c['is_private'] && $canAdmin && (int)$m['id'] !== uid() && !$c['archived_at']): ?>
            <form method="post" action="<?= e(url('chat', ['a' => 'remove_member', 'c' => $c['id'], 'user' => $m['id']])) ?>" class="m-0" data-confirm="<?= e(t('Remove :name from this channel?', ['name' => $m['name']])) ?>"><?= csrf_field() ?>
              <button class="btn btn-sm btn-link text-danger p-0" title="<?= e(t('Remove')) ?>" aria-label="<?= e(t('Remove')) ?>"><i class="bi bi-x-circle"></i></button>
            </form>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php if ($canAdmin && !$c['is_default']): ?>
      <form method="post" action="<?= e(url('chat', ['a' => $c['archived_at'] ? 'unarchive' : 'archive', 'c' => $c['id']])) ?>"
        <?= $c['archived_at'] ? '' : 'data-confirm="' . e(t('Archive this channel? Nobody can post in it any more, but its messages stay readable.')) . '"' ?>>
        <?= csrf_field() ?>
        <button class="btn btn-sm <?= $c['archived_at'] ? 'btn-outline-primary' : 'btn-outline-danger' ?>"><i class="bi bi-archive"></i> <?= e($c['archived_at'] ? t('Restore channel') : t('Archive channel')) ?></button>
      </form>
    <?php endif; ?>
  <?php endif; ?>
</div>
