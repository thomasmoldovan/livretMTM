<?php
/**
 * @var array<string, mixed> $old
 * @var string[] $errors
 */
$inputClasses = 'mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm '
    . 'focus:border-icf-accent focus:outline-none focus:ring-1 focus:ring-icf-accent';
?>
<section class="mx-auto max-w-lg">
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 p-6">
            <h1 class="text-lg font-semibold text-navy"><?= e(__('admin.promotions.create_title')) ?></h1>
        </div>

        <div class="p-6">
            <?= partial('partials/errors', ['errors' => $errors]) ?>

            <form method="post" action="<?= e(url('/admin/promotions')) ?>" class="space-y-4">
                <?= csrf_field() ?>

                <div>
                    <label for="label" class="block text-sm font-medium text-slate-700"><?= e(__('admin.promotions.label')) ?></label>
                    <input id="label" name="label" type="text" value="<?= e($old['label'] ?? '') ?>" required class="<?= $inputClasses ?>">
                </div>

                <div>
                    <label for="year" class="block text-sm font-medium text-slate-700"><?= e(__('admin.promotions.year')) ?></label>
                    <input id="year" name="year" type="number" min="2000" max="2100" value="<?= e($old['year'] ?? '') ?>" required class="<?= $inputClasses ?>">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="start_date" class="block text-sm font-medium text-slate-700"><?= e(__('admin.promotions.start_date')) ?></label>
                        <input id="start_date" name="start_date" type="date" value="<?= e($old['start_date'] ?? '') ?>" class="<?= $inputClasses ?>">
                    </div>
                    <div>
                        <label for="end_date" class="block text-sm font-medium text-slate-700"><?= e(__('admin.promotions.end_date')) ?></label>
                        <input id="end_date" name="end_date" type="date" value="<?= e($old['end_date'] ?? '') ?>" class="<?= $inputClasses ?>">
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <button type="submit"
                            class="rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition hover:bg-navy/90 focus:outline-none focus:ring-2 focus:ring-icf-accent focus:ring-offset-2">
                        <?= e(__('admin.promotions.submit_create')) ?>
                    </button>
                    <a href="<?= e(url('/admin/promotions')) ?>" class="text-sm text-slate-500 hover:underline"><?= e(__('admin.cancel')) ?></a>
                </div>
            </form>
        </div>
    </div>
</section>
