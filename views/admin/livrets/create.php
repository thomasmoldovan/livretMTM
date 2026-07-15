<?php
/**
 * @var array<int, array<string, mixed>> $promotions
 * @var array<int, array<string, mixed>> $apprentices
 * @var array<int, array<string, mixed>> $tutors
 * @var array<int, array<string, mixed>> $trainers
 * @var array<string, mixed> $old
 * @var string[] $errors
 */
$inputClasses = 'mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm shadow-sm '
    . 'focus:border-icf-accent focus:outline-none focus:ring-1 focus:ring-icf-accent';
$personLabel = static fn (array $u): string => trim($u['first_name'] . ' ' . $u['last_name']) . ' (' . $u['email'] . ')';
?>
<section class="mx-auto max-w-lg">
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 p-6">
            <h1 class="text-lg font-semibold text-navy"><?= e(__('admin.livrets.create_title')) ?></h1>
        </div>

        <div class="p-6">
            <?= partial('partials/errors', ['errors' => $errors]) ?>

            <form method="post" action="<?= e(url('/admin/livrets')) ?>" class="space-y-4">
                <?= csrf_field() ?>

                <div>
                    <label for="promotion_id" class="block text-sm font-medium text-slate-700"><?= e(__('admin.livrets.promotion')) ?></label>
                    <select id="promotion_id" name="promotion_id" required class="<?= $inputClasses ?>">
                        <option value=""><?= e(__('admin.livrets.choose')) ?></option>
                        <?php foreach ($promotions as $p): ?>
                            <option value="<?= e((string) $p['id']) ?>" <?= (string) ($old['promotion_id'] ?? '') === (string) $p['id'] ? 'selected' : '' ?>>
                                <?= e($p['label'] . ' (' . $p['year'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (empty($promotions)): ?>
                        <p class="mt-1 text-xs text-amber-600"><?= e(__('admin.livrets.no_promotions')) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="apprentice_id" class="block text-sm font-medium text-slate-700">
                        <?= e(__('admin.livrets.apprentice')) ?>
                        <?= info_icon(__('admin.livrets.apprentice_help')) ?>
                    </label>
                    <select id="apprentice_id" name="apprentice_id" required class="<?= $inputClasses ?>">
                        <option value=""><?= e(__('admin.livrets.choose')) ?></option>
                        <?php foreach ($apprentices as $u): ?>
                            <option value="<?= e((string) $u['id']) ?>" <?= (string) ($old['apprentice_id'] ?? '') === (string) $u['id'] ? 'selected' : '' ?>>
                                <?= e($personLabel($u)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (empty($apprentices)): ?>
                        <p class="mt-1 text-xs text-amber-600"><?= e(__('admin.livrets.no_apprentices')) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="tutor_id" class="block text-sm font-medium text-slate-700">
                        <?= e(__('admin.livrets.tutor')) ?>
                        <?= info_icon(__('admin.livrets.tutor_help')) ?>
                    </label>
                    <select id="tutor_id" name="tutor_id" required class="<?= $inputClasses ?>">
                        <option value=""><?= e(__('admin.livrets.choose')) ?></option>
                        <?php foreach ($tutors as $u): ?>
                            <option value="<?= e((string) $u['id']) ?>" <?= (string) ($old['tutor_id'] ?? '') === (string) $u['id'] ? 'selected' : '' ?>>
                                <?= e($personLabel($u)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="trainer_id" class="block text-sm font-medium text-slate-700">
                        <?= e(__('admin.livrets.trainer')) ?>
                        <?= info_icon(__('admin.livrets.trainer_help')) ?>
                    </label>
                    <select id="trainer_id" name="trainer_id" required class="<?= $inputClasses ?>">
                        <option value=""><?= e(__('admin.livrets.choose')) ?></option>
                        <?php foreach ($trainers as $u): ?>
                            <option value="<?= e((string) $u['id']) ?>" <?= (string) ($old['trainer_id'] ?? '') === (string) $u['id'] ? 'selected' : '' ?>>
                                <?= e($personLabel($u)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="company_name" class="block text-sm font-medium text-slate-700"><?= e(__('admin.livrets.company_name')) ?></label>
                        <input id="company_name" name="company_name" type="text" value="<?= e($old['company_name'] ?? '') ?>" class="<?= $inputClasses ?>">
                    </div>
                    <div>
                        <label for="contract_type" class="block text-sm font-medium text-slate-700"><?= e(__('admin.livrets.contract_type')) ?></label>
                        <input id="contract_type" name="contract_type" type="text" value="<?= e($old['contract_type'] ?? '') ?>" class="<?= $inputClasses ?>">
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <button type="submit"
                            class="rounded-lg bg-navy px-4 py-2 text-sm font-semibold text-white transition hover:bg-navy/90 focus:outline-none focus:ring-2 focus:ring-icf-accent focus:ring-offset-2">
                        <?= e(__('admin.livrets.submit_create')) ?>
                    </button>
                    <a href="<?= e(url('/admin/livrets')) ?>" class="text-sm text-slate-500 hover:underline"><?= e(__('admin.cancel')) ?></a>
                </div>
            </form>
        </div>
    </div>
</section>
