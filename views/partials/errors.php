<?php

/**
 * Renders a flat list of validation error strings, if any.
 *
 * @var string[] $errors
 */
?>
<?php if (!empty($errors)): ?>
    <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <ul class="list-inside list-disc space-y-0.5">
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
