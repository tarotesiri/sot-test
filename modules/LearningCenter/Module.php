<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : Module.php
 * Description  : Registers LearningCenter module routes into the application
 * ====================================================================
 */

declare(strict_types=1);

namespace Modules\LearningCenter;

use App\Core\App;
use App\Core\ModuleInterface;

final class Module implements ModuleInterface
{
    public function register(App $app): void
    {
        $routes = require __DIR__ . '/routes.php';
        if (is_callable($routes)) {
            $routes($app->router);
        }
    }
}