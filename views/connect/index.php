<?php
/**
 * Connect an inbox.
 * @var array $accounts
 * @var bool $imapReady
 * @var int $fetchLimit
 */
$providerWords = ['demo' => 'Demo mailbox', 'import' => 'File imports', 'imap' => 'IMAP'];
?>
<div class="page-head">
  <div>
    <h1>Connect an inbox</h1>
  </div>
</div>

<div class="dash-grid">
  <section class="span-7 stack" aria-labelledby="boxes-title">
    <h2 id="boxes-title">Your mailboxes</h2>
    <div class="table-wrap">
      <table class="table">
        <caption class="visually-hidden">Connected mailboxes</caption>
        <thead><tr><th scope="col">Mailbox</th><th scope="col">Type</th><th scope="col" class="num">Emails</th><th scope="col">Last synced</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
        <tbody>
          <?php foreach ($accounts as $a): ?>
            <tr>
              <td>
                <strong><?= e($a['label']) ?></strong>
                <?php if ($a['provider'] === 'imap'): ?>
                  <div class="subtle"><?= e($a['imap_username']) ?> on <?= e($a['imap_host']) ?>:<?= e($a['imap_port']) ?><?= (int) $a['has_secret'] === 1 ? ' · password encrypted' : '' ?></div>
                <?php endif; ?>
              </td>
              <td><span class="tag"><?= e($providerWords[$a['provider']]) ?></span></td>
              <td class="num"><?= e($a['email_count']) ?></td>
              <td><?= e($a['last_synced_at'] ? time_ago($a['last_synced_at']) : 'never') ?></td>
              <td>
                <div class="btn-row">
                  <?php if ($a['provider'] === 'import'): ?>
                    <a class="btn btn--sm" href="<?= e(url('import')) ?>"><?= icon('upload') ?> Import files</a>
                  <?php else: ?>
                    <form method="post" action="<?= e(url('connect', ['action' => 'sync', 'id' => $a['id']])) ?>" class="inline">
                      <?= csrf_field() ?>
                      <button class="btn btn--sm" type="submit"<?= $a['provider'] === 'imap' && !$imapReady ? ' aria-disabled="true" title="Needs the PHP imap extension"' : '' ?>><?= icon('refresh') ?> Sync<span class="visually-hidden"> <?= e($a['label']) ?></span></button>
                    </form>
                  <?php endif; ?>
                  <?php if ($a['provider'] === 'imap'): ?>
                    <form method="post" action="<?= e(url('connect', ['action' => 'delete', 'id' => $a['id']])) ?>" class="inline" data-confirm="Disconnect <?= e($a['label']) ?>? The stored password is deleted; imported mail stays.">
                      <?= csrf_field() ?>
                      <button class="btn btn--sm btn--danger" type="submit"><?= icon('trash') ?> Disconnect<span class="visually-hidden"> <?= e($a['label']) ?></span></button>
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

  <section class="panel span-5" aria-labelledby="imap-title">
    <div class="panel-title"><h2 id="imap-title">Connect with IMAP</h2></div>
    <?php if (!$imapReady): ?>
      <div class="flash flash--info" style="margin-bottom: var(--s-4)">
        <?= icon('info') ?>
        <p>PHP's <code>imap</code> extension isn't installed, so syncing is off. Enable <code>extension=imap</code> in <code>php.ini</code>, or use Import.</p>
      </div>
    <?php endif; ?>
    <p class="muted">Gmail needs an <strong>app password</strong> (requires 2-Step Verification), not your account password.</p>
    <form class="form" method="post" action="<?= e(url('connect', ['action' => 'imap'])) ?>" novalidate autocomplete="off">
      <?= csrf_field() ?>
      <div class="field">
        <label for="label">Name for this mailbox</label>
        <input class="input" id="label" name="label" required maxlength="80" placeholder="School Gmail" value="<?= e(old('label')) ?>"<?= invalid('label') ?>>
        <?= field_error('label') ?>
      </div>
      <div class="field-row">
        <div class="field">
          <label for="host">Server</label>
          <input class="input" id="host" name="host" required maxlength="190" value="<?= e(old('host', 'imap.gmail.com')) ?>"<?= invalid('host') ?>>
          <?= field_error('host') ?>
        </div>
        <div class="field" style="max-width: 7rem">
          <label for="port">Port</label>
          <input class="input" id="port" name="port" type="number" min="1" max="65535" required value="<?= e(old('port', '993')) ?>"<?= invalid('port') ?>>
          <?= field_error('port') ?>
        </div>
      </div>
      <div class="field">
        <label for="username">Email address</label>
        <input class="input" id="username" name="username" type="email" required maxlength="190" value="<?= e(old('username')) ?>"<?= invalid('username') ?>>
        <?= field_error('username') ?>
      </div>
      <div class="field">
        <label for="app_password">App password</label>
        <input class="input" id="app_password" name="app_password" type="password" required maxlength="200" autocomplete="new-password" aria-describedby="app-pw-hint"<?= invalid('app_password') ?>>
        <p class="hint" id="app-pw-hint">Stored encrypted.</p>
        <?= field_error('app_password') ?>
      </div>
      <button class="btn btn--primary" type="submit"><?= icon('plug') ?> Connect</button>
    </form>
  </section>
</div>
