<?php
$cid = (int)$case['id'];
$pid = (int)$case['user_id'];
$owners = onboarding_owners();
$kinds = onboarding_kinds();
$docTypes = hr_doc_types(true);
$pct = onboarding_progress($tasks);
$isExit = $case['kind'] === 'offboarding';
$canSeeHr = $isSelf || hr_can_view();
// The employee's own steps first, then the rest in owner order.
$groups = [];
foreach ($tasks as $t) {
    $groups[$t['owner']][] = $t;
}
$order = $isSelf ? ['employee', 'manager', 'hr', 'it'] : array_keys($owners);
?>
<?php if (!$isSelf): ?>
  <div class="mb-2 small"><a href="<?= e(url('onboarding')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('Onboarding')) ?></a></div>
<?php endif; ?>
<div class="page-head">
  <h1 class="d-flex align-items-center gap-2 flex-wrap"><?= avatar($case['name']) ?>
    <?= e($isSelf ? ($isExit ? t('My exit checklist') : t('My onboarding')) : $case['name']) ?>
    <span class="badge <?= $isExit ? 'bg-warning text-dark' : 'bg-info text-dark' ?>"><?= e($kinds[$case['kind']]) ?></span>
    <?= onboarding_status_badge($case['status']) ?></h1>
  <div class="actions d-flex flex-wrap gap-2">
    <?php if ($canSeeHr): ?>
      <a href="<?= e(url('hr', ['a' => 'view', 'id' => $pid])) ?>" class="btn btn-outline-secondary"><i class="bi bi-person-vcard"></i> <?= e($isSelf ? t('My employee details') : t('Employee record')) ?></a>
    <?php endif; ?>
  </div>
</div>

<?php if ($isSelf && !$isExit && $case['status'] === 'open'): ?>
  <div class="alert alert-info"><i class="bi bi-emoji-smile"></i> <?= e(t('Welcome! These are the steps for your first days. Some are yours; the rest are for your manager, HR and IT, so you can see how things are going.')) ?></div>
<?php endif; ?>

