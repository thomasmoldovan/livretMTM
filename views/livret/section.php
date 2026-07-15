<?php
/**
 * Section placeholder — confirms access + authorship ahead of the real forms
 * (Phase 4).
 *
 * @var array<string, mixed> $livret
 * @var string $key
 */
?>
<section class="mx-auto max-w-3xl">
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 p-6">
            <p class="text-xs uppercase tracking-wide text-slate-400">
                <?= e(trim($livret['apprentice_first'] . ' ' . $livret['apprentice_last'])) ?>
            </p>
            <h1 class="mt-1 text-xl font-bold text-navy"><?= e(__('sections.' . $key . '.title')) ?></h1>
            <p class="mt-1 text-sm text-slate-500"><?= e(__('livret.author')) ?> — <?= e(__('sections.' . $key . '.author')) ?></p>
        </div>

        <div class="p-6">
            <p class="text-sm text-slate-500"><?= e(__('livret.section_not_ready')) ?></p>
        </div>
    </div>

    <a href="<?= e(url('/livrets/' . $livret['id'])) ?>" class="mt-4 inline-block text-sm text-slate-500 hover:underline">&larr; <?= e(__('livret.back_to_livret')) ?></a>
</section>
