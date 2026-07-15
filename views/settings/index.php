<?php
/**
 * Per-user settings.
 *
 * @var array<string, mixed> $user
 */
?>
<section class="mx-auto max-w-lg">
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 p-6">
            <h1 class="text-lg font-semibold text-navy"><?= e(__('settings.title')) ?></h1>
        </div>

        <form method="post" action="<?= e(url('/settings')) ?>" class="space-y-4 p-6">
            <?= csrf_field() ?>

            <label class="flex items-start gap-3">
                <input type="checkbox" name="show_tooltips" value="1" <?= (int) ($user['show_tooltips'] ?? 1) === 1 ? 'checked' : '' ?>
                       class="mt-1 h-4 w-4 rounded border-slate-300 text-icf-accent focus:ring-icf-accent">
                <span class="text-sm text-slate-700"><?= e(__('settings.tooltip_label')) ?></span>
            </label>

            <button type="submit"
                    class="rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition hover:bg-navy/90 focus:outline-none focus:ring-2 focus:ring-icf-accent focus:ring-offset-2">
                <?= e(__('settings.submit')) ?>
            </button>
        </form>
    </div>
</section>
