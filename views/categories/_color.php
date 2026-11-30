<?php
/** Colour picker as radio buttons. @var string $selected */
use Siftly\Repositories\CategoryRepository;
?>
<fieldset class="field">
  <legend>Colour</legend>
  <div class="chips">
    <?php foreach (CategoryRepository::COLORS as $color): ?>
      <label class="chip">
        <input type="radio" name="color" value="<?= e($color) ?>"<?= $selected === $color ? ' checked' : '' ?>>
        <span><span class="swatch-dot swatch-<?= e($color) ?>" style="background: var(--swatch)"></span> <?= e(ucfirst($color)) ?></span>
      </label>
    <?php endforeach; ?>
  </div>
  <?= field_error('color') ?>
</fieldset>
