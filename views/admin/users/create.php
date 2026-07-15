<?php
/**
 * @var array<string, mixed> $old
 * @var string[] $errors
 */
$inputClasses = 'mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm '
    . 'focus:border-icf-accent focus:outline-none focus:ring-1 focus:ring-icf-accent';
$roles = ['apprentice', 'tutor', 'trainer', 'admin'];
?>
<section class="mx-auto max-w-lg">
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 p-6">
            <h1 class="text-lg font-semibold text-navy"><?= e(__('admin.users.create_title')) ?></h1>
        </div>

        <div class="p-6">
            <?= partial('partials/errors', ['errors' => $errors]) ?>

            <form method="post" action="<?= e(url('/admin/users')) ?>" class="space-y-4">
                <?= csrf_field() ?>

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700"><?= e(__('admin.users.email')) ?></label>
                    <input id="email" name="email" type="email" value="<?= e($old['email'] ?? '') ?>" required class="<?= $inputClasses ?>">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="first_name" class="block text-sm font-medium text-slate-700"><?= e(__('admin.users.first_name')) ?></label>
                        <input id="first_name" name="first_name" type="text" value="<?= e($old['first_name'] ?? '') ?>" required class="<?= $inputClasses ?>">
                    </div>
                    <div>
                        <label for="last_name" class="block text-sm font-medium text-slate-700"><?= e(__('admin.users.last_name')) ?></label>
                        <input id="last_name" name="last_name" type="text" value="<?= e($old['last_name'] ?? '') ?>" required class="<?= $inputClasses ?>">
                    </div>
                </div>

                <div>
                    <label for="role" class="block text-sm font-medium text-slate-700">
                        <?= e(__('admin.users.role')) ?>
                        <?= info_icon(__('admin.users.role_help')) ?>
                    </label>
                    <select id="role" name="role" required class="<?= $inputClasses ?>">
                        <option value=""><?= e(__('admin.users.choose_role')) ?></option>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= e($r) ?>" <?= ($old['role'] ?? '') === $r ? 'selected' : '' ?>><?= e(__('roles.' . $r)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-700"><?= e(__('admin.users.password')) ?></label>
                        <input id="password" name="password" type="password" required autocomplete="new-password" class="<?= $inputClasses ?>">
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-slate-700"><?= e(__('admin.users.password_confirmation')) ?></label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="<?= $inputClasses ?>">
                    </div>
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 rounded border-slate-300 text-icf-accent focus:ring-icf-accent">
                    <?= e(__('admin.users.active')) ?>
                </label>

                <div class="flex items-center gap-3">
                    <button type="submit"
                            class="rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition hover:bg-navy/90 focus:outline-none focus:ring-2 focus:ring-icf-accent focus:ring-offset-2">
                        <?= e(__('admin.users.submit_create')) ?>
                    </button>
                    <a href="<?= e(url('/admin/users')) ?>" class="text-sm text-slate-500 hover:underline"><?= e(__('admin.cancel')) ?></a>
                </div>
            </form>
        </div>
    </div>
</section>
