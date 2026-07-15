<?php
/**
 * S0 — identity / cover. Read-only recap (Phase 4): all fields already exist
 * on livrets/users and are set by Administration at creation via
 * /admin/livrets. Admin can change them from there.
 *
 * @var array<string, mixed> $livret
 */
?>
<div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    <div class="grid grid-cols-1 gap-4 p-6 sm:grid-cols-2">
        <div class="rounded-lg bg-slate-50 p-3">
            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400"><?= e(__('admin.livrets.apprentice')) ?></dt>
            <dd class="mt-1 text-sm font-medium text-slate-700"><?= e(trim($livret['apprentice_first'] . ' ' . $livret['apprentice_last'])) ?></dd>
        </div>
        <div class="rounded-lg bg-slate-50 p-3">
            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400"><?= e(__('admin.livrets.company_name')) ?></dt>
            <dd class="mt-1 text-sm font-medium text-slate-700"><?= e($livret['company_name'] ?? __('livret.not_filled')) ?></dd>
        </div>
        <div class="rounded-lg bg-slate-50 p-3">
            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400"><?= e(__('admin.livrets.tutor')) ?></dt>
            <dd class="mt-1 text-sm font-medium text-slate-700"><?= e(trim($livret['tutor_first'] . ' ' . $livret['tutor_last'])) ?></dd>
        </div>
        <div class="rounded-lg bg-slate-50 p-3">
            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400"><?= e(__('admin.livrets.contract_type')) ?></dt>
            <dd class="mt-1 text-sm font-medium text-slate-700"><?= e($livret['contract_type'] ?? __('livret.not_filled')) ?></dd>
        </div>
    </div>

    <?php if (user_has_role('admin')): ?>
        <div class="border-t border-slate-100 px-6 py-4">
            <a href="<?= e(url('/admin/livrets/' . $livret['id'])) ?>" class="text-sm text-icf-accent hover:underline">
                <?= e(__('admin.livrets.title')) ?> &rarr;
            </a>
        </div>
    <?php endif; ?>
</div>
