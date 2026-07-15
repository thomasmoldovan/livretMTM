<?php
/**
 * S2 — tutor evaluation: professional aptitudes & behaviors. 17 criteria x 3
 * moments (radio grid), plus a "renseigné par" date/name per moment. One
 * form, tutor-owned.
 *
 * @var array<string, list<array<string, mixed>>> $groups group_key => criteria rows
 * @var array<int, array<string, ?string>> $ratings criterion_id => [moment => level]
 * @var array<string, array{filled_on: ?string, filled_name: ?string}> $moments
 * @var bool $canEdit
 */
$momentKeys = ['debut', 'en_cours', 'fin'];
$levelKeys  = ['minus', 'mid', 'plus'];
$inputCls   = form_input_class();
?>
<form method="post" action="<?= e(url('/livrets/' . $livret['id'] . '/s2')) ?>">
    <?= csrf_field() ?>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center gap-2 border-b border-slate-100 p-6">
            <h2 class="text-sm font-semibold text-slate-700"><?= e(__('sections.s2.title')) ?></h2>
            <?= info_icon(__('sections.s2_fields.help')) ?>
        </div>

        <div class="overflow-x-auto p-6">
            <table class="w-full min-w-[860px] border-separate border-spacing-0 text-sm">
                <thead>
                    <tr>
                        <th class="sticky left-0 bg-white p-2 text-left align-bottom text-xs font-medium uppercase tracking-wide text-slate-400"></th>
                        <?php foreach ($momentKeys as $moment): ?>
                            <th colspan="3" class="rounded-t-lg bg-icf-pale p-2 text-center text-xs font-semibold uppercase tracking-wide text-navy">
                                <?= e(__('sections.s2_fields.moments.' . $moment)) ?>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <th class="sticky left-0 bg-white p-2"></th>
                        <?php foreach ($momentKeys as $moment): ?>
                            <?php foreach ($levelKeys as $level): ?>
                                <th class="p-2 text-center text-xs font-medium text-slate-500"><?= e(__('sections.s2_fields.levels.' . $level)) ?></th>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($groups as $groupKey => $criteria): ?>
                        <tr>
                            <td colspan="<?= 1 + count($momentKeys) * count($levelKeys) ?>" class="bg-slate-50 px-2 py-1.5 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <?= e(__('sections.s2_fields.groups.' . $groupKey)) ?>
                            </td>
                        </tr>
                        <?php foreach ($criteria as $criterion): ?>
                            <?php $critId = (int) $criterion['id']; ?>
                            <tr class="border-b border-slate-100">
                                <td class="sticky left-0 whitespace-nowrap bg-white p-2 text-slate-700"><?= e($criterion['label']) ?></td>
                                <?php foreach ($momentKeys as $moment): ?>
                                    <?php $current = $ratings[$critId][$moment] ?? null; ?>
                                    <?php foreach ($levelKeys as $level): ?>
                                        <td class="p-1 text-center">
                                            <label class="radio-pill">
                                                <input type="radio"
                                                       name="ratings[<?= $critId ?>][<?= e($moment) ?>]"
                                                       value="<?= e($level) ?>"
                                                       <?= $current === $level ? 'checked' : '' ?>
                                                       <?= $canEdit ? '' : 'disabled' ?>>
                                                <span><?= e(__('sections.s2_fields.levels.' . $level)) ?></span>
                                            </label>
                                        </td>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="grid grid-cols-1 gap-4 border-t border-slate-100 p-6 sm:grid-cols-3">
            <?php foreach ($momentKeys as $moment): ?>
                <?php $m = $moments[$moment] ?? ['filled_on' => null, 'filled_name' => null]; ?>
                <div class="rounded-lg bg-slate-50 p-3">
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <?= e(__('sections.s2_fields.filled_by')) ?> — <?= e(__('sections.s2_fields.moments.' . $moment)) ?>
                    </p>
                    <label class="block text-xs text-slate-500"><?= e(__('livret.date')) ?>
                        <input type="date" name="moments[<?= e($moment) ?>][filled_on]" value="<?= e((string) ($m['filled_on'] ?? '')) ?>" class="<?= $inputCls ?>" <?= $canEdit ? '' : 'disabled' ?>>
                    </label>
                    <label class="mt-2 block text-xs text-slate-500"><?= e(__('livret.name')) ?>
                        <input type="text" name="moments[<?= e($moment) ?>][filled_name]" value="<?= e((string) ($m['filled_name'] ?? '')) ?>" class="<?= $inputCls ?>" <?= $canEdit ? '' : 'disabled' ?>>
                    </label>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($canEdit): ?>
            <div class="border-t border-slate-100 p-6">
                <button type="submit" class="<?= form_button_class() ?>"><?= e(__('livret.save')) ?></button>
            </div>
        <?php endif; ?>
    </div>
</form>
