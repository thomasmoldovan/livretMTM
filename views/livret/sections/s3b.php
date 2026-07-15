<?php
/**
 * S3b — CCP evaluation (date, trainer comment, % acquisition), one row per
 * CCP 1..3. One form, trainer-owned.
 *
 * @var array<int, list<array<string, mixed>>> $competenciesByCcp
 * @var array<int, array{eval_date: ?string, trainer_comment: ?string, acquisition_pct: ?int}> $rows
 * @var bool $canEdit
 */
$inputCls = form_input_class();
?>
<form method="post" action="<?= e(url('/livrets/' . $livret['id'] . '/s3b')) ?>" class="space-y-4">
    <?= csrf_field() ?>

    <div class="rounded-lg border border-slate-200 bg-white p-4 text-sm text-slate-500 shadow-sm">
        <?= e(__('sections.s3b_fields.help')) ?>
    </div>

    <?php foreach ([1, 2, 3] as $ccpNo): ?>
        <?php
        $row = $rows[$ccpNo] ?? ['eval_date' => null, 'trainer_comment' => null, 'acquisition_pct' => null];
        ?>
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-icf-pale p-4">
                <h2 class="text-sm font-semibold text-navy">CCP <?= $ccpNo ?> — <?= e(__('ccp.' . $ccpNo)) ?></h2>
            </div>
            <div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-[160px,1fr,140px]">
                <label class="block text-xs text-slate-500"><?= e(__('sections.s3b_fields.date')) ?>
                    <input type="date" name="ccp[<?= $ccpNo ?>][eval_date]" value="<?= e((string) ($row['eval_date'] ?? '')) ?>" class="<?= $inputCls ?>" <?= $canEdit ? '' : 'disabled' ?>>
                </label>
                <label class="block text-xs text-slate-500"><?= e(__('sections.s3b_fields.comment')) ?>
                    <textarea name="ccp[<?= $ccpNo ?>][trainer_comment]" rows="3" class="<?= $inputCls ?>" <?= $canEdit ? '' : 'disabled' ?>><?= e((string) ($row['trainer_comment'] ?? '')) ?></textarea>
                </label>
                <label class="block text-xs text-slate-500"><?= e(__('sections.s3b_fields.pct')) ?>
                    <input type="number" min="0" max="100" name="ccp[<?= $ccpNo ?>][acquisition_pct]" value="<?= e($row['acquisition_pct'] !== null ? (string) $row['acquisition_pct'] : '') ?>" class="<?= $inputCls ?>" <?= $canEdit ? '' : 'disabled' ?>>
                </label>
            </div>
        </div>
    <?php endforeach; ?>

    <?php if ($canEdit): ?>
        <button type="submit" class="<?= form_button_class() ?>"><?= e(__('livret.save')) ?></button>
    <?php endif; ?>
</form>
