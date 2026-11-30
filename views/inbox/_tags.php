<?php
/** Small tags under an email: category, deal, newsletter, receipt, attachment, snoozed. @var array $m */
?>
<div class="mail__tags">
  <?php if (!empty($m['category_name'])): ?>
    <span class="tag tag--cat swatch-<?= e($m['category_color']) ?>"><?= e($m['category_name']) ?></span>
  <?php endif; ?>
  <?php if ((int) $m['is_deal'] === 1): ?><span class="tag tag--deal"><?= icon('tag') ?> Deal</span><?php endif; ?>
  <?php if ((int) $m['is_newsletter'] === 1): ?>
    <span class="tag"><?= icon('news') ?> <?= $m['unsubscribed_at'] ? 'Unsubscribed' : 'Newsletter' ?></span>
  <?php endif; ?>
  <?php if ((int) $m['is_receipt'] === 1): ?><span class="tag"><?= icon('receipt') ?> Receipt</span><?php endif; ?>
  <?php if ((int) $m['has_attachment'] === 1): ?><span class="tag"><?= icon('clip') ?> Attachment</span><?php endif; ?>
  <?php if (!empty($m['remind_at'])): ?>
    <span class="tag<?= strtotime($m['remind_at']) <= time() ? ' tag--warn' : '' ?>"><?= icon('clock') ?> <?= strtotime($m['remind_at']) <= time() ? 'Due' : 'Back ' . e(time_until($m['remind_at'])) ?></span>
  <?php endif; ?>
</div>
