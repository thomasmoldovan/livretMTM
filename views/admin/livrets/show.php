<?php
/** @var array<string, mixed> $livret */
$statuses = ['draft', 'in_progress', 'completed', 'archived'];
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
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400"><?= e(__('admin.livrets.apprentice')) ?></dt>
                <dd class="mt-1 text-sm font-medium text-slate-700"><?= e(trim($livret['apprentice_first'] . ' ' . $livret['apprentice_last'])) ?></dd>
                <dd class="text-xs text-slate-500"><?= e($livret['apprentice_email']) ?></dd>
            </div>
            <div class="rounded-lg bg-slate-50 p-3">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400"><?= e(__('admin.livrets.tutor')) ?></dt>
                <dd class="mt-1 text-sm font-medium text-slate-700"><?= e(trim($livret['tutor_first'] . ' ' . $livret['tutor_last'])) ?></dd>
                <dd class="text-xs text-slate-500"><?= e($livret['tutor_email']) ?></dd>
            </div>
            <div class="rounded-lg bg-slate-50 p-3">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400"><?= e(__('admin.livrets.trainer')) ?></dt>
                <dd class="mt-1 text-sm font-medium text-slate-700"><?= e(trim($livret['trainer_first'] . ' ' . $livret['trainer_last'])) ?></dd>
                <dd class="text-xs text-slate-500"><?= e($livret['trainer_email']) ?></dd>
            </div>
            <div class="rounded-lg bg-slate-50 p-3">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400"><?= e(__('admin.livrets.company_name')) ?></dt>
                <dd class="mt-1 text-sm font-medium text-slate-700"><?= e($livret['company_name'] ?? '—') ?></dd>
            </div>
            <div class="rounded-lg bg-slate-50 p-3">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400"><?= e(__('admin.livrets.contract_type')) ?></dt>
                <dd class="mt-1 text-sm font-medium text-slate-700"><?= e($livret['contract_type'] ?? '—') ?></dd>
            </div>
            <div class="rounded-lg bg-slate-50 p-3">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400"><?= e(__('admin.livrets.created_at')) ?></dt>
                <dd class="mt-1 text-sm font-medium text-slate-700"><?= e($livret['created_at']) ?></dd>
            </div>
        </div>

        <div class="border-t border-slate-100 p-6">
            <h2 class="mb-3 text-sm font-semibold text-slate-700"><?= e(__('admin.livrets.change_status')) ?></h2>
            <form method="post" action="<?= e(url('/admin/livrets/' . $livret['id'] . '/status')) ?>" class="flex flex-wrap items-center gap-3">
                <?= csrf_field() ?>
                <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-icf-accent focus:outline-none focus:ring-1 focus:ring-icf-accent">
                    <?php foreach ($statuses as $s): ?>
                        <option value="<?= e($s) ?>" <?= $livret['status'] === $s ? 'selected' : '' ?>><?= e(__('admin.livrets.status_' . $s)) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit"
                        class="rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition hover:bg-navy/90 focus:outline-none focus:ring-2 focus:ring-icf-accent focus:ring-offset-2">
                    <?= e(__('admin.livrets.submit_status')) ?>
                </button>
            </form>
        </div>
    </div>

    <div class="mt-4 flex flex-wrap items-center gap-4">
        <a href="<?= e(url('/admin/livrets')) ?>" class="text-sm text-slate-500 hover:underline">&larr; <?= e(__('admin.livrets.back_to_list')) ?></a>
        <a href="<?= e(url('/livrets/' . $livret['id'])) ?>" class="text-sm text-icf-accent hover:underline"><?= e(__('livret.view_sections')) ?></a>
    </div>
</section>
