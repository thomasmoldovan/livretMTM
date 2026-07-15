<?php
/**
 * S7 — review meetings (3 fixed moments): date, assessment, action plan.
 * One form, trainer-owned (apprentice/tutor/trainer signatures arrive in
 * Phase 5's validation workflow).
 *
 * @var array<string, array{meeting_date: ?string, assessment_text: ?string, action_plan_text: ?string}> $meetings
 * @var bool $canEdit
 */
$inputCls = form_input_class();
$momentKeys = ['debut', 'mi_parcours', 'fin'];
?>
<form method="post" action="<?= e(url('/livrets/' . $livret['id'] . '/s7')) ?>" class="space-y-4">
    <?= csrf_field() ?>

    <?php foreach ($momentKeys as $moment): ?>
        <?php $row = $meetings[$moment] ?? ['meeting_date' => null, 'assessment_text' => null, 'action_plan_text' => null]; ?>
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-icf-pale p-4">
                <h2 class="text-sm font-semibold uppercase tracking-wide text-navy"><?= e(__('sections.s7_fields.moments.' . $moment)) ?></h2>
                <label class="text-xs text-navy/70"><?= e(__('livret.date')) ?>
                    <input type="date" name="meetings[<?= e($moment) ?>][meeting_date]" value="<?= e((string) ($row['meeting_date'] ?? '')) ?>" class="<?= $inputCls ?> mt-1" <?= $canEdit ? '' : 'disabled' ?>>
                </label>
            </div>
            <div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-2">
                <label class="block text-xs text-slate-500"><?= e(__('sections.s7_fields.assessment')) ?>
                    <textarea name="meetings[<?= e($moment) ?>][assessment_text]" rows="3" class="<?= $inputCls ?>" <?= $canEdit ? '' : 'disabled' ?>><?= e((string) ($row['assessment_text'] ?? '')) ?></textarea>
                </label>
                <label class="block text-xs text-slate-500"><?= e(__('sections.s7_fields.action_plan')) ?>
                    <textarea name="meetings[<?= e($moment) ?>][action_plan_text]" rows="3" class="<?= $inputCls ?>" <?= $canEdit ? '' : 'disabled' ?>><?= e((string) ($row['action_plan_text'] ?? '')) ?></textarea>
                </label>
            </div>
        </div>
    <?php endforeach; ?>

    <?php if ($canEdit): ?>
        <button type="submit" class="<?= form_button_class() ?>"><?= e(__('livret.save')) ?></button>
    <?php endif; ?>
</form>
