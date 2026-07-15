<?php
/**
 * S5 — transversal activities (BAT 1..5): date + acquired per module, plus a
 * single trainer comment. One form, trainer-owned.
 *
 * @var list<array<string, mixed>> $bats
 * @var array<int, array{bat_date: ?string, acquired: ?int}> $rows
 * @var ?string $comment
 * @var bool $canEdit
 */
$inputCls = form_input_class();
?>
<form method="post" action="<?= e(url('/livrets/' . $livret['id'] . '/s5')) ?>">
    <?= csrf_field() ?>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="divide-y divide-slate-100">
            <?php foreach ($bats as $bat): ?>
                <?php
                $batId = (int) $bat['id'];
                $row   = $rows[$batId] ?? ['bat_date' => null, 'acquired' => null];
                ?>
                <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-[1fr,160px,auto] sm:items-center">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-icf-accent"><?= e($bat['code']) ?></p>
                        <p class="text-sm text-slate-700"><?= e($bat['label']) ?></p>
                    </div>
                    <label class="block text-xs text-slate-500"><?= e(__('livret.date')) ?>
                        <input type="date" name="transversal[<?= $batId ?>][bat_date]" value="<?= e((string) ($row['bat_date'] ?? '')) ?>" class="<?= $inputCls ?>" <?= $canEdit ? '' : 'disabled' ?>>
                    </label>
                    <div class="flex gap-2">
                        <label class="radio-pill">
                            <input type="radio" name="transversal[<?= $batId ?>][acquired]" value="1" <?= ($row['acquired'] ?? null) === 1 ? 'checked' : '' ?> <?= $canEdit ? '' : 'disabled' ?>>
                            <span><?= e(__('sections.s5_fields.acquired')) ?></span>
                        </label>
                        <label class="radio-pill">
                            <input type="radio" name="transversal[<?= $batId ?>][acquired]" value="0" <?= ($row['acquired'] ?? null) === 0 ? 'checked' : '' ?> <?= $canEdit ? '' : 'disabled' ?>>
                            <span><?= e(__('sections.s5_fields.not_acquired')) ?></span>
                        </label>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="border-t border-slate-100 p-4">
            <label class="block text-xs text-slate-500"><?= e(__('sections.s5_fields.comment')) ?>
                <textarea name="trainer_comment" rows="3" class="<?= $inputCls ?>" <?= $canEdit ? '' : 'disabled' ?>><?= e((string) ($comment ?? '')) ?></textarea>
            </label>
        </div>

        <?php if ($canEdit): ?>
            <div class="border-t border-slate-100 p-4">
                <button type="submit" class="<?= form_button_class() ?>"><?= e(__('livret.save')) ?></button>
            </div>
        <?php endif; ?>
    </div>
</form>
