<?php

/**
 * Front controller — the single entry point for every web request.
 * Apache rewrites all non-file requests here (see public/.htaccess).
 */

declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

App\Core\App::run();
