<?php
/**
 * One email. The body is printed as escaped plain text inside a pre-wrapped block:
 * Siftly never renders email HTML, so no remote images, scripts or tracking pixels.
 *
 * @var array $email, $categories
 * @var array|null $deal, $reminder
 */
$id = (int) $email['id'];
$archived = (int) $email['is_archived'] === 1;
$m = $email; // for the shared tags partial
?>
<div class="page-head">
  <div>
    <a href="<?= e(url('inbox', $archived ? ['view' => 'archived'] : [])) ?>"><?= icon('arrow-left') ?> Back to <?= $archived ? 'archived' : 'inbox' ?></a>
  </div>
  <div class="page-head__actions">
    <?php if (!$archived): ?>
      <form method="post" action="<?= e(url('inbox', ['action' => 'archive', 'id' => $id])) ?>" class="inline" data-archive-form data-archive-single>
        <?= csrf_field() ?>
        <button class="btn btn--primary" type="submit"><?= icon('archive') ?> Archive (+5)</button>
      </form>
    <?php else: ?>
      <form method="post" action="<?= e(url('inbox', ['action' => 'unarchive', 'id' => $id])) ?>" class="inline">
        <?= csrf_field() ?>
        <input type="hidden" name="return" value="<?= e(url('inbox', ['action' => 'show', 'id' => $id])) ?>">
        <button class="btn" type="submit"><?= icon('undo') ?> Move back to inbox</button>
      </form>
    <?php endif; ?>
    <form method="post" action="<?= e(url('inbox', ['action' => 'read', 'id' => $id])) ?>" class="inline">
      <?= csrf_field() ?>
      <input type="hidden" name="return" value="<?= e(url('inbox')) ?>">
      <button class="btn" type="submit"><?= icon('mail') ?> Mark unread</button>
    </form>
    <a class="btn" href="<?= e(url('inbox', ['action' => 'edit', 'id' => $id])) ?>"><?= icon('edit') ?> Edit</a>
    <form method="post" action="<?= e(url('inbox', ['action' => 'delete', 'id' => $id])) ?>" class="inline" data-confirm="Delete this email for good? Archiving keeps it findable; deleting doesn't.">
      <?= csrf_field() ?>
      <button class="btn btn--danger" type="submit"><?= icon('trash') ?> Delete</button>
    </form>
  </div>
</div>

<div class="dash-grid">
  <article class="letter span-8" aria-labelledby="subject">
    <h1 id="subject" style="font-size: var(--step-3)"><?= e($email['subject']) ?></h1>
    <dl class="letter__meta">
      <dt>From</dt><dd><?= e($email['sender_name'] ? $email['sender_name'] . ' <' . $email['sender_email'] . '>' : $email['sender_email']) ?></dd>
      <dt>Received</dt><dd><time datetime="<?= e(date('c', strtotime($email['received_at']))) ?>"><?= e(date('D, M j Y, g:ia', strtotime($email['received_at']))) ?></time> (<?= e(time_ago($email['received_at'])) ?>)</dd>
      <dt>Mailbox</dt><dd><?= e($email['account_label'] ?? 'Added by hand') ?></dd>
    </dl>
    <?php require SIFTLY_ROOT . '/views/inbox/_tags.php'; ?>
    <div class="letter__body" style="margin-top: var(--s-4)"><?= e($email['body_text']) ?></div>
    <?php if ((int) $email['has_attachment'] === 1): ?>
      <p class="subtle" style="margin-top: var(--s-3)"><?= icon('clip') ?> This email had an attachment. Siftly keeps the text only; open the original to download it.</p>
    <?php endif; ?>
  </article>

  <aside class="letter__aside span-4">
    <section class="panel" aria-labelledby="deal-title">
      <div class="panel-title"><h2 id="deal-title">Deal</h2></div>
      <?php if ($deal): ?>
        <p><strong><?= e($deal['discount_label'] ?: $deal['title']) ?></strong><br>
          <span class="subtle"><?= $deal['expires_at'] ? 'Ends ' . e(time_until($deal['expires_at'])) : 'No end date found' ?></span></p>
        <?php if ($deal['promo_code']): ?>
          <button class="deal__code" type="button" data-copy="<?= e($deal['promo_code']) ?>" data-scramble><?= icon('copy') ?> <span data-code-text><?= e($deal['promo_code']) ?></span></button>
        <?php endif; ?>
        <p style="margin-top: var(--s-3)"><a href="<?= e(url('deals')) ?>">Manage on the Deals page</a></p>
      <?php else: ?>
        <p class="muted">No deal found in this one.</p>
        <form method="post" action="<?= e(url('inbox', ['action' => 'deal', 'id' => $id])) ?>">
          <?= csrf_field() ?>
          <button class="btn btn--sm" type="submit"><?= icon('search') ?> Look for a deal</button>
        </form>
      <?php endif; ?>
    </section>

    <section class="panel" aria-labelledby="snooze-title">
      <div class="panel-title"><h2 id="snooze-title">Snooze</h2></div>
      <?php if ($reminder): ?>
        <p class="muted">Comes back <?= e(strtotime($reminder['remind_at']) > time() ? time_until($reminder['remind_at']) : 'now (it is due)') ?>. Pick a new time to move it.</p>
      <?php else: ?>
        <p class="muted">Bury it in the sand and it hides until you need it.</p>
      <?php endif; ?>
      <form class="form" method="post" action="<?= e(url('inbox', ['action' => 'snooze', 'id' => $id])) ?>">
        <?= csrf_field() ?>
        <div class="field">
          <label for="until">Bring it back</label>
          <select class="select" id="until" name="until" data-snooze-select>
            <option value="later">In 3 hours</option>
            <option value="tomorrow" selected>Tomorrow, 9am</option>
            <option value="weekend">Saturday morning</option>
            <option value="nextweek">Next Monday</option>
            <option value="custom">Pick a date and time…</option>
          </select>
        </div>
        <div class="field">
          <label for="custom">Custom time</label>
          <input class="input" id="custom" name="custom" type="datetime-local" min="<?= e(date('Y-m-d\TH:i')) ?>">
          <p class="hint">Only used with "Pick a date and time".</p>
        </div>
        <div class="field">
          <label for="note">Note to future you (optional)</label>
          <input class="input" id="note" name="note" maxlength="190" placeholder="e.g. Reply before the demo">
        </div>
        <button class="btn" type="submit"><?= icon('clock') ?> Snooze</button>
      </form>
    </section>

    <?php if ((int) $email['is_newsletter'] === 1): ?>
      <section class="panel" aria-labelledby="unsub-title">
        <div class="panel-title"><h2 id="unsub-title">Newsletter</h2></div>
        <?php if ($email['unsubscribed_at']): ?>
          <p class="muted">You marked this sender as unsubscribed <?= e(time_ago($email['unsubscribed_at'])) ?>.</p>
        <?php else: ?>
          <p class="muted">Done with these? Mark it unsubscribed for 15 points, then use the sender's own unsubscribe link to make it stick.</p>
          <form method="post" action="<?= e(url('inbox', ['action' => 'unsubscribe', 'id' => $id])) ?>" data-xp-form>
            <?= csrf_field() ?>
            <button class="btn" type="submit"><?= icon('bell-off') ?> Unsubscribe (+15)</button>
          </form>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </aside>
</div>
