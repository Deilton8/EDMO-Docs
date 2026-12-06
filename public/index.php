<?php

declare(strict_types=1);

/**
 * Front controller: todo o tráfego não-estático passa por aqui.
 */

require dirname(__DIR__) . '/app/bootstrap.php';

\App\Core\Application::create(APP_ROOT)->run();
