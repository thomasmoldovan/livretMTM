<?php
/**
 * S4 — company activities per CCP (repeatable rows, apprentice+tutor
 * co-edit) plus a tutor-only comment per CCP. Repeatable rows use
 * public/assets/js/app.js (.js-add-activity / .js-remove-activity),
 * cloning a <template> and substituting __INDEX__ so submitted indices are
 * always unique — see the JS for details.
 *
 * @var array<int, list<array<string, mixed>>> $activities
 * @var array<int, string> $comments
 * @var bool $canEditActivities
 * @var bool $canEditComment
 */
$inputCls = form_input_class();
?>
<div class="space-y-6">
    <?php foreach ([1, 2, 3] as $ccp): ?>
        <?php $rows = $activities[$ccp] ?? []; ?>
        <form method="post" action="<?= e(url('/livrets/' . $livret['id'] . '/s4')) ?>" class="js-activity-form overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" data-next-index="<?= count($rows) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="part" value="activities">
            <input type="hidden" name="ccp_no" value="<?= $ccp ?>">
            <div class="flex items-center gap-2 border-b border-slate-100 bg-icf-pale p-4">
                <h2 class="text-sm font-semibold text-navy">CCP <?= $ccp ?> — <?= e(__('ccp.' . $ccp)) ?></h2>
                <?= info_icon(__('sections.s4_fields.help')) ?>
            </div>
            <div class="overflow-x-auto p-4">
                <table class="w-full min-w-[520px] text-sm">
                    <thead>
                        <tr class="text-left text-xs font-medium uppercase tracking-wide text-slate-400">
                            <th class="p-2"><?= e(__('sections.s4_fields.activity_text')) ?></th>
                            <th class="p-2"><?= e(__('sections.s4_fields.means_text')) ?></th>
                            <?php if ($canEditActivities): ?><th class="w-10 p-2"></th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody class="js-activity-rows divide-y divide-slate-100">
                        <?php foreach ($rows as $i => $row): ?>
                            <tr>
                                <td class="p-2 align-top"><textarea name="rows[<?= $i ?>][activity_text]" rows="2" class="<?= $inputCls ?>" <?= $canEditActivities ? '' : 'disabled' ?>><?= e((string) ($row['activity_text'] ?? '')) ?></textarea></td>
                                <td class="p-2 align-top"><textarea name="rows[<?= $i ?>][means_text]" rows="2" class="<?= $inputCls ?>" <?= $canEditActivities ? '' : 'disabled' ?>><?= e((string) ($row['means_text'] ?? '')) ?></textarea></td>
                                <?php if ($canEditActivities): ?>
                                    <td class="p-2 align-top">
                                        <button type="button" class="js-remove-activity text-slate-400 hover:text-rose-600" title="<?= e(__('livret.remove_row')) ?>">
                                            <i class="bi bi-trash" aria-hidden="true"></i>
                                        </button>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <?php if ($canEditActivities): ?>
                    <template class="js-activity-template">
                        <tr>
                            <td class="p-2 align-top"><textarea name="rows[__INDEX__][activity_text]" rows="2" class="<?= $inputCls ?>"></textarea></td>
                            <td class="p-2 align-top"><textarea name="rows[__INDEX__][means_text]" rows="2" class="<?= $inputCls ?>"></textarea></td>
                            <td class="p-2 align-top">
                                <button type="button" class="js-remove-activity text-slate-400 hover:text-rose-600" title="<?= e(__('livret.remove_row')) ?>">
                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                </button>
                            </td>
                        </tr>
                    </template>
                    <button type="button" class="js-add-activity mt-3 text-sm font-medium text-icf-accent hover:underline">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i> <?= e(__('livret.add_row')) ?>
                    </button>
                <?php endif; ?>
            </div>
            <?php if ($canEditActivities): ?>
                <div class="border-t border-slate-100 p-4"><button type="submit" class="<?= form_button_class() ?>"><?= e(__('livret.save')) ?></button></div>
            <?php endif; ?>
        </form>
    <?php endforeach; ?>

    <form method="post" action="<?= e(url('/livrets/' . $livret['id'] . '/s4')) ?>" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <?= csrf_field() ?>
        <input type="hidden" name="part" value="comment">
        <div class="border-b border-slate-100 p-4">
            <h2 class="text-sm font-semibold text-slate-700"><?= e(__('sections.s4_fields.comment')) ?></h2>
        </div>
        <?php foreach ([1, 2, 3] as $ccp): ?>
            <div class="border-b border-slate-100 p-4 last:border-0">
                <label class="block text-xs text-slate-500">CCP <?= $ccp ?> — <?= e(__('ccp.' . $ccp)) ?>
                    <textarea name="comments[<?= $ccp ?>]" rows="2" class="<?= $inputCls ?>" <?= $canEditComment ? '' : 'disabled' ?>><?= e($comments[$ccp] ?? '') ?></textarea>
                </label>
            </div>
        <?php endforeach; ?>
        <?php if ($canEditComment): ?>
            <div class="p-4"><button type="submit" class="<?= form_button_class() ?>"><?= e(__('livret.save')) ?></button></div>
        <?php endif; ?>
    </form>
</div>