<?php if ($inviteLink): ?>
  <div class="card mb-3 border-warning">
    <div class="card-body">
      <label class="form-label fw-semibold" for="inviteLink"><i class="bi bi-link-45deg"></i> <?= e(t('Invite link for :name', ['name' => $case['name']])) ?></label>
      <div class="input-group">
        <input type="text" class="form-control font-monospace small ltr" id="inviteLink" value="<?= e($inviteLink) ?>" readonly>
        <button type="button" class="btn btn-outline-primary" data-copy="#inviteLink" data-copied="<?= e(t('Copied')) ?>"><?= e(t('Copy')) ?></button>
      </div>
      <div class="form-text"><?= e(t('Send this link to them privately. It lets them choose a password, works once, and expires in 3 days. It will not be shown again.')) ?></div>
    </div>
  </div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-8">
    <div class="card mb-3">
      <div class="card-body">
        <div class="d-flex justify-content-between small mb-1">
          <span><?= e(t(':done of :total steps done', ['done' => count(array_filter($tasks, fn($t) => $t['done_at'] !== null)), 'total' => count($tasks)])) ?></span>
          <strong><?= $pct ?>%</strong>
        </div>
        <?= progress_bar($pct) ?>
      </div>
    </div>

    <?php foreach ($order as $owner): if (empty($groups[$owner])) { continue; } [$ownerLabel, $ownerIcon] = $owners[$owner]; ?>
      <div class="card mb-3">
        <div class="card-header"><i class="bi <?= e($ownerIcon) ?> me-1"></i>
          <?= e($isSelf && $owner === 'employee' ? t('Your steps') : $ownerLabel) ?>
          <?php if ($owner === 'manager' && $managerName): ?><span class="text-muted small">· <?= e($managerName) ?></span><?php endif; ?>
        </div>
        <ul class="list-group list-group-flush">
          <?php foreach ($groups[$owner] as $t):
              $done = $t['done_at'] !== null;
              $canTick = onboarding_can_tick($t, $case);
              $overdue = !$done && $t['due_date'] && $t['due_date'] < today() && $case['status'] === 'open';
              $auto = in_array($t['type'], ['details', 'verify', 'document'], true); ?>
            <li class="list-group-item d-flex gap-2 align-items-start" id="task-<?= (int)$t['id'] ?>">
              <?php if ($canTick && ($t['type'] !== 'acknowledge' || $done || !$isSelf)): ?>
                <form method="post" action="<?= e(url('onboarding', ['a' => 'tick'])) ?>" class="m-0">
                  <?= csrf_field() ?><input type="hidden" name="task" value="<?= (int)$t['id'] ?>"><input type="hidden" name="done" value="<?= $done ? 0 : 1 ?>">
                  <button class="btn btn-sm <?= $done ? 'btn-success' : 'btn-outline-secondary' ?> px-2" title="<?= e($done ? t('Mark as not done') : t('Mark as done')) ?>" aria-label="<?= e($done ? t('Mark as not done') : t('Mark as done')) ?>"><i class="bi bi-check-lg"></i></button>
                </form>
              <?php else: ?>
                <span class="btn btn-sm disabled px-2 <?= $done ? 'btn-success' : 'btn-outline-secondary' ?>" aria-hidden="true"><i class="bi <?= $done ? 'bi-check-lg' : 'bi-circle' ?>"></i></span>
              <?php endif; ?>
              <div class="min-w-0 flex-grow-1">
                <div class="<?= $done ? 'text-muted text-decoration-line-through' : 'fw-semibold' ?>"><?= e($t['title']) ?></div>
                <?php if ($t['description'] && ($t['type'] !== 'acknowledge' || $done || !$isSelf)): ?>
                  <div class="small text-muted text-pre-wrap"><?= e($t['description']) ?></div>
                <?php endif; ?>
                <div class="small d-flex flex-wrap gap-2 mt-1">
                  <?php if ($done): ?>
                    <span class="text-success"><i class="bi bi-check2-circle"></i>
                      <?= e($t['done_by'] ? t('Done by :name on :date', ['name' => user_name((int)$t['done_by']), 'date' => fmt_date(substr($t['done_at'], 0, 10))]) : t('Done automatically on :date', ['date' => fmt_date(substr($t['done_at'], 0, 10))])) ?></span>
                  <?php elseif ($t['due_date']): ?>
                    <span class="<?= $overdue ? 'text-danger fw-semibold' : 'text-muted' ?>"><i class="bi bi-calendar-event"></i> <?= e(($overdue ? t('Overdue') . ': ' : t('Due') . ' ') . fmt_date($t['due_date'])) ?></span>
                  <?php endif; ?>
                  <?php if ($auto && !$done): ?>
                    <span class="text-muted"><i class="bi bi-magic"></i> <?= e(onboarding_types()[$t['type']]) ?><?= $t['type'] === 'document' && $t['doc_type'] ? ': ' . e($docTypes[$t['doc_type']] ?? $t['doc_type']) : '' ?></span>
                  <?php endif; ?>
                </div>
                <?php if (!$done && $case['status'] === 'open'): ?>
                  <?php if ($isSelf && $t['type'] === 'details'): ?>
                    <a href="<?= e(url('hr', ['a' => 'edit', 'id' => $pid])) ?>" class="btn btn-sm btn-primary mt-2"><i class="bi bi-pencil"></i> <?= e(t('Fill in my details')) ?></a>
                  <?php elseif ($t['type'] === 'document' && (hr_can_manage() || ($isSelf && $t['owner'] === 'employee'))): ?>
                    <a href="<?= e(url('hr', ['a' => 'view', 'id' => $pid]) . '#documents') ?>" class="btn btn-sm btn-outline-primary mt-2"><i class="bi bi-upload"></i> <?= e(t('Upload')) ?></a>
                  <?php elseif ($t['type'] === 'verify' && hr_can_manage()): ?>
                    <a href="<?= e(url('hr', ['a' => 'view', 'id' => $pid])) ?>" class="btn btn-sm btn-outline-primary mt-2"><i class="bi bi-patch-check"></i> <?= e(t('Open the employee record')) ?></a>
                  <?php elseif ($t['type'] === 'acknowledge' && $canTick && $isSelf): ?>
                    <form method="post" action="<?= e(url('onboarding', ['a' => 'tick'])) ?>" class="mt-2 p-2 rounded border">
                      <?= csrf_field() ?><input type="hidden" name="task" value="<?= (int)$t['id'] ?>"><input type="hidden" name="done" value="1">
                      <?php if ($t['description']): ?><div class="small text-pre-wrap mb-2"><?= e($t['description']) ?></div><?php endif; ?>
                      <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="accept" value="1" id="accept-<?= (int)$t['id'] ?>" required>
                        <label class="form-check-label small" for="accept-<?= (int)$t['id'] ?>"><?= e(t('I have read this and I accept it.')) ?></label>
                      </div>
                      <button class="btn btn-sm btn-primary"><?= e(t('Accept')) ?></button>
                    </form>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
              <?php if ($manage): ?>
                <form method="post" action="<?= e(url('onboarding', ['a' => 'delete_task'])) ?>" class="m-0" data-confirm="<?= e(t('Remove this step from the checklist?')) ?>">
                  <?= csrf_field() ?><input type="hidden" name="task" value="<?= (int)$t['id'] ?>">
                  <button class="btn btn-sm btn-link text-muted p-0" title="<?= e(t('Remove')) ?>" aria-label="<?= e(t('Remove')) ?>"><i class="bi bi-x-lg"></i></button>
                </form>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endforeach; ?>
    <?php if (!$tasks): ?><div class="card mb-3"><div class="card-body text-muted small"><?= e(t('This checklist has no steps yet.')) ?></div></div><?php endif; ?>

    <?php if ($manage && $case['status'] !== 'cancelled'): ?>
      <details class="card mb-3">
        <summary class="card-header"><i class="bi bi-plus-lg"></i> <?= e(t('Add a step')) ?></summary>
        <form method="post" action="<?= e(url('onboarding', ['a' => 'add_task', 'id' => $cid])) ?>" class="card-body row g-2">
          <?= csrf_field() ?>
          <div class="col-md-6"><label class="form-label small" for="nt_title"><?= e(t('Step')) ?></label>
            <input class="form-control form-control-sm" id="nt_title" name="title" maxlength="190" required></div>
          <div class="col-6 col-md-3"><label class="form-label small" for="nt_owner"><?= e(t('Who does it')) ?></label>
            <select class="form-select form-select-sm" id="nt_owner" name="owner">
              <?php foreach ($owners as $k => [$label]): ?><option value="<?= e($k) ?>"<?= selected('hr', $k) ?>><?= e($label) ?></option><?php endforeach; ?>
            </select></div>
          <div class="col-6 col-md-3"><label class="form-label small" for="nt_due"><?= e(t('Due date')) ?></label>
            <input type="date" class="form-control form-control-sm" id="nt_due" name="due_date"></div>
          <div class="col-12"><label class="form-label small" for="nt_desc"><?= e(t('Details (optional)')) ?></label>
            <textarea class="form-control form-control-sm" id="nt_desc" name="description" rows="2" maxlength="2000"></textarea></div>
          <div class="col-12"><button class="btn btn-sm btn-primary"><?= e(t('Add step')) ?></button></div>
        </form>
      </details>
    <?php endif; ?>
  </div>

  <div class="col-lg-4">
    <div class="card mb-3">
      <div class="card-body small">
        <ul class="list-unstyled mb-0 d-grid gap-1">
          <li><i class="bi bi-calendar-check me-1"></i> <?= e($isExit ? t('Last working day') : t('Joining date')) ?>: <strong><?= e(fmt_date($case['start_date'])) ?></strong></li>
          <li class="text-muted"><i class="bi bi-envelope me-1"></i> <?= e($case['email']) ?></li>
          <?php if ($case['department_name'] || $case['designation']): ?><li class="text-muted"><i class="bi bi-collection me-1"></i> <?= e(implode(' · ', array_filter([$case['department_name'], $case['designation']]))) ?></li><?php endif; ?>
          <li class="text-muted"><i class="bi bi-person-badge me-1"></i> <?= e(t('Manager')) ?>: <?= e($managerName ?: '—') ?></li>
          <?php if ($case['template_name']): ?><li class="text-muted"><i class="bi bi-list-check me-1"></i> <?= e(t('From template: :name', ['name' => $case['template_name']])) ?></li><?php endif; ?>
          <?php if ($case['completed_at']): ?><li class="text-success"><i class="bi bi-flag me-1"></i> <?= e(t('Completed on :date', ['date' => fmt_date(substr($case['completed_at'], 0, 10))])) ?></li><?php endif; ?>
        </ul>
      </div>
    </div>

    <?php if ($manage && !$isExit): ?>
      <div class="card mb-3">
        <div class="card-header"><i class="bi bi-envelope-paper me-1"></i> <?= e(t('Login invite')) ?></div>
        <div class="card-body small">
          <?php if ($case['last_login_at']): ?>
            <p class="text-success mb-2"><i class="bi bi-check-circle"></i> <?= e(t('Has logged in (last on :date).', ['date' => fmt_datetime($case['last_login_at'])])) ?></p>
          <?php elseif ($invite && $invite['used_at'] === null && $invite['expires_at'] > now()): ?>
            <p class="mb-2"><?= e(t('Invite sent on :date. The link expires on :expires.', ['date' => fmt_datetime($invite['created_at']), 'expires' => fmt_datetime($invite['expires_at'])])) ?></p>
          <?php elseif ($invite && $invite['used_at'] !== null): ?>
            <p class="mb-2"><?= e(t('They have set their password but not logged in yet.')) ?></p>
          <?php elseif ($invite): ?>
            <p class="text-danger mb-2"><?= e(t('The last invite expired on :date. Send a new one.', ['date' => fmt_datetime($invite['expires_at'])])) ?></p>
          <?php else: ?>
            <p class="text-muted mb-2"><?= e(t('No invite sent yet.')) ?></p>
          <?php endif; ?>
          <?php if ($case['status'] !== 'cancelled'): ?>
            <div class="d-flex flex-wrap gap-2">
              <form method="post" action="<?= e(url('onboarding', ['a' => 'invite', 'id' => $cid])) ?>" class="m-0"><?= csrf_field() ?>
                <button class="btn btn-sm btn-primary"><i class="bi bi-send"></i> <?= e($invite ? t('Send a new invite') : t('Send invite')) ?></button></form>
              <form method="post" action="<?= e(url('onboarding', ['a' => 'invite', 'id' => $cid])) ?>" class="m-0"><?= csrf_field() ?><input type="hidden" name="copy" value="1">
                <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-link-45deg"></i> <?= e(t('Get a link to copy')) ?></button></form>
            </div>
            <div class="form-text"><?= e(t('A new link replaces any earlier one.')) ?></div>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($manage): ?>
      <div class="card mb-3">
        <div class="card-body d-grid gap-2">
          <?php if ($case['status'] === 'cancelled'): ?>
            <form method="post" action="<?= e(url('onboarding', ['a' => 'reopen', 'id' => $cid])) ?>" class="d-grid"><?= csrf_field() ?>
              <button class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i> <?= e(t('Reopen checklist')) ?></button></form>
          <?php else: ?>
            <form method="post" action="<?= e(url('onboarding', ['a' => 'cancel', 'id' => $cid])) ?>" class="d-grid" data-confirm="<?= e(t('Cancel this checklist? Nobody will be asked to do its steps any more.')) ?>"><?= csrf_field() ?>
              <button class="btn btn-outline-danger"><i class="bi bi-x-circle"></i> <?= e(t('Cancel checklist')) ?></button></form>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($others): ?>
      <div class="card mb-3">
        <div class="card-header"><?= e(t('Other checklists')) ?></div>
        <ul class="list-group list-group-flush small">
          <?php foreach ($others as $o): ?>
            <li class="list-group-item d-flex gap-2 align-items-center">
              <a href="<?= e(url('onboarding', ['a' => 'view', 'id' => $o['id']])) ?>" class="text-decoration-none"><?= e($kinds[$o['kind']]) ?> · <?= e(fmt_date($o['start_date'])) ?></a>
              <span class="ms-auto"><?= onboarding_status_badge($o['status']) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
  </div>
</div>
