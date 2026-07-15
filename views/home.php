<?php
/**
 * Phase 0 skeleton landing page — a live status board proving the stack is wired
 * end-to-end. Replaced by the real dashboard/login flow in later phases.
 *
 * @var string $appName
 * @var string $appEnv
 * @var string $phpVersion
 * @var bool   $dbConnected
 */

$checks = [
    [__('status.php'),      $phpVersion,                                   true],
    [__('status.autoload'), __('status.autoload_ok'),                      true],
    [__('status.session'),  __('status.session_ok'),                       session_status() === PHP_SESSION_ACTIVE],
    [__('status.csrf'),     __('status.csrf_ok'),                          csrf_token() !== ''],
    [__('status.db'),       $dbConnected ? __('status.db_ok') : __('status.db_fail'), $dbConnected],
];
?>

<section class="mx-auto max-w-3xl">

    <div class="flex items-center gap-3">
        <span class="inline-flex items-center rounded-full bg-icf-pale px-3 py-1 text-xs font-semibold uppercase tracking-wide text-navy">
            Phase 0 — Socle technique
        </span>
        <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600 ring-1 ring-slate-200">
            <?= e(__('status.env')) ?> : <?= e($appEnv) ?>
        </span>
    </div>

    <h1 class="mt-5 text-3xl font-bold tracking-tight text-navy">
        <?= e(__('home.heading')) ?>
    </h1>
    <p class="mt-2 text-slate-600">
        <?= e(__('home.subheading')) ?>
    </p>

    <div class="mt-8 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-slate-50/80 px-5 py-3">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">
                <?= e(__('home.checks')) ?>
            </h2>
        </div>
        <ul class="divide-y divide-slate-100">
            <?php foreach ($checks as [$label, $value, $ok]): ?>
                <li class="flex items-center justify-between px-5 py-3">
                    <span class="text-sm font-medium text-slate-700"><?= e($label) ?></span>
                    <span class="flex items-center gap-2">
                        <span class="text-sm text-slate-500"><?= e($value) ?></span>
                        <span class="grid h-5 w-5 place-items-center rounded-full <?= $ok ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' ?>">
                            <?php if ($ok): ?>
                                <svg viewBox="0 0 20 20" fill="currentColor" class="h-3.5 w-3.5"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-7.5 7.5a1 1 0 0 1-1.4 0l-3.5-3.5a1 1 0 1 1 1.4-1.4l2.8 2.8 6.8-6.8a1 1 0 0 1 1.4 0z" clip-rule="evenodd"/></svg>
                            <?php else: ?>
                                <svg viewBox="0 0 20 20" fill="currentColor" class="h-3.5 w-3.5"><path fill-rule="evenodd" d="M10 8.6 6.4 5 5 6.4 8.6 10 5 13.6 6.4 15 10 11.4 13.6 15 15 13.6 11.4 10 15 6.4 13.6 5 10 8.6z" clip-rule="evenodd"/></svg>
                            <?php endif; ?>
                        </span>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="mt-6 rounded-xl border border-icf-accent/20 bg-icf-accent/5 p-5">
        <p class="text-xs font-semibold uppercase tracking-wide text-icf-accent">
            <?= e(__('home.next_label')) ?>
        </p>
        <p class="mt-1 text-sm text-slate-700">
            <?= e(__('home.next_body')) ?>
        </p>
    </div>

</section>
