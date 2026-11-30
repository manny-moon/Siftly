<?php

declare(strict_types=1);

namespace Siftly\Controllers;

use Siftly\Core\Auth;
use Siftly\Repositories\DealRepository;
use Siftly\Repositories\ReminderRepository;
use Siftly\Services\StatsService;

/**
 * Dashboard: today's summary, the week in bars, the streak, recommendations,
 * reminders that are due, and deals about to expire.
 */
final class DashboardController extends Controller
{
    public const ACTIONS = ['index' => 'GET'];

    public function index(): void
    {
        $userId = $this->userId();
        $stats = new StatsService();
        $today = $stats->today($userId);

        $this->render('dashboard/index', [
            'title' => 'Dashboard',
            'firstName' => explode(' ', Auth::user()['name'])[0],
            'week' => $stats->week($userId),
            'topSenders' => $stats->topSenders($userId),
            'recommendations' => $stats->recommendations($userId, $today),
            'dueReminders' => (new ReminderRepository())->due($userId),
            'endingDeals' => (new DealRepository())->expiringSoon($userId, 72, 4),
        ]);
    }
}
