<?php

/**
 * Renders one-shot flash messages set via Session::flash($type, $msg).
 * Recognised types: success, error, info.
 */

use App\Core\Session;

$styles = [
    'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
    'error'   => 'border-rose-200 bg-rose-50 text-rose-800',
    'info'    => 'border-sky-200 bg-sky-50 text-sky-800',
];

foreach ($styles as $type => $classes):
    if (!Session::hasFlash($type)) {
        continue;
    }
    ?>
    <div class="mb-4 rounded-lg border px-4 py-3 text-sm <?= $classes ?>">
        <?= e(Session::getFlash($type)) ?>
    </div>
    <?php
endforeach;
