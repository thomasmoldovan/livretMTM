<?php
/**
 * S3a — competency evaluation log, grouped by CCP (M1..M10). One form,
 * trainer-owned.
 *
 * @var array<int, list<array<string, mixed>>> $competenciesByCcp
 * @var array<int, array{eval_date: ?string, note: ?string}> $log
 * @var bool $canEdit
 */
$inputCls = form_input_class();
?>
<form method="post" action="<?= e(url('/livrets/' . $livret['id'] . '/s3a')) ?>" class="space-y-4">
    <?= csrf_field() ?>

    <?php foreach ($competenciesByCcp as $ccpNo => $competencies): ?>
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-icf-pale p-4">
                <h2 class="text-sm font-semibold text-navy">CCP <?= (int) $ccpNo ?> — <?= e(__('ccp.' . $ccpNo)) ?></h2>
            </div>
            <div class="divide-y divide-slate-100">
                <?php foreach ($competencies as $competency): ?>
                    <?php
                    $compId = (int) $competency['id'];
                    $row    = $log[$compId] ?? ['eval_date' => null, 'note' => null];
                    ?>
                    <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-[minmax(0,1fr),11rem] sm:items-start lg:grid-cols-[16rem,minmax(0,1fr),11rem]">
                        <div class="min-w-0 text-sm font-medium text-slate-700 sm:col-span-2 lg:col-span-1">
                            M<?= (int) $competency['module_no'] ?> — <?= e($competency['label']) ?>
                        </div>
                        <label class="block text-xs text-slate-500"><?= e(__('sections.s3a_fields.note')) ?>
                            <textarea name="log[<?= $compId ?>][note]" rows="2" class="<?= $inputCls ?>" <?= $canEdit ? '' : 'disabled' ?>><?= e((string) ($row['note'] ?? '')) ?></textarea>
                        </label>
                        <label class="block text-xs text-slate-500"><?= e(__('sections.s3a_fields.date')) ?>
                            <input type="date" name="log[<?= $compId ?>][eval_date]" value="<?= e((string) ($row['eval_date'] ?? '')) ?>" class="<?= $inputCls ?>" <?= $canEdit ? '' : 'disabled' ?>>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>

    <?php if ($canEdit): ?>
        <button type="submit" class="<?= form_button_class() ?>"><?= e(__('livret.save')) ?></button>
    <?php endif; ?>
</form>
