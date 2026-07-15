<?php
/**
 * Section wrapper: breadcrumb + title/author + locked-status banner, then the
 * per-key body partial (views/livret/sections/{key}.php). All variables the
 * controller passed through (ratings, catalogs, canEdit flags, ...) are
 * forwarded to the body partial as-is.
 *
 * @var array<string, mixed> $livret
 * @var string $key
 */
$isLocked = in_array($livret['status'], ['completed', 'archived'], true) && !user_has_role('admin');
?>
<section class="mx-auto max-w-5xl">
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-xs uppercase tracking-wide text-slate-400">
                <?= e(trim($livret['apprentice_first'] . ' ' . $livret['apprentice_last'])) ?>
            </p>
            <h1 class="mt-1 text-xl font-bold text-navy"><?= e(__('sections.' . $key . '.title')) ?></h1>
            <p class="mt-1 text-sm text-slate-500"><?= e(__('livret.author')) ?> — <?= e(__('sections.' . $key . '.author')) ?></p>
        </div>
        <?= partial('partials/status-badge', ['status' => $livret['status']]) ?>
    </div>

    <?php if ($isLocked): ?>
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            <?= e(__('livret.locked_status')) ?>
        </div>
    <?php endif; ?>

    <?= partial('livret/sections/' . $key, get_defined_vars()) ?>

    <a href="<?= e(url('/livrets/' . $livret['id'])) ?>" class="mt-6 inline-block text-sm text-slate-500 hover:underline">&larr; <?= e(__('livret.back_to_livret')) ?></a>
</section>
