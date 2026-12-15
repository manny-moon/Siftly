<?php

declare(strict_types=1);

namespace Siftly\Controllers;

use Siftly\Core\HttpException;
use Siftly\Core\Validator;
use Siftly\Repositories\AuditRepository;
use Siftly\Services\DemoMode;
use Siftly\Services\SampleData;
use Siftly\Services\XpService;

/**
 * The Demo panel's forms. Each one changes only the signed-in user's own data, is a POST with
 * a CSRF token like every other form, and goes back to the page it was sent from.
 * Returns 404 when 'demo_tools' is off in config.
 */
final class DemoController extends Controller
{
    public const ACTIONS = ['level' => 'POST', 'mood' => 'POST', 'seed' => 'POST'];
    public const MAX_LEVEL = 30;

    public function __construct()
    {
        if (!DemoMode::enabled()) {
            throw new HttpException(404, 'Page not found');
        }
    }

    /** Set the monster's level and how far into it, by writing one adjustment to the points ledger. */
    public function level(): void
    {
        $v = new Validator($_POST);
        $v->required('level', 'Level')->integer('level', 'Level', 1, self::MAX_LEVEL)
          ->required('into', 'Points into the level')->integer('into', 'Points into the level', 0, XpService::XP_PER_LEVEL - 1);
        if ($v->fails()) {
            flash('error', implode(' ', $v->errors()));
            $this->back(url('dashboard'));
        }
        $level = (int) $v->value('level');
        $into = (int) $v->value('into');
        $result = (new XpService())->adjustTo($this->userId(), ($level - 1) * XpService::XP_PER_LEVEL + $into);
        (new AuditRepository())->log($this->userId(), 'demo.level', "Set level $level, $into points in");

        $badges = $result['achievements'] ? ' Badge unlocked: ' . implode(', ', $result['achievements']) . '.' : '';
        flash('success', "Level $level, $into points in." . ($result['form_changed'] ? ' New form.' : '') . $badges);
        $this->back(url('dashboard'));
    }

    /** Pin the monster's mood and the sandstorm, or put them back on Automatic. */
    public function mood(): void
    {
        $v = new Validator($_POST);
        $v->required('mood', 'Mood')->in('mood', DemoMode::MOODS, 'mood')
          ->required('weather', 'Weather')->in('weather', array_keys(DemoMode::WEATHER), 'weather');
        if ($v->fails()) {
            flash('error', implode(' ', $v->errors()));
            $this->back(url('dashboard'));
        }
        DemoMode::set($v->value('mood'), $v->value('weather'));
        flash('success', 'Mood and weather updated.');
        $this->back(url('dashboard'));
    }

    /** Fill this account with sample categories, rules and mail (safe to click twice). */
    public function seed(): void
    {
        $r = (new SampleData())->load($this->userId());
        (new AuditRepository())->log($this->userId(), 'demo.seed', "Loaded sample data: {$r['emails']} emails");
        flash('success', $r['emails'] === 0
            ? 'Sample data was already loaded.'
            : 'Loaded ' . plural($r['emails'], 'email') . ', ' . plural($r['categories'], 'category', 'categories') . ' and ' . plural($r['rules'], 'rule')
                . ($r['deals'] ? ', including ' . plural($r['deals'], 'deal') : '') . '.');
        $this->back(url('inbox'));
    }
}
