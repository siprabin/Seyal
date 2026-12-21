<?php
$pid = (int)$person['id'];
$fields = hr_fields();
$status = $profile['status'];
$manage = hr_can_manage();
$showPrivate = hr_can_view();
$hasSensitive = (bool)array_filter($fields, fn($f, $k) => !empty($f['sensitive']) && ($values[$k] ?? '') !== '', ARRAY_FILTER_USE_BOTH);
$docTypes = hr_doc_types();
$post = fn(string $a) => e(url('hr', ['a' => $a, 'id' => $pid]));
?>
<?php if (hr_can_view() && !$isSelf): ?>
  <div class="mb-2 small"><a href="<?= e(url('hr')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('Employee records')) ?></a></div>
<?php endif; ?>
<div class="page-head">
  <h1 class="d-flex align-items-center gap-2 flex-wrap"><?= avatar($person['name']) ?> <?= e($isSelf ? t('My employee details') : $person['name']) ?>
    <?= hr_status_badge($status) ?><?php if ($profile['locked']): ?> <span class="badge bg-dark"><i class="bi bi-lock-fill"></i> <?= e(t('Locked')) ?></span><?php endif; ?></h1>
  <div class="actions d-flex flex-wrap gap-2">
    <?php if (!$isSelf && hr_can_view()): ?>
      <a href="<?= e(url('leave', ['a' => 'person', 'id' => $pid])) ?>" class="btn btn-outline-secondary"><i class="bi bi-airplane"></i> <?= e(t('Leave')) ?></a>
    <?php endif; ?>
    <?php if (!$isSelf && salary_can_view()): ?>
      <a href="<?= e(url('salary', ['a' => 'person', 'id' => $pid])) ?>" class="btn btn-outline-secondary"><i class="bi bi-cash-stack"></i> <?= e(t('Salary')) ?></a>
    <?php endif; ?>
    <?php if ($hasSensitive): ?>
      <?php if ($revealed): ?>
        <form method="post" action="<?= $post('hide') ?>"><?= csrf_field() ?><button class="btn btn-outline-secondary"><i class="bi bi-eye-slash"></i> <?= e(t('Hide numbers')) ?></button></form>
      <?php else: ?>
        <form method="post" action="<?= $post('reveal') ?>"<?= $isSelf ? '' : ' data-confirm="' . e(t('Full numbers will be shown for 5 minutes. This is recorded in the audit log.')) . '"' ?>><?= csrf_field() ?><button class="btn btn-outline-secondary"><i class="bi bi-eye"></i> <?= e(t('Show full numbers')) ?></button></form>
      <?php endif; ?>
    <?php endif; ?>
    <?php if ($canEdit): ?>
      <a href="<?= e(url('hr', ['a' => 'edit', 'id' => $pid])) ?>" class="btn btn-primary"><i class="bi bi-pencil"></i> <?= e($isSelf && in_array($status, ['none', 'draft', 'changes'], true) ? t('Fill in my details') : t('Edit details')) ?></a>
    <?php endif; ?>
  </div>
</div>

<?php if ($status === 'changes' && $profile['hr_note']): ?>
  <div class="alert alert-danger"><i class="bi bi-exclamation-circle"></i> <strong><?= e(t('HR asked for changes:')) ?></strong> <?= nl2br(e($profile['hr_note'])) ?></div>
