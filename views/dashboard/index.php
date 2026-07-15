<?php
/**
 * Authenticated landing: per-role dashboard.
 *
 * @var array<string, mixed> $user
 * @var array<int, array<string, mixed>> $livrets
 * @var array{livrets: int, users: int, promotions: int}|null $stats
 */
?>
<section class="mx-auto max-w-3xl">
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 p-6">
            <div>
                <h1 class="text-2xl font-bold text-navy">
                    <?= e(__('dashboard.greeting', ['name' => $user['first_name']])) ?>
                </h1>
                <p class="mt-1 text-sm text-slate-500"><?= e($user['email']) ?></p>
            </div>
            <span class="rounded-full bg-icf-pale px-3 py-1 text-xs font-semibold uppercase tracking-wide text-navy">
                <?= e(__('roles.' . $user['role'])) ?>
            </span>
        </div>

        <div class="p-6">
            <p class="text-sm text-slate-600"><?= e(__('dashboard.placeholder')) ?></p>

            <dl class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-lg bg-slate-50 p-3">
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-400"><?= e(__('dashboard.role')) ?></dt>
                    <dd class="mt-1 text-sm font-medium text-slate-700"><?= e(__('roles.' . $user['role'])) ?></dd>
                </div>
                <div class="rounded-lg bg-slate-50 p-3">
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-400"><?= e(__('dashboard.account')) ?></dt>
                    <dd class="mt-1 truncate text-sm font-medium text-slate-700"><?= e($user['email']) ?></dd>
                </div>
                <div class="rounded-lg bg-slate-50 p-3">
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-400"><?= e(__('dashboard.last_login')) ?></dt>
                    <dd class="mt-1 text-sm font-medium text-slate-700"><?= e($user['last_login_at'] ?? __('dashboard.never')) ?></dd>
                </div>
            </dl>
        </div>
    </div>
</section>

<section class="mx-auto mt-6 max-w-5xl">
    <?php if ($user['role'] === 'admin'): ?>
        <h2 class="mb-3 text-sm font-semibold text-slate-700"><?= e(__('dashboard.admin_overview')) ?></h2>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400"><?= e(__('dashboard.stat_livrets')) ?></dt>
                <dd class="mt-1 text-2xl font-bold text-navy"><?= e((string) $stats['livrets']) ?></dd>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400"><?= e(__('dashboard.stat_users')) ?></dt>
                <dd class="mt-1 text-2xl font-bold text-navy"><?= e((string) $stats['users']) ?></dd>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-400"><?= e(__('dashboard.stat_promotions')) ?></dt>
                <dd class="mt-1 text-2xl font-bold text-navy"><?= e((string) $stats['promotions']) ?></dd>
            </div>
        </div>
        <a href="<?= e(url('/admin/livrets')) ?>" class="mt-4 inline-block text-sm text-icf-accent hover:underline">
            <?= e(__('dashboard.manage_livrets')) ?> &rarr;
        </a>
    <?php else: ?>
        <h2 class="mb-3 text-sm font-semibold text-slate-700">
            <?= e(__($user['role'] === 'apprentice' ? 'dashboard.my_livret' : 'dashboard.my_livrets')) ?>
        </h2>

        <?php if (empty($livrets)): ?>
            <p class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-slate-400">
                <?= e(__('dashboard.no_livret')) ?>
            </p>
        <?php else: ?>
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3"><?= e(__('admin.livrets.apprentice')) ?></th>
                            <th class="px-4 py-3"><?= e(__('admin.livrets.promotion')) ?></th>
                            <th class="px-4 py-3"><?= e(__('admin.users.status')) ?></th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($livrets as $l): ?>
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-700">
                                    <?= e(trim($l['apprentice_first'] . ' ' . $l['apprentice_last'])) ?>
                                </td>
                                <td class="px-4 py-3 text-slate-500"><?= e($l['promotion_label']) ?></td>
                                <td class="px-4 py-3"><?= partial('partials/status-badge', ['status' => $l['status']]) ?></td>
                                <td class="px-4 py-3 text-right">
                                    <a href="<?= e(url('/livrets/' . $l['id'])) ?>" class="text-icf-accent hover:underline">
                                        <?= e(__('dashboard.view_livret')) ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>
