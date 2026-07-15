<?php

/**
 * A small "i" info icon with a CSS-only tooltip bubble (no JS).
 * Rendered by the info_icon() helper, which also honours the current user's
 * show_tooltips preference.
 *
 * @var string $text  Tooltip content (already translated by the caller).
 */
?>
<span class="tooltip-icon group" tabindex="0">
    <i class="bi bi-info-circle" aria-hidden="true"></i>
    <span class="tooltip-bubble" role="tooltip"><?= e($text) ?></span>
</span>