<?php endif; ?>
<?php if ($isSelf): ?>
  <?php if ($profile['locked']): ?>
    <div class="alert alert-secondary small"><i class="bi bi-lock"></i> <?= e(t('Your details are locked by HR. Ask HR if something needs to change.')) ?></div>
  <?php elseif (in_array($status, ['none', 'draft'], true)): ?>
    <div class="alert alert-info small"><i class="bi bi-info-circle"></i> <?= e(t('Please fill in your details and send them to HR. You can save and come back later.')) ?></div>
  <?php endif; ?>
  <p class="small text-muted"><i class="bi bi-shield-lock"></i> <?= e(t('Your details are stored encrypted. Only HR can see them. Your manager sees only your blood group and emergency contacts.')) ?></p>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-8 order-2 order-lg-1">
    <?php foreach (hr_groups() as $g => [$title, $icon]):
        $groupFields = array_filter($fields, fn($f) => $f['group'] === $g && (empty($f['private']) || $showPrivate));
        if (!$groupFields) { continue; } ?>
      <div class="card mb-3">
        <div class="card-header"><i class="bi <?= e($icon) ?> me-1"></i> <?= e($title) ?></div>
        <div class="card-body">
          <dl class="row mb-0 small">
            <?php foreach ($groupFields as $k => $f): $v = $values[$k] ?? ''; ?>
              <dt class="col-sm-5 fw-normal text-muted"><?= e($f['label']) ?></dt>
              <dd class="col-sm-7<?= ($f['type'] ?? '') === 'textarea' ? ' text-pre-wrap' : '' ?>">
                <?php if ($v === ''): ?><span class="text-muted">—</span>
                <?php elseif (!empty($f['sensitive']) && !$revealed): ?><span class="font-monospace ltr"><?= e(hr_mask($v)) ?></span>
                <?php else: ?><span<?= !empty($f['sensitive']) ? ' class="font-monospace ltr"' : '' ?>><?= e(hr_display($f, $v)) ?></span><?php endif; ?>
              </dd>
            <?php endforeach; ?>
          </dl>
        </div>
      </div>
    <?php endforeach; ?>

    <div class="card mb-3" id="documents">
      <div class="card-header"><i class="bi bi-paperclip me-1"></i> <?= e(t('Documents')) ?> <span class="badge bg-light text-dark"><?= count($docs) ?></span></div>
      <?php if (!$docs): ?><div class="card-body text-muted small"><?= e(t('No documents yet.')) ?></div><?php else: ?>
      <ul class="list-group list-group-flush small">
        <?php foreach ($docs as $d): $canDelete = $manage || ($isSelf && !$profile['locked'] && (int)$d['uploaded_by'] === uid()); ?>
          <li class="list-group-item d-flex align-items-center gap-2 flex-wrap">
            <i class="bi <?= $d['mime'] === 'application/pdf' ? 'bi-file-earmark-pdf text-danger' : 'bi-file-earmark-image text-primary' ?> fs-5"></i>
            <div class="min-w-0 flex-grow-1">
              <div class="fw-semibold"><?= e(hr_doc_types(true)[$d['doc_type']] ?? $d['doc_type']) ?></div>
              <a href="<?= e(url('hr', ['a' => 'doc', 'doc' => $d['id']])) ?>" target="_blank" rel="noopener" class="text-decoration-none text-break"><?= e($d['original_name']) ?></a>
              <span class="text-muted">· <?= e(human_size((int)$d['size_bytes'])) ?> · <?= e(fmt_date(substr($d['created_at'], 0, 10))) ?><?= $d['uploader'] ? ' · ' . e($d['uploader']) : '' ?></span>
            </div>
            <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('hr', ['a' => 'doc', 'doc' => $d['id'], 'download' => 1])) ?>" title="<?= e(t('Download')) ?>" aria-label="<?= e(t('Download')) ?>"><i class="bi bi-download"></i></a>
            <?php if ($canDelete): ?>
              <form method="post" action="<?= e(url('hr', ['a' => 'doc_delete', 'doc' => $d['id']])) ?>" data-confirm="<?= e(t('Delete this file?')) ?>"><?= csrf_field() ?>
                <button class="btn btn-sm btn-outline-danger" title="<?= e(t('Delete')) ?>" aria-label="<?= e(t('Delete')) ?>"><i class="bi bi-trash"></i></button></form>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <?php if ($canEdit): ?>
        <form method="post" enctype="multipart/form-data" action="<?= $post('upload') ?>" class="card-footer bg-white row g-2 align-items-end mx-0">
          <?= csrf_field() ?>
          <div class="col-md-4">
            <label class="form-label small mb-1" for="doc_type"><?= e(t('Document type')) ?></label>
            <select class="form-select form-select-sm" id="doc_type" name="doc_type" required>
              <option value="">—</option>
              <?php foreach ($docTypes as $k => $label): ?><option value="<?= e($k) ?>"><?= e($label) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-5">
            <label class="form-label small mb-1" for="hr_file"><?= e(t('File')) ?></label>
            <input type="file" class="form-control form-control-sm" id="hr_file" name="file" accept=".pdf,.jpg,.jpeg,.png,.webp" required>
          </div>
          <div class="col-md-3"><button class="btn btn-sm btn-primary w-100"><i class="bi bi-upload"></i> <?= e(t('Upload')) ?></button></div>
          <div class="col-12 form-text mt-1"><?= e(t('PDF, JPG, PNG or WEBP, up to :n MB. Files are stored encrypted.', ['n' => HR_DOC_MAX_MB])) ?></div>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-lg-4 order-1 order-lg-2">
    <div class="card mb-3">
      <div class="card-body">
        <div class="d-flex justify-content-between small mb-1"><span><?= e(t('Required details')) ?></span><strong><?= hr_completeness($values) ?>%</strong></div>
        <?= progress_bar(hr_completeness($values)) ?>
        <ul class="list-unstyled small text-muted mt-3 mb-0">
          <li><i class="bi bi-envelope me-1"></i> <?= e($person['email']) ?></li>
          <li><i class="bi bi-collection me-1"></i> <?= e($person['department_name'] ?: '—') ?> · <?= e($person['designation'] ?: role_label($person['role'])) ?></li>
          <?php if ($profile['submitted_at']): ?><li><i class="bi bi-send me-1"></i> <?= e(t('Sent to HR on :date', ['date' => fmt_datetime($profile['submitted_at'])])) ?></li><?php endif; ?>
          <?php if ($status === 'verified' && $profile['verified_at']): ?><li class="text-success"><i class="bi bi-patch-check me-1"></i> <?= e(t('Verified by :name on :date', ['name' => $verifier ?: '—', 'date' => fmt_datetime($profile['verified_at'])])) ?></li><?php endif; ?>
          <?php if ($profile['updated_at']): ?><li><i class="bi bi-clock me-1"></i> <?= e(t('Last updated')) ?>: <?= e(fmt_datetime($profile['updated_at'])) ?></li><?php endif; ?>
        </ul>
      </div>
    </div>

    <?php if ($checklists || $manage): $kinds = onboarding_kinds(); ?>
      <div class="card mb-3" id="checklists">
        <div class="card-header"><i class="bi bi-list-check me-1"></i> <?= e(t('Onboarding and exit')) ?></div>
        <?php if ($checklists): ?>
          <ul class="list-group list-group-flush small">
            <?php foreach ($checklists as $c): $cp = $c['total'] ? (int)floor($c['done'] * 100 / $c['total']) : 100; ?>
              <li class="list-group-item">
                <div class="d-flex align-items-center gap-2">
                  <a href="<?= e(url('onboarding', ['a' => 'view', 'id' => $c['id']])) ?>" class="fw-semibold text-decoration-none"><?= e($kinds[$c['kind']]) ?></a>
                  <span class="text-muted"><?= e(fmt_date($c['start_date'])) ?></span>
                  <span class="ms-auto"><?= onboarding_status_badge($c['status']) ?></span>
                </div>
                <?php if ($c['status'] === 'open'): ?><div class="mt-1"><?= progress_bar($cp) ?></div><?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <?php if ($manage):
            $openKinds = array_column(array_filter($checklists, fn($c) => $c['status'] === 'open'), 'kind');
            foreach (['onboarding', 'offboarding'] as $k):
                if (in_array($k, $openKinds, true)) { continue; }
                $tpls = onboarding_templates($k);
                if (!$tpls) { continue; }
                $isExitK = $k === 'offboarding';
                $date = $isExitK ? ($employment['exit_date'] ?? '') : ($employment['joining_date'] ?? ''); ?>
          <details class="card-body border-top py-2">
            <summary class="small"><i class="bi bi-plus-lg"></i> <?= e($isExitK ? t('Start exit checklist') : t('Start onboarding checklist')) ?></summary>
            <form method="post" action="<?= e(url('onboarding', ['a' => 'start'])) ?>" class="mt-2 d-grid gap-2">
              <?= csrf_field() ?>
              <input type="hidden" name="user_id" value="<?= $pid ?>"><input type="hidden" name="kind" value="<?= $k ?>">
              <label class="form-label small mb-0" for="sd_<?= $k ?>"><?= e($isExitK ? t('Last working day') : t('Date of joining')) ?></label>
              <input type="date" class="form-control form-control-sm" id="sd_<?= $k ?>" name="start_date" value="<?= e((string)$date) ?>" required>
              <label class="form-label small mb-0" for="tp_<?= $k ?>"><?= e(t('Checklist')) ?></label>
              <select class="form-select form-select-sm" id="tp_<?= $k ?>" name="template_id">
                <?php foreach ($tpls as $tp): ?><option value="<?= (int)$tp['id'] ?>"><?= e($tp['name']) ?></option><?php endforeach; ?>
              </select>
              <button class="btn btn-sm <?= $isExitK ? 'btn-outline-danger' : 'btn-outline-primary' ?>"><?= e(t('Start')) ?></button>
            </form>
          </details>
        <?php endforeach; endif; ?>
      </div>
    <?php endif; ?>

    <?php if ($letters || $offers || ($manage && !$isSelf)): ?>
      <div class="card mb-3" id="letters">
        <div class="card-header d-flex align-items-center"><i class="bi bi-envelope-paper me-1"></i> <?= e(t('Letters')) ?>
          <?php if ($manage && !$isSelf): ?><a class="btn btn-sm btn-outline-primary ms-auto py-0" href="<?= e(url('letters', ['a' => 'new', 'user_id' => $pid])) ?>"><i class="bi bi-plus-lg"></i> <?= e(t('Issue a letter')) ?></a><?php endif; ?>
        </div>
        <?php if ($letters || $offers): ?>
          <ul class="list-group list-group-flush small">
            <?php foreach ($letters as $lt): ?>
              <li class="list-group-item">
                <div class="d-flex align-items-center gap-2">
                  <a href="<?= e(url('letters', ['a' => 'view', 'id' => $lt['id']])) ?>" target="_blank" rel="noopener" class="fw-semibold text-decoration-none<?= $lt['status'] === 'withdrawn' ? ' text-decoration-line-through text-muted' : '' ?>"><?= e($lt['title']) ?></a>
                  <?php if (!$lt['shared']): ?><i class="bi bi-eye-slash text-muted" title="<?= e(t('Kept internal')) ?>"></i><?php endif; ?>
                  <span class="text-muted ms-auto text-nowrap"><?= e(fmt_date($lt['issued_on'])) ?></span>
                </div>
                <div class="text-muted d-flex align-items-center gap-2"><?= e($lt['ref_no']) ?>
                  <?php if ($lt['status'] === 'withdrawn'): ?><span class="ms-auto"><?= badge(letter_statuses(), 'withdrawn') ?></span><?php endif; ?>
                  <?php if ($manage && !$isSelf && $lt['status'] === 'issued'): ?>
                    <details class="ms-auto"><summary class="text-danger small"><?= e(t('Withdraw')) ?></summary>
                      <form method="post" action="<?= e(url('letters', ['a' => 'withdraw', 'id' => $lt['id']])) ?>" class="mt-1 d-grid gap-1"><?= csrf_field() ?>
                        <input type="text" class="form-control form-control-sm" name="reason" maxlength="255" required placeholder="<?= e(t('Why?')) ?>" aria-label="<?= e(t('Reason')) ?>">
                        <button class="btn btn-sm btn-outline-danger"><?= e(t('Withdraw letter')) ?></button>
                      </form>
                    </details>
                  <?php endif; ?>
                </div>
              </li>
            <?php endforeach; ?>
            <?php foreach ($offers as $o): ?>
              <li class="list-group-item d-flex align-items-center gap-2">
                <a href="<?= e(url('salary', ['a' => $isSelf ? 'my_offer' : 'offer', 'id' => $o['id']])) ?>" target="_blank" rel="noopener" class="fw-semibold text-decoration-none"><?= e(t('Offer letter')) ?></a>
                <?= offer_badge($o) ?>
                <span class="text-muted ms-auto text-nowrap"><?= e(fmt_date(substr($o['created_at'], 0, 10))) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <div class="card-body small text-muted"><?= e(t('No letters yet.')) ?></div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if ($manage): ?>
      <div class="card mb-3">
        <div class="card-header"><i class="bi bi-person-check me-1"></i> <?= e(t('HR actions')) ?></div>
        <div class="card-body d-grid gap-2">
          <?php if ($status !== 'verified'): ?>
            <form method="post" action="<?= $post('verify') ?>" class="d-grid"><?= csrf_field() ?>
              <button class="btn btn-success"><i class="bi bi-patch-check"></i> <?= e(t('Mark as verified')) ?></button></form>
          <?php endif; ?>
          <form method="post" action="<?= $post($profile['locked'] ? 'unlock' : 'lock') ?>" class="d-grid"><?= csrf_field() ?>
            <button class="btn btn-outline-secondary"><i class="bi <?= $profile['locked'] ? 'bi-unlock' : 'bi-lock' ?>"></i> <?= e($profile['locked'] ? t('Unlock') : t('Lock (employee cannot edit)')) ?></button></form>
          <details>
            <summary class="btn btn-outline-danger w-100"><i class="bi bi-arrow-return-left"></i> <?= e(t('Ask for changes')) ?></summary>
            <form method="post" action="<?= $post('changes') ?>" class="mt-2"><?= csrf_field() ?>
              <label class="form-label small" for="hr_note"><?= e(t('What should the employee change?')) ?></label>
              <textarea class="form-control form-control-sm mb-2" id="hr_note" name="note" rows="3" maxlength="500" required></textarea>
              <button class="btn btn-sm btn-danger"><?= e(t('Send')) ?></button>
            </form>
          </details>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>
