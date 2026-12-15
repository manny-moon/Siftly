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

// base controller: renders with the stuff every signed-in page needs (points, level, the
// monster's mood, the weather) plus a few small helpers.
// subclasses list their actions in ACTIONS as 'method' => 'GET' | 'POST' | 'ANY'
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

    // show the same form again with what they typed and the errors
    protected function renderWithErrors(string $view, array $data, array $errors): void
    {
        form_state($_POST, $errors);
        http_response_code(422);
        $this->render($view, $data);
    }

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

    // load a record that has to belong to the current user. someone else's id is a 403 (and gets
    // logged), an id that doesn't exist is a 404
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

    // what the page needs after earning points: new totals for the counters, plus the monster's
    // mood and the weather, since both depend on the inbox after the change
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

    // " Streak bonus +14." when today's bonus just got paid, otherwise nothing
    protected function bonusNote(array $result): string
    {
        return $result['bonus'] > 0 ? " Streak bonus +{$result['bonus']}." : '';
    }

    protected function back(string $fallback): never
    {
        redirect(safe_return(input('return'), $fallback));
    }

    // fetch() calls get json, plain form posts get a redirect and a flash message
    protected function respond(array $json, string $flashType, string $message, string $fallback): never
    {
        if (wants_json()) {
            json_response(['ok' => true, 'message' => $message] + $json);
        }
        flash($flashType, $message);
        $this->back($fallback);
    }
}
