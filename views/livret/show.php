<?php
/**
 * Livret overview + section navigation (read-only for now — section content
 * arrives in Phase 4). Reachable by the linked apprentice/tutor/trainer and
 * by admin (Authorizer::canView).
 *
 * @var array<string, mixed> $livret
 * @var array<int, string> $sections
 */
?>
<section class="mx-auto max-w-3xl">
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 p-6">
            <div>
                <h1 class="text-xl font-bold text-navy"><?= e(trim($livret['apprentice_first'] . ' ' . $livret['apprentice_last'])) ?></h1>
                <p class="mt-1 text-sm text-slate-500"><?= e($livret['promotion_label']) ?></p>
            </div>
            <?= partial('partials/status-badge', ['status' => $livret['status']]) ?>
        </div>

        <div class="grid grid-cols-1 gap-4 p-6 sm:grid-cols-3">
            <div class="rounded-lg bg-slate-50 p-3">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400"><?= e(__('admin.livrets.tutor')) ?></dt>
                <dd class="mt-1 text-sm font-medium text-slate-700"><?= e(trim($livret['tutor_first'] . ' ' . $livret['tutor_last'])) ?></dd>
            </div>
            <div class="rounded-lg bg-slate-50 p-3">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400"><?= e(__('admin.livrets.trainer')) ?></dt>
                <dd class="mt-1 text-sm font-medium text-slate-700"><?= e(trim($livret['trainer_first'] . ' ' . $livret['trainer_last'])) ?></dd>
            </div>
            <div class="rounded-lg bg-slate-50 p-3">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400"><?= e(__('admin.livrets.company_name')) ?></dt>
                <dd class="mt-1 text-sm font-medium text-slate-700"><?= e($livret['company_name'] ?? '—') ?></dd>
            </div>
        </div>
    </div>

    <h2 class="mb-3 mt-6 text-sm font-semibold text-slate-700"><?= e(__('livret.sections_title')) ?></h2>
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <?php foreach ($sections as $key): ?>
            <a href="<?= e(url('/livrets/' . $livret['id'] . '/' . $key)) ?>"
               class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-icf-accent hover:shadow">
                <div>
                    <p class="text-sm font-medium text-slate-700"><?= e(__('sections.' . $key . '.title')) ?></p>
                    <p class="mt-0.5 text-xs text-slate-400"><?= e(__('livret.author')) ?> — <?= e(__('sections.' . $key . '.author')) ?></p>
                </div>
                <i class="bi bi-chevron-right text-slate-300" aria-hidden="true"></i>
            </a>
        <?php endforeach; ?>
    </div>

    <a href="<?= e(url('/dashboard')) ?>" class="mt-6 inline-block text-sm text-slate-500 hover:underline">&larr; <?= e(__('livret.back_to_dashboard')) ?></a>
</section>
