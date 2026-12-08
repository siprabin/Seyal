<?php
/**
 * Chat screen: conversation list on the left, the open pane on the right.
 * Expects $sidebar, $pane ('welcome', 'conversation', 'form', 'browse', 'search') and the pane's own variables.
 * On phones only one side shows at a time: the list, or the pane with a back link.
 */
$activeId = isset($c['id']) ? (int)$c['id'] : 0;
$item = function (array $s) use ($activeId) {
    $cls = 'chat-item' . ((int)$s['id'] === $activeId ? ' active' : '') . ($s['unread'] && !$s['muted'] ? ' unread' : '') . ($s['muted'] ? ' muted' : '');
    if ($s['type'] === 'dm') {
        $icon = avatar($s['dm_user_id'] ? $s['dm_user_name'] : user()['name'], 'avatar-sm');
    } else {
        $icon = '<i class="bi ' . ($s['type'] === 'project' ? 'bi-kanban' : ($s['is_private'] ? 'bi-lock' : 'bi-hash')) . '"></i>';
    }
    $n = $s['muted'] ? $s['mentions'] : $s['unread'];
    $badge = '<span class="badge rounded-pill ' . ($s['mentions'] ? 'bg-danger' : 'bg-secondary') . ($n ? '' : ' d-none') . '" data-unread>' . (int)$n . '</span>';
    $inactive = $s['type'] === 'dm' && $s['dm_user_id'] && !$s['dm_user_active'] ? ' text-decoration-line-through' : '';
    return '<a class="' . $cls . '" href="' . e(url('chat', ['c' => $s['id']])) . '" data-cid="' . (int)$s['id'] . '">'
        . '<span class="chat-item-icon">' . $icon . '</span><span class="chat-item-label text-truncate' . $inactive . '">' . e($s['label']) . '</span>'
        . ($s['muted'] ? '<i class="bi bi-bell-slash small opacity-50" title="' . e(t('Muted')) . '"></i>' : '') . $badge . '</a>';
};
$showList = $pane === 'welcome';
?>
<div class="chat-wrap card<?= $showList ? ' show-list' : ' show-pane' ?>">
  <aside class="chat-side">
    <div class="chat-side-head">
      <form method="get" action="<?= e(url('chat')) ?>" class="flex-grow-1" role="search">
        <input type="hidden" name="p" value="chat"><input type="hidden" name="a" value="search">
        <input type="search" name="q" class="form-control form-control-sm" placeholder="<?= e(t('Search messages')) ?>" aria-label="<?= e(t('Search messages')) ?>" value="<?= e($term ?? '') ?>">
      </form>
    </div>
    <div class="chat-side-body">
      <div class="chat-group-head">
        <span><?= e(t('Channels')) ?></span>
        <span class="ms-auto d-flex gap-1">
          <a href="<?= e(url('chat', ['a' => 'browse'])) ?>" class="btn btn-sm btn-link p-0" title="<?= e(t('Browse channels')) ?>" aria-label="<?= e(t('Browse channels')) ?>"><i class="bi bi-search"></i></a>
          <?php if (can('chat.create_channel')): ?><a href="<?= e(url('chat', ['a' => 'create'])) ?>" class="btn btn-sm btn-link p-0" title="<?= e(t('New channel')) ?>" aria-label="<?= e(t('New channel')) ?>"><i class="bi bi-plus-lg"></i></a><?php endif; ?>
        </span>
      </div>
      <?php foreach ($sidebar['channels'] as $s) echo $item($s); ?>

      <?php if ($sidebar['projects']): ?>
        <div class="chat-group-head"><span><?= e(t('Projects')) ?></span></div>
        <?php foreach ($sidebar['projects'] as $s) echo $item($s); ?>
      <?php endif; ?>

      <div class="chat-group-head">
        <span><?= e(t('Direct messages')) ?></span>
        <button type="button" class="btn btn-sm btn-link p-0 ms-auto" data-bs-toggle="modal" data-bs-target="#chatPeople" title="<?= e(t('New message')) ?>" aria-label="<?= e(t('New message')) ?>"><i class="bi bi-plus-lg"></i></button>
      </div>
      <?php foreach ($sidebar['dms'] as $s) echo $item($s); ?>
      <?php if (!$sidebar['dms']): ?><div class="small text-muted px-3 py-1"><?= e(t('No direct messages yet.')) ?></div><?php endif; ?>
    </div>
  </aside>

  <section class="chat-pane">
    <?php require __DIR__ . '/_' . $pane . '.php'; ?>
  </section>
</div>

<div class="modal fade" id="chatPeople" tabindex="-1" aria-labelledby="chatPeopleTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title fs-6" id="chatPeopleTitle"><?= e(t('New message')) ?></h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= e(t('Close')) ?>"></button>
      </div>
      <div class="modal-body p-0">
        <div class="p-2 border-bottom"><input type="search" class="form-control form-control-sm" placeholder="<?= e(t('Search people')) ?>" aria-label="<?= e(t('Search people')) ?>" data-people-filter></div>
        <div class="list-group list-group-flush">
          <?php foreach (chat_people() as $p): ?>
            <a class="list-group-item list-group-item-action d-flex align-items-center gap-2" href="<?= e(url('chat', ['a' => 'dm', 'user' => $p['id']])) ?>" data-person="<?= e(mb_strtolower($p['name'] . ' ' . $p['designation'])) ?>">
              <?= avatar($p['name'], 'avatar-sm') ?>
              <span class="min-w-0"><span class="d-block text-truncate"><?= e($p['name']) ?><?= (int)$p['id'] === uid() ? ' <span class="text-muted small">(' . e(t('you')) . ')</span>' : '' ?></span>
                <?php if ($p['designation']): ?><span class="d-block small text-muted text-truncate"><?= e($p['designation']) ?></span><?php endif; ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
document.querySelectorAll('[data-people-filter]').forEach(function (box) {
  box.addEventListener('input', function () {
    var q = box.value.trim().toLowerCase();
    document.querySelectorAll('[data-person]').forEach(function (a) { a.classList.toggle('d-none', q !== '' && a.getAttribute('data-person').indexOf(q) === -1); });
  });
});
document.getElementById('chatPeople').addEventListener('shown.bs.modal', function () { this.querySelector('[data-people-filter]').focus(); });
</script>
