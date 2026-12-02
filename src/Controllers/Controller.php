<?php

declare(strict_types=1);

namespace Siftly\Controllers;

use Siftly\Core\Auth;
use Siftly\Core\HttpException;
use Siftly\Core\View;
use Siftly\Repositories\AuditRepository;
use Siftly\Repositories\MonsterRepository;
use Siftly\Repositories\ShopRepository;
use Siftly\Services\DemoMode;
use Siftly\Services\StatsService;
use Siftly\Services\XpService;

/**
 * Base controller: rendering with the shared layout data (points, level, monster mood
 * and weather for the top bar and ambient sand), plus small helpers every page uses.
 *
 * Each subclass lists its actions in ACTIONS as 'method' => 'GET' | 'POST' | 'ANY'.
 */
abstract class Controller
{
    public const ACTIONS = [];

    protected function userId(): int
    {
        return Auth::id();
    }

    protected function render(string $view, array $data = [], string $layout = 'app'): void
    {
        if (Auth::check() && $layout === 'app') {
            $this->shareLayoutData();
        }
        View::share('me', Auth::user());
        View::share('currentPage', is_string($_GET['page'] ?? null) ? $_GET['page'] : 'dashboard');
        View::render($view, $data, $layout);
    }

    /** Show the same form again with the user's input and the error messages. */
    protected function renderWithErrors(string $view, array $data, array $errors): void
    {
        form_state($_POST, $errors);
        http_response_code(422);
        $this->render($view, $data);
    }

    /** Data the layout shows on every signed-in page. */
    private function shareLayoutData(): void
    {
        $userId = $this->userId();
        $xp = (new XpService())->summary($userId);
        $stats = new StatsService();
        $today = $stats->today($userId);
        $health = DemoMode::apply($stats->health($userId, $today, $xp['today']));
        $monster = (new MonsterRepository())->forUser($userId);

        View::share('xp', $xp);
        View::share('today', $today);
        View::share('health', $health);
        View::share('demo', DemoMode::enabled() ? DemoMode::overrides() : null);
        View::share('monster', $monster + [
            'form' => $xp['form'],
            'level' => $xp['level'],
            'mood' => $health['mood'],
            'mood_line' => StatsService::moodLine($health, $monster['name'], $today['unread']),
            'gear' => (new ShopRepository())->equipped($userId),
        ]);
    }

    /**
     * Load a record that must belong to the current user. If the id exists but belongs to
     * someone else, that's a 403 (and it's logged); if it doesn't exist at all, a 404.
     */
    protected function owned(?array $record, ?int $ownerId, string $what): array
    {
        if ($record !== null) {
            return $record;
        }
        if ($ownerId !== null && $ownerId !== $this->userId()) {
            (new AuditRepository())->log($this->userId(), 'access.denied', "Tried to open $what #" . input_id() . ' owned by another user.');
            throw HttpException::forbidden();
        }
        throw HttpException::notFound($what);
    }

    /**
     * What the front end needs after a points-earning action: the new totals for the counters,
     * and the monster's fresh mood and the weather, which depend on the inbox after the change.
     */
    protected function rewardPayload(array $result): array
    {
        $userId = $this->userId();
        $s = $result['summary'];
        $stats = new StatsService();
        $today = $stats->today($userId);
        $health = DemoMode::apply($stats->health($userId, $today, $s['today']));
        $name = (new MonsterRepository())->forUser($userId)['name'];
        return [
            'points' => $result['points'],
            'bonus' => $result['bonus'],
            'level' => $s['level'],
            'progress' => $s['progress'],
            'spendable' => $s['spendable'],
            'form' => $s['form'],
            'leveled_up' => $result['leveled_up'],
            'form_changed' => $result['form_changed'],
            'achievements' => $result['achievements'],
            'mood' => $health['mood'],
            'mood_line' => StatsService::moodLine($health, $name, $today['unread']),
            'storm' => $health['storm'],
            'unread' => $today['unread'],
        ];
    }

    /** " Streak bonus +14." when the day's bonus was just paid, otherwise nothing. */
    protected function bonusNote(array $result): string
    {
        return $result['bonus'] > 0 ? " Streak bonus +{$result['bonus']}." : '';
    }

    /** After a POST, send the browser back to a safe page on this site. */
    protected function back(string $fallback): never
    {
        redirect(safe_return(input('return'), $fallback));
    }

    /** Reply to fetch() calls with JSON and to plain form posts with a redirect + message. */
    protected function respond(array $json, string $flashType, string $message, string $fallback): never
    {
        if (wants_json()) {
            json_response(['ok' => true, 'message' => $message] + $json);
        }
        flash($flashType, $message);
        $this->back($fallback);
    }
}
