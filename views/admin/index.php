<?php
/**
 * Admin: users and the audit log.
 * @var array $users, $events, $me
 */
?>
<div class="page-head">
  <div>
    <h1>Admin</h1>
    <p><?= e(plural(count($users), 'account')) ?>. Deleting an account removes all of its mail, deals and its monster.</p>
  </div>
  <div class="page-head__actions">
    <a class="btn btn--primary" href="<?= e(url('admin', ['action' => 'create'])) ?>"><?= icon('plus') ?> New user</a>
  </div>
</div>

<section aria-labelledby="users-title" class="stack">
  <h2 id="users-title" class="visually-hidden">Users</h2>
  <div class="table-wrap">
    <table class="table">
      <caption class="visually-hidden">All user accounts</caption>
      <thead>
        <tr>
          <th scope="col">Name</th>
          <th scope="col">Email</th>
          <th scope="col">Role</th>
          <th scope="col">Status</th>
          <th scope="col" class="num">Emails</th>
          <th scope="col" class="num">Points</th>
          <th scope="col">Last login</th>
          <th scope="col"><span class="visually-hidden">Actions</span></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td><?= e($u['name']) ?><?= (int) $u['id'] === (int) $me['id'] ? ' <span class="tag">you</span>' : '' ?></td>
            <td><?= e($u['email']) ?></td>
            <td><span class="tag<?= $u['role'] === 'admin' ? ' tag--ok' : '' ?>"><?= e($u['role']) ?></span></td>
            <td><?= (int) $u['is_active'] === 1 ? 'Active' : '<span class="tag tag--warn">Switched off</span>' ?></td>
            <td class="num"><?= e($u['email_count']) ?></td>
            <td class="num"><?= e($u['total_xp']) ?></td>
            <td><?= e($u['last_login_at'] ? time_ago($u['last_login_at']) : 'never') ?></td>
            <td>
              <div class="btn-row">
                <a class="btn btn--sm" href="<?= e(url('admin', ['action' => 'edit', 'id' => $u['id']])) ?>"><?= icon('edit') ?> Edit<span class="visually-hidden"> <?= e($u['name']) ?></span></a>
                <?php if ((int) $u['id'] !== (int) $me['id']): ?>
                  <form method="post" action="<?= e(url('admin', ['action' => 'delete', 'id' => $u['id']])) ?>" class="inline"
                        data-confirm="Delete <?= e($u['name']) ?> and all of their mail? This can't be undone.">
                    <?= csrf_field() ?>
                    <button class="btn btn--sm btn--danger" type="submit"><?= icon('trash') ?> Delete<span class="visually-hidden"> <?= e($u['name']) ?></span></button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="panel" aria-labelledby="audit-title" style="margin-top: var(--s-6)">
  <div class="panel-title"><h2 id="audit-title">Recent activity</h2><span class="subtle">last 20 events</span></div>
  <?php if ($events === []): ?>
    <p class="muted">Nothing has happened yet. Suspiciously quiet.</p>
  <?php else: ?>
    <ul class="list-plain">
      <?php foreach ($events as $ev): ?>
        <li>
          <strong><?= e($ev['user_name'] ?? 'Deleted user') ?></strong>
          <span class="tag"><?= e($ev['action']) ?></span>
          <span class="subtle"><?= e(time_ago($ev['created_at'])) ?></span>
          <p class="subtle" style="margin:0"><?= e($ev['details']) ?></p>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
