<?php

/**
 * Shared bootstrap for every entry point (web front controller + CLI scripts).
 *
 * Registers the Composer autoloader (which also pulls in Support/helpers.php)
 * and boots configuration from .env + config/config.php.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

App\Core\Config::boot(base_path());
