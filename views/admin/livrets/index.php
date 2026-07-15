<?php
/** @var array<int, array<string, mixed>> $livrets */
?>
<section class="mx-auto max-w-5xl">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-bold text-navy"><?= e(__('admin.livrets.title')) ?></h1>
        <a href="<?= e(url('/admin/livrets/create')) ?>"
           class="inline-flex items-center gap-1.5 rounded-lg bg-navy px-3 py-2 text-sm font-semibold text-white transition hover:bg-navy/90">
            <i class="bi bi-journal-plus" aria-hidden="true"></i>
            <?= e(__('admin.livrets.create_title')) ?>
        </a>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3"><?= e(__('admin.livrets.apprentice')) ?></th>
                    <th class="px-4 py-3"><?= e(__('admin.livrets.promotion')) ?></th>
                    <th class="px-4 py-3"><?= e(__('admin.livrets.tutor')) ?></th>
                    <th class="px-4 py-3"><?= e(__('admin.livrets.trainer')) ?></th>
                    <th class="px-4 py-3"><?= e(__('admin.users.status')) ?></th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($livrets as $l): ?>
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-700"><?= e($l['apprentice_name']) ?></td>
                        <td class="px-4 py-3 text-slate-500"><?= e($l['promotion_label']) ?></td>
                        <td class="px-4 py-3 text-slate-500"><?= e($l['tutor_name']) ?></td>
                        <td class="px-4 py-3 text-slate-500"><?= e($l['trainer_name']) ?></td>
                        <td class="px-4 py-3"><?= partial('partials/status-badge', ['status' => $l['status']]) ?></td>
                        <td class="px-4 py-3 text-right">
                            <a href="<?= e(url('/admin/livrets/' . $l['id'])) ?>" class="text-icf-accent hover:underline">
                                <?= e(__('admin.livrets.view')) ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($livrets)): ?>
                    <tr><td colspan="6" class="px-4 py-6 text-center text-slate-400"><?= e(__('admin.livrets.none')) ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
