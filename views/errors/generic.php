<?php
/**
 * Branded error page (404 / 403 / 419 / 500).
 *
 * @var int    $status
 * @var string $title
 * @var string $message
 */
?>
<section class="mx-auto max-w-xl py-16 text-center">
    <p class="text-6xl font-bold tracking-tight text-navy"><?= e($status) ?></p>
    <h1 class="mt-4 text-2xl font-semibold text-slate-800"><?= e($title) ?></h1>
    <p class="mt-2 text-slate-500"><?= e($message) ?></p>
    <a href="<?= e(url('/')) ?>"
       class="mt-8 inline-flex items-center rounded-lg bg-navy px-4 py-2 text-sm font-medium text-white transition hover:bg-navy/90">
        <?= e(__('errors.back_home')) ?>
    </a>
</section>
