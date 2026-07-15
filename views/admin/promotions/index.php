<?php
/** @var array<int, array<string, mixed>> $promotions */
?>
<section class="mx-auto max-w-4xl">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-bold text-navy"><?= e(__('admin.promotions.title')) ?></h1>
        <a href="<?= e(url('/admin/promotions/create')) ?>"
           class="inline-flex items-center gap-1.5 rounded-lg bg-navy px-3 py-2 text-sm font-semibold text-white transition hover:bg-navy/90">
            <i class="bi bi-plus-circle" aria-hidden="true"></i>
            <?= e(__('admin.promotions.create_title')) ?>
        </a>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3"><?= e(__('admin.promotions.label')) ?></th>
                    <th class="px-4 py-3"><?= e(__('admin.promotions.year')) ?></th>
                    <th class="px-4 py-3"><?= e(__('admin.promotions.dates')) ?></th>
                    <th class="px-4 py-3"><?= e(__('admin.users.status')) ?></th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($promotions as $p): ?>
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-700"><?= e($p['label']) ?></td>
                        <td class="px-4 py-3 text-slate-500"><?= e($p['year']) ?></td>
                        <td class="px-4 py-3 text-slate-500"><?= e($p['start_date'] ?? '—') ?> → <?= e($p['end_date'] ?? '—') ?></td>
                        <td class="px-4 py-3">
                            <?php if ($p['status'] === 'active'): ?>
                                <span class="inline-flex items-center gap-1 text-emerald-700"><i class="bi bi-check-circle-fill"></i> <?= e(__('admin.promotions.active')) ?></span>
                            <?php else: ?>
                                <span class="inline-flex items-center gap-1 text-slate-400"><i class="bi bi-archive"></i> <?= e(__('admin.promotions.archived')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="<?= e(url('/admin/promotions/' . $p['id'] . '/edit')) ?>"
                               class="text-icf-accent hover:underline"><?= e(__('admin.users.edit')) ?></a>
                            <form method="post" action="<?= e(url('/admin/promotions/' . $p['id'] . '/status')) ?>" class="ml-3 inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="text-slate-400 hover:text-slate-600">
                                    <?= $p['status'] === 'active' ? e(__('admin.promotions.archive')) : e(__('admin.promotions.reactivate')) ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($promotions)): ?>
                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-400"><?= e(__('admin.promotions.none')) ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
