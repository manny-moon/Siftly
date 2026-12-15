<?php

declare(strict_types=1);

namespace Siftly\Controllers;

use Siftly\Repositories\DealRepository;
use Siftly\Repositories\ReminderRepository;
use Siftly\Services\StatsService;

// today's numbers, the week chart, streak, suggestions, what's due and deals ending soon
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
            'week' => $stats->week($userId),
            'topSenders' => $stats->topSenders($userId),
            'recommendations' => $stats->recommendations($userId, $today),
            'dueReminders' => (new ReminderRepository())->due($userId),
            'endingDeals' => (new DealRepository())->expiringSoon($userId, 72, 4),
        ]);
    }
}
