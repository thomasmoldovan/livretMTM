<?php
/**
 * S6 — end-of-training evaluation: all 10 competencies x 2 evaluators
 * (trainer, tutor) + one comment per evaluator. Two independent forms
 * (#s6-trainer / #s6-tutor) whose inputs live inside one shared table via
 * the HTML `form="..."` attribute, so the grid reads as a single table while
 * each role still submits only its own column.
 *
 * @var list<array<string, mixed>> $competencies
 * @var array<int, array{trainer_acquired: ?int, tutor_acquired: ?int}> $ratings
 * @var array{trainer_comment: ?string, tutor_comment: ?string} $comments
 * @var bool $canEditTrainer
 * @var bool $canEditTutor
 */
$inputCls = form_input_class();
$action   = url('/livrets/' . $livret['id'] . '/s6');
?>
<form id="s6-trainer" method="post" action="<?= e($action) ?>"><?= csrf_field() ?><input type="hidden" name="part" value="trainer"></form>
<form id="s6-tutor" method="post" action="<?= e($action) ?>"><?= csrf_field() ?><input type="hidden" name="part" value="tutor"></form>

<div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto p-4">
        <table class="w-full min-w-[640px] border-separate border-spacing-0 text-sm">
            <thead>
                <tr>
                    <th class="p-2 text-left"></th>
                    <th colspan="2" class="rounded-t-lg bg-icf-pale p-2 text-center text-xs font-semibold uppercase tracking-wide text-navy"><?= e(__('sections.s6_fields.trainer_col')) ?></th>
                    <th colspan="2" class="rounded-t-lg bg-icf-pale p-2 text-center text-xs font-semibold uppercase tracking-wide text-navy"><?= e(__('sections.s6_fields.tutor_col')) ?></th>
                </tr>
                <tr>
                    <th class="p-2 text-left text-xs font-medium uppercase tracking-wide text-slate-400"><?= e(__('sections.s6.title')) ?></th>
                    <th class="p-2 text-center text-xs font-medium text-slate-500"><?= e(__('sections.s6_fields.acquired')) ?></th>
                    <th class="p-2 text-center text-xs font-medium text-slate-500"><?= e(__('sections.s6_fields.not_acquired')) ?></th>
                    <th class="p-2 text-center text-xs font-medium text-slate-500"><?= e(__('sections.s6_fields.acquired')) ?></th>
                    <th class="p-2 text-center text-xs font-medium text-slate-500"><?= e(__('sections.s6_fields.not_acquired')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php $currentCcp = null; ?>
                <?php foreach ($competencies as $competency): ?>
                    <?php if ($competency['ccp_no'] !== $currentCcp): $currentCcp = $competency['ccp_no']; ?>
                        <tr>
                            <td colspan="5" class="bg-slate-50 px-2 py-1.5 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                CCP <?= (int) $currentCcp ?> — <?= e(__('ccp.' . $currentCcp)) ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php
                    $compId = (int) $competency['id'];
                    $row    = $ratings[$compId] ?? ['trainer_acquired' => null, 'tutor_acquired' => null];
                    ?>
                    <tr class="border-b border-slate-100">
                        <td class="p-2 text-slate-700">M<?= (int) $competency['module_no'] ?> — <?= e($competency['label']) ?></td>
                        <td class="p-1 text-center">
                            <input type="radio" form="s6-trainer" name="ratings[<?= $compId ?>]" value="1" <?= ($row['trainer_acquired'] ?? null) === 1 ? 'checked' : '' ?> <?= $canEditTrainer ? '' : 'disabled' ?>>
                        </td>
                        <td class="p-1 text-center">
                            <input type="radio" form="s6-trainer" name="ratings[<?= $compId ?>]" value="0" <?= ($row['trainer_acquired'] ?? null) === 0 ? 'checked' : '' ?> <?= $canEditTrainer ? '' : 'disabled' ?>>
                        </td>
                        <td class="p-1 text-center">
                            <input type="radio" form="s6-tutor" name="ratings[<?= $compId ?>]" value="1" <?= ($row['tutor_acquired'] ?? null) === 1 ? 'checked' : '' ?> <?= $canEditTutor ? '' : 'disabled' ?>>
                        </td>
                        <td class="p-1 text-center">
                            <input type="radio" form="s6-tutor" name="ratings[<?= $compId ?>]" value="0" <?= ($row['tutor_acquired'] ?? null) === 0 ? 'checked' : '' ?> <?= $canEditTutor ? '' : 'disabled' ?>>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="grid grid-cols-1 gap-4 border-t border-slate-100 p-4 sm:grid-cols-2">
        <div>
            <label class="block text-xs text-slate-500"><?= e(__('sections.s6_fields.trainer_comment')) ?>
                <textarea form="s6-trainer" name="comment" rows="3" class="<?= $inputCls ?>" <?= $canEditTrainer ? '' : 'disabled' ?>><?= e((string) ($comments['trainer_comment'] ?? '')) ?></textarea>
            </label>
            <?php if ($canEditTrainer): ?>
                <button type="submit" form="s6-trainer" class="<?= form_button_class() ?> mt-2"><?= e(__('livret.save')) ?> — <?= e(__('roles.trainer')) ?></button>
            <?php endif; ?>
        </div>
        <div>
            <label class="block text-xs text-slate-500"><?= e(__('sections.s6_fields.tutor_comment')) ?>
                <textarea form="s6-tutor" name="comment" rows="3" class="<?= $inputCls ?>" <?= $canEditTutor ? '' : 'disabled' ?>><?= e((string) ($comments['tutor_comment'] ?? '')) ?></textarea>
            </label>
            <?php if ($canEditTutor): ?>
                <button type="submit" form="s6-tutor" class="<?= form_button_class() ?> mt-2"><?= e(__('livret.save')) ?> — <?= e(__('roles.tutor')) ?></button>
            <?php endif; ?>
        </div>
    </div>
</div>
