<?php

/**
 * Front controller. Every page is index.php?page=<name>&action=<name>.
 * No mod_rewrite needed, so the app runs from any folder, e.g. http://localhost/siftly/.
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

use Siftly\Controllers;
use Siftly\Core\Router;

// page => [controller class, who may open it: guest | auth | admin]
$router = new Router([
    'login'     => [Controllers\AuthController::class, 'guest'],
    'register'  => [Controllers\RegisterController::class, 'guest'],
    'logout'    => [Controllers\LogoutController::class, 'any'],
    'dashboard' => [Controllers\DashboardController::class, 'auth'],
    'inbox'     => [Controllers\InboxController::class, 'auth'],
    'import'    => [Controllers\ImportController::class, 'auth'],
    'categories' => [Controllers\CategoryController::class, 'auth'],
    'rules'     => [Controllers\RuleController::class, 'auth'],
    'deals'     => [Controllers\DealController::class, 'auth'],
    'reminders' => [Controllers\ReminderController::class, 'auth'],
    'monster'   => [Controllers\MonsterController::class, 'auth'],
    'connect'   => [Controllers\ConnectController::class, 'auth'],
    'demo'      => [Controllers\DemoController::class, 'auth'],
    'admin'     => [Controllers\AdminController::class, 'admin'],
]);

// Routing reads the query string only, so a posted form field can't change the route.
$page = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'dashboard';
$action = is_string($_GET['action'] ?? null) ? $_GET['action'] : 'index';

$router->dispatch($page, $action);
