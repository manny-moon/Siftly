<?php
/**
 * The Demo panel in the top bar: a <details> dropdown, so it opens without JavaScript.
 * Every form posts to DemoController and comes back to this page.
 *
 * @var array $demo  DemoMode::overrides()
 * @var array $xp    summary from XpService
 */
use Siftly\Controllers\DemoController;
use Siftly\Services\XpService;

$here = $_SERVER['REQUEST_URI'] ?? '';
$moods = ['auto' => 'Automatic', 'calm' => 'Calm', 'thrilled' => 'Thrilled', 'worried' => 'Worried'];
$weather = ['auto' => 'Automatic', 'clear' => 'Clear', 'breezy' => 'Breezy', 'storm' => 'Sandstorm'];
?>
<details class="demo-menu" data-demo-menu>
  <summary class="btn btn--ghost btn--sm">Demo</summary>
  <div class="demo-panel">
    <form method="post" action="<?= e(url('demo', ['action' => 'seed'])) ?>" class="demo-panel__group">
      <?= csrf_field() ?>
      <h2>Sample data</h2>
      <p class="demo-panel__hint">Adds categories, rules and about 24 fictional emails to this account.</p>
      <button class="btn" type="submit">Load sample data</button>
    </form>

    <form method="post" action="<?= e(url('demo', ['action' => 'level'])) ?>" class="demo-panel__group">
      <?= csrf_field() ?>
      <input type="hidden" name="return" value="<?= e($here) ?>">
      <h2>Level</h2>
      <div class="demo-panel__row">
        <div class="field">
          <label for="demo-level">Level</label>
          <input class="input" id="demo-level" name="level" type="number" min="1" max="<?= e(DemoController::MAX_LEVEL) ?>" required value="<?= e($xp['level']) ?>">
        </div>
        <div class="field">
          <label for="demo-into">Points</label>
          <input class="input" id="demo-into" name="into" type="number" min="0" max="<?= e(XpService::XP_PER_LEVEL - 1) ?>" required value="<?= e($xp['into_level']) ?>">
        </div>
        <button class="btn btn--primary" type="submit">Set</button>
      </div>
    </form>

    <form method="post" action="<?= e(url('demo', ['action' => 'mood'])) ?>" class="demo-panel__group">
      <?= csrf_field() ?>
      <input type="hidden" name="return" value="<?= e($here) ?>">
      <h2>Mood and weather</h2>
      <div class="demo-panel__row">
        <div class="field">
          <label for="demo-mood">Mood</label>
          <select class="select" id="demo-mood" name="mood">
            <?php foreach ($moods as $value => $label): ?>
              <option value="<?= e($value) ?>"<?= $demo['mood'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="demo-weather">Weather</label>
          <select class="select" id="demo-weather" name="weather">
            <?php foreach ($weather as $value => $label): ?>
              <option value="<?= e($value) ?>"<?= $demo['weather'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button class="btn" type="submit">Apply</button>
      </div>
    </form>

    <div class="demo-panel__group demo-panel__play" data-demo-play-group>
      <h2>Animations</h2>
      <div class="btn-row">
        <button class="btn btn--sm" type="button" data-demo-play="levelup">Level up</button>
        <button class="btn btn--sm" type="button" data-demo-play="sneeze">Sneeze</button>
        <button class="btn btn--sm" type="button" data-demo-play="burst">Sand burst</button>
      </div>
    </div>
  </div>
</details>
