<?php
/**
 * Login form.
 *
 * @var string $old_email  Prefilled e-mail after a failed attempt.
 */
$inputClasses = 'mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm '
    . 'focus:border-icf-accent focus:outline-none focus:ring-1 focus:ring-icf-accent';
?>
<div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
    <h1 class="text-lg font-semibold text-slate-800"><?= e(__('auth.login_title')) ?></h1>
    <p class="mt-1 text-sm text-slate-500"><?= e(__('auth.login_subtitle')) ?></p>

    <form method="post" action="<?= e(url('/login')) ?>" class="mt-5 space-y-4">
        <?= csrf_field() ?>

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700"><?= e(__('auth.email')) ?></label>
            <input id="email" name="email" type="email" value="<?= e($old_email ?? '') ?>"
                   required autofocus autocomplete="username" class="<?= $inputClasses ?>">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700"><?= e(__('auth.password')) ?></label>
            <input id="password" name="password" type="password"
                   required autocomplete="current-password" class="<?= $inputClasses ?>">
        </div>

        <button type="submit"
                class="w-full rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition hover:bg-navy/90 focus:outline-none focus:ring-2 focus:ring-icf-accent focus:ring-offset-2">
            <?= e(__('auth.submit')) ?>
        </button>
    </form>
</div>
