<?php
/** @var string $status */
$statusStyles = [
    'draft'       => 'bg-slate-100 text-slate-600',
    'in_progress' => 'bg-sky-100 text-sky-700',
    'completed'   => 'bg-emerald-100 text-emerald-700',
    'archived'    => 'bg-slate-200 text-slate-500',
];
?>
<span class="rounded-full px-2 py-0.5 text-xs font-semibold <?= e($statusStyles[$status] ?? '') ?>">
    <?= e(__('admin.livrets.status_' . $status)) ?>
</span>
