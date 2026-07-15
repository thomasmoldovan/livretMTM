<?php
/**
 * @var array<int, array<string, mixed>> $users
 * @var string $roleFilter
 */
$roles = ['apprentice', 'tutor', 'trainer', 'admin'];
?>
<section class="mx-auto max-w-5xl">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-bold text-navy"><?= e(__('admin.users.title')) ?></h1>
        <a href="<?= e(url('/admin/users/create')) ?>"
           class="inline-flex items-center gap-1.5 rounded-lg bg-navy px-3 py-2 text-sm font-semibold text-white transition hover:bg-navy/90">
            <i class="bi bi-person-plus" aria-hidden="true"></i>
            <?= e(__('admin.users.create_title')) ?>
        </a>
    </div>

    <div class="mb-4 flex flex-wrap gap-2 text-sm">
        <a href="<?= e(url('/admin/users')) ?>"
           class="rounded-full px-3 py-1 <?= $roleFilter === '' ? 'bg-navy text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
            <?= e(__('admin.users.all_roles')) ?>
        </a>
        <?php foreach ($roles as $r): ?>
            <a href="<?= e(url('/admin/users?role=' . $r)) ?>"
               class="rounded-full px-3 py-1 <?= $roleFilter === $r ? 'bg-navy text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                <?= e(__('roles.' . $r)) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3"><?= e(__('admin.users.name')) ?></th>
                    <th class="px-4 py-3"><?= e(__('admin.users.email')) ?></th>
                    <th class="px-4 py-3"><?= e(__('admin.users.role')) ?></th>
                    <th class="px-4 py-3"><?= e(__('admin.users.status')) ?></th>
                    <th class="px-4 py-3"><?= e(__('dashboard.last_login')) ?></th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-700"><?= e(trim($u['first_name'] . ' ' . $u['last_name'])) ?></td>
                        <td class="px-4 py-3 text-slate-500"><?= e($u['email']) ?></td>
                        <td class="px-4 py-3">
                            <span class="rounded-full bg-icf-pale px-2 py-0.5 text-xs font-semibold text-navy"><?= e(__('roles.' . $u['role'])) ?></span>
                        </td>
                        <td class="px-4 py-3">
                            <?php if ((int) $u['is_active'] === 1): ?>
                                <span class="inline-flex items-center gap-1 text-emerald-700"><i class="bi bi-check-circle-fill"></i> <?= e(__('admin.users.active')) ?></span>
                            <?php else: ?>
                                <span class="inline-flex items-center gap-1 text-slate-400"><i class="bi bi-slash-circle"></i> <?= e(__('admin.users.inactive')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-slate-500"><?= e($u['last_login_at'] ?? __('dashboard.never')) ?></td>
                        <td class="px-4 py-3 text-right">
                            <a href="<?= e(url('/admin/users/' . $u['id'] . '/edit')) ?>"
                               class="text-icf-accent hover:underline"><?= e(__('admin.users.edit')) ?></a>
                            <form method="post" action="<?= e(url('/admin/users/' . $u['id'] . '/toggle-active')) ?>" class="ml-3 inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="text-slate-400 hover:text-slate-600">
                                    <?= (int) $u['is_active'] === 1 ? e(__('admin.users.deactivate')) : e(__('admin.users.activate')) ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($users)): ?>
                    <tr><td colspan="6" class="px-4 py-6 text-center text-slate-400"><?= e(__('admin.users.none')) ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
