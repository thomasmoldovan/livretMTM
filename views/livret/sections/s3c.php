<?php
/**
 * S3c — problem-framing dossier (CCP 1 & 3 only). Three independent authors
 * write to the same rows: apprentice (context/problematic), tutor (opinion/
 * remarks), trainer (opinion/remarks) — rendered as three separate forms so
 * each role saves only its own part.
 *
 * @var array<int, array<string, mixed>> $dossier ccp_no => row
 * @var bool $canEditApprentice
 * @var bool $canEditTutor
 * @var bool $canEditTrainer
 */
$inputCls = form_input_class();
$ccps     = [1, 3];
$row      = static fn (int $ccp): array => $dossier[$ccp] ?? [];
?>
<div class="space-y-6">
    <?php foreach ($ccps as $ccp): ?>
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 bg-icf-pale p-4">
                <h2 class="text-sm font-semibold text-navy">CCP <?= $ccp ?> — <?= e(__('ccp.' . $ccp)) ?></h2>
            </div>
            <div class="space-y-3 p-4 text-sm text-slate-600">
                <p><?= e(__('sections.s3c_fields.format_reminder.' . $ccp)) ?></p>
                <details class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                    <summary class="cursor-pointer text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <?= e(__('sections.s3c_fields.guiding_questions_help')) ?>
                    </summary>
                    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <?php foreach (lang('sections.s3c_fields.guiding_questions.' . $ccp, []) as $part => $questions): ?>
                            <?php if (!is_array($questions)) { continue; } ?>
                            <div>
                                <p class="text-xs font-semibold text-slate-700"><?= e($part) ?></p>
                                <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs text-slate-500">
                                    <?php foreach ($questions as $q): ?>
                                        <li><?= e($q) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </details>
            </div>
        </div>
    <?php endforeach; ?>

    <form method="post" action="<?= e(url('/livrets/' . $livret['id'] . '/s3c')) ?>" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <?= csrf_field() ?>
        <input type="hidden" name="part" value="apprentice">
        <div class="border-b border-slate-100 p-4">
            <h2 class="text-sm font-semibold text-slate-700"><?= e(__('sections.s3c.author')) ?> — <?= e(__('sections.s3c_fields.context')) ?> / <?= e(__('sections.s3c_fields.problematic')) ?></h2>
        </div>
        <?php foreach ($ccps as $ccp): ?>
            <?php $r = $row($ccp); ?>
            <div class="grid grid-cols-1 gap-4 border-b border-slate-100 p-4 last:border-0 sm:grid-cols-2">
                <label class="block text-xs text-slate-500">CCP <?= $ccp ?> — <?= e(__('sections.s3c_fields.context')) ?>
                    <textarea name="dossier[<?= $ccp ?>][context_text]" rows="4" class="<?= $inputCls ?>" <?= $canEditApprentice ? '' : 'disabled' ?>><?= e((string) ($r['context_text'] ?? '')) ?></textarea>
                </label>
                <label class="block text-xs text-slate-500">CCP <?= $ccp ?> — <?= e(__('sections.s3c_fields.problematic')) ?>
                    <span class="mt-0.5 block text-[11px] italic text-slate-400"><?= e(__('sections.s3c_fields.problematic_template')) ?></span>
                    <textarea name="dossier[<?= $ccp ?>][problematic_text]" rows="4" class="<?= $inputCls ?>" <?= $canEditApprentice ? '' : 'disabled' ?>><?= e((string) ($r['problematic_text'] ?? '')) ?></textarea>
                </label>
            </div>
        <?php endforeach; ?>
        <?php if ($canEditApprentice): ?>
            <div class="p-4"><button type="submit" class="<?= form_button_class() ?>"><?= e(__('livret.save')) ?></button></div>
        <?php endif; ?>
    </form>

    <form method="post" action="<?= e(url('/livrets/' . $livret['id'] . '/s3c')) ?>" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <?= csrf_field() ?>
        <input type="hidden" name="part" value="tutor">
        <div class="border-b border-slate-100 p-4">
            <h2 class="text-sm font-semibold text-slate-700"><?= e(__('sections.s3c_fields.tutor_opinion')) ?></h2>
        </div>
        <?php foreach ($ccps as $ccp): ?>
            <?php $r = $row($ccp); ?>
            <div class="grid grid-cols-1 gap-4 border-b border-slate-100 p-4 last:border-0 sm:grid-cols-[220px,1fr]">
                <div>
                    <p class="mb-1 text-xs text-slate-500">CCP <?= $ccp ?> — <?= e(__('sections.s3c_fields.tutor_opinion')) ?></p>
                    <div class="flex gap-2">
                        <?php foreach (['favorable', 'a_ajuster', 'defavorable'] as $opinion): ?>
                            <label class="radio-pill">
                                <input type="radio" name="dossier[<?= $ccp ?>][tutor_opinion]" value="<?= $opinion ?>" <?= ($r['tutor_opinion'] ?? null) === $opinion ? 'checked' : '' ?> <?= $canEditTutor ? '' : 'disabled' ?>>
                                <span><?= e(__('sections.s3c_fields.opinions.' . $opinion)) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <label class="block text-xs text-slate-500"><?= e(__('sections.s3c_fields.remarks')) ?>
                    <textarea name="dossier[<?= $ccp ?>][tutor_remarks]" rows="2" class="<?= $inputCls ?>" <?= $canEditTutor ? '' : 'disabled' ?>><?= e((string) ($r['tutor_remarks'] ?? '')) ?></textarea>
                </label>
            </div>
        <?php endforeach; ?>
        <?php if ($canEditTutor): ?>
            <div class="p-4"><button type="submit" class="<?= form_button_class() ?>"><?= e(__('livret.save')) ?></button></div>
        <?php endif; ?>
    </form>

    <form method="post" action="<?= e(url('/livrets/' . $livret['id'] . '/s3c')) ?>" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <?= csrf_field() ?>
        <input type="hidden" name="part" value="trainer">
        <div class="border-b border-slate-100 p-4">
            <h2 class="text-sm font-semibold text-slate-700"><?= e(__('sections.s3c_fields.trainer_opinion')) ?></h2>
        </div>
        <?php foreach ($ccps as $ccp): ?>
            <?php $r = $row($ccp); ?>
            <div class="grid grid-cols-1 gap-4 border-b border-slate-100 p-4 last:border-0 sm:grid-cols-[220px,1fr]">
                <div>
                    <p class="mb-1 text-xs text-slate-500">CCP <?= $ccp ?> — <?= e(__('sections.s3c_fields.trainer_opinion')) ?></p>
                    <div class="flex gap-2">
                        <?php foreach (['favorable', 'a_ajuster', 'defavorable'] as $opinion): ?>
                            <label class="radio-pill">
                                <input type="radio" name="dossier[<?= $ccp ?>][trainer_opinion]" value="<?= $opinion ?>" <?= ($r['trainer_opinion'] ?? null) === $opinion ? 'checked' : '' ?> <?= $canEditTrainer ? '' : 'disabled' ?>>
                                <span><?= e(__('sections.s3c_fields.opinions.' . $opinion)) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <label class="block text-xs text-slate-500"><?= e(__('sections.s3c_fields.remarks')) ?>
                    <textarea name="dossier[<?= $ccp ?>][trainer_remarks]" rows="2" class="<?= $inputCls ?>" <?= $canEditTrainer ? '' : 'disabled' ?>><?= e((string) ($r['trainer_remarks'] ?? '')) ?></textarea>
                </label>
            </div>
        <?php endforeach; ?>
        <?php if ($canEditTrainer): ?>
            <div class="p-4"><button type="submit" class="<?= form_button_class() ?>"><?= e(__('livret.save')) ?></button></div>
        <?php endif; ?>
    </form>
</div>
