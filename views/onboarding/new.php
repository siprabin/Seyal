<?php
$memberRole = (int)val("SELECT id FROM roles WHERE slug = 'member'");
$mailOn = mail_configured();
$field = function (string $k, array $fd) {
    $id = 'f_' . $k;
    $v = (string)old($k, $fd['default'] ?? '');
    echo '<label class="form-label" for="' . $id . '">' . e($fd['label']) . '</label>';
    if (($fd['type'] ?? 'text') === 'select') {
        echo '<select class="form-select" id="' . $id . '" name="' . $k . '"><option value="">—</option>';
        foreach ($fd['options'] as $ok => $ol) {
            echo '<option value="' . e($ok) . '"' . selected($v, $ok) . '>' . e($ol) . '</option>';
        }
        echo '</select>';
    } else {
        echo '<input class="form-control" type="' . (($fd['type'] ?? '') === 'date' ? 'date' : 'text') . '" id="' . $id . '" name="' . $k . '" value="' . e($v) . '" maxlength="' . (int)($fd['max'] ?? 190) . '">';
    }
};
?>
<div class="mb-2 small"><a href="<?= e(url('onboarding')) ?>" class="text-decoration-none"><i class="bi bi-arrow-left"></i> <?= e(t('Onboarding')) ?></a></div>
<div class="page-head"><h1><?= e(t('New joiner')) ?></h1></div>
<p class="text-muted small"><?= e(t('This creates their login, records their employment details and starts their onboarding checklist. They choose their own password from the invite email.')) ?></p>
<form method="post" class="card" autocomplete="off">
  <?= csrf_field() ?>
  <div class="card-body">
    <h2 class="h6 mb-3"><i class="bi bi-person me-1"></i> <?= e(t('Who is joining')) ?></h2>
    <div class="row g-3 mb-4">
      <div class="col-md-6">
        <label class="form-label" for="name"><?= e(t('Full name')) ?> <span class="text-danger">*</span></label>
        <input class="form-control" id="name" name="name" value="<?= e(old('name')) ?>" maxlength="120" required autofocus>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="email"><?= e(t('Work email (used to log in)')) ?> <span class="text-danger">*</span></label>
        <input type="email" class="form-control" id="email" name="email" value="<?= e(old('email')) ?>" maxlength="190" required>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="designation"><?= e(t('Designation')) ?></label>
        <input class="form-control" id="designation" name="designation" value="<?= e(old('designation')) ?>" maxlength="120" placeholder="<?= e(t('e.g. Senior Developer')) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label" for="phone"><?= e(t('Phone')) ?></label>
        <input class="form-control" id="phone" name="phone" value="<?= e(old('phone')) ?>" maxlength="40">
      </div>
      <div class="col-md-4">
        <label class="form-label" for="role_id"><?= e(t('Role')) ?> <span class="text-danger">*</span></label>
        <select class="form-select" id="role_id" name="role_id" required>
          <?php foreach ($roles as $r): ?><option value="<?= (int)$r['id'] ?>"<?= selected(old('role_id', $memberRole), $r['id']) ?>><?= e(role_label($r['slug'])) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="department_id"><?= e(t('Department')) ?></label>
        <select class="form-select" id="department_id" name="department_id">
          <option value="">—</option>
          <?php foreach ($departments as $d): ?><option value="<?= (int)$d['id'] ?>"<?= selected(old('department_id'), $d['id']) ?>><?= e($d['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="reports_to"><?= e(t('Reports to')) ?></label>
        <select class="form-select" id="reports_to" name="reports_to">
          <option value="">—</option>
          <?php foreach ($managers as $m): ?><option value="<?= (int)$m['id'] ?>"<?= selected(old('reports_to'), $m['id']) ?>><?= e($m['name']) ?><?= $m['designation'] ? ' — ' . e($m['designation']) : '' ?></option><?php endforeach; ?>
        </select>
        <div class="form-text"><?= e(t('Their manager gets an email with their steps on the checklist.')) ?></div>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="lang"><?= e(t('Language')) ?></label>
        <select class="form-select" id="lang" name="lang">
          <?php foreach (SUPPORTED_LANGS as $code => $label): ?><option value="<?= e($code) ?>"<?= selected(old('lang', setting('default_lang', 'en')), $code) ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>

    <h2 class="h6 mb-3"><i class="bi bi-briefcase me-1"></i> <?= e(t('Employment')) ?></h2>
    <div class="row g-3 mb-4">
      <div class="col-md-4">
        <label class="form-label" for="joining_date"><?= e(t('Date of joining')) ?> <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="joining_date" name="joining_date" value="<?= e(old('joining_date')) ?>" required>
      </div>
      <?php foreach ($empFields as $k => $fd): ?>
        <div class="col-md-4"><?php $field($k, $fd); ?></div>
      <?php endforeach; ?>
    </div>

    <?php if ($withSalary): $fm = (string)old('offer_fill_mode', 'ctc'); $fm = array_key_exists($fm, salary_fill_modes()) ? $fm : 'ctc'; ?>
    <h2 class="h6 mb-1"><i class="bi bi-cash-stack me-1"></i> <?= e(t('Salary and offer letter')) ?></h2>
    <p class="small text-muted mb-3"><?= e(t('Optional. The salary is saved from the joining date and split into components the same way as on the salary page; you can fine-tune it there later.')) ?></p>
    <div class="row g-3 mb-4" data-salary-quote data-quote-url="<?= e(url('salary', ['a' => 'quote'])) ?>">
      <div class="col-md-7">
        <div class="btn-group flex-wrap mb-2" role="group" aria-label="<?= e(t('Fill the amounts from')) ?>">
          <?php foreach (salary_fill_modes() as $k => $label): ?>
            <input type="radio" class="btn-check" name="offer_fill_mode" id="ofm_<?= e($k) ?>" value="<?= e($k) ?>"<?= checked($fm === $k) ?>>
            <label class="btn btn-outline-primary btn-sm" for="ofm_<?= e($k) ?>"><?= e($label) ?></label>
          <?php endforeach; ?>
        </div>
        <div class="input-group">
          <span class="input-group-text"><?= e(currency_symbol()) ?></span>
          <input type="number" class="form-control" id="offer_fill_amount" name="offer_fill_amount" min="0" step="<?= e(money_step()) ?>" value="<?= e(old('offer_fill_amount')) ?>" aria-label="<?= e(t('Amount')) ?>" placeholder="<?= e(t('Leave empty to add the salary later')) ?>">
        </div>
        <div class="form-check form-switch mt-3">
          <input class="form-check-input" type="checkbox" role="switch" id="send_offer" name="send_offer" value="1"<?= checked(old('send_offer')) ?>>
          <label class="form-check-label" for="send_offer"><?= e(t('Email them the offer letter now')) ?></label>
          <div class="form-text"><?= e(t('They can view, print and accept or decline it from the link, without logging in. The letter text is set in Settings → HR & Payroll.')) ?></div>
        </div>
        <div class="mt-2">
          <label class="form-label small mb-1" for="offer_to"><?= e(t('Send the offer letter to')) ?></label>
          <input type="email" class="form-control form-control-sm" id="offer_to" name="offer_to" value="<?= e(old('offer_to')) ?>" maxlength="190" placeholder="<?= e(t('Their work email, or a personal email')) ?>">
        </div>
      </div>
      <div class="col-md-5">
        <div class="card table-card"><div data-quote-box class="small text-muted p-3"><?= e(t('Enter an amount to see the gross pay, take-home and CTC.')) ?></div></div>
      </div>
    </div>
    <?php endif; ?>

    <h2 class="h6 mb-3"><i class="bi bi-list-check me-1"></i> <?= e(t('Checklist and invite')) ?></h2>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label" for="template_id"><?= e(t('Onboarding checklist')) ?></label>
        <select class="form-select" id="template_id" name="template_id">
          <?php foreach ($templates as $tp): ?><option value="<?= (int)$tp['id'] ?>"<?= selected(old('template_id', $templates[0]['id'] ?? ''), $tp['id']) ?>><?= e($tp['name']) ?></option><?php endforeach; ?>
        </select>
        <div class="form-text"><?= e(t('Due dates are counted from the joining date.')) ?> <a href="<?= e(url('onboarding', ['a' => 'templates'])) ?>"><?= e(t('Edit templates')) ?></a></div>
      </div>
      <div class="col-md-6 d-flex align-items-start pt-md-4">
        <div class="form-check form-switch mt-md-2">
          <input class="form-check-input" type="checkbox" role="switch" id="send_invite" name="send_invite" value="1"<?= checked(old('send_invite', $mailOn ? '1' : '')) ?>>
          <label class="form-check-label" for="send_invite"><?= e(t('Email them an invite now')) ?></label>
          <div class="form-text"><?= e($mailOn ? t('The email has a link to choose their password. It works for 3 days.') : t('Email is not set up, so you will get a link to copy and send yourself.')) ?></div>
        </div>
      </div>
    </div>
  </div>
  <div class="card-footer bg-white d-flex gap-2">
    <button class="btn btn-primary"><i class="bi bi-person-plus"></i> <?= e(t('Add new joiner')) ?></button>
    <a href="<?= e(url('onboarding')) ?>" class="btn btn-outline-secondary"><?= e(t('Cancel')) ?></a>
  </div>
</form>
