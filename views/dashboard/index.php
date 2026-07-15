<?php
/**
 * Authenticated landing (placeholder). Real per-role dashboards land in Phase 3.
 *
 * @var array<string, mixed> $user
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
