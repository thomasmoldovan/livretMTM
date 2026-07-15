<?php /** @var string $content  Rendered page body. */ ?>
<!doctype html>
<html lang="fr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= isset($title) ? e($title) . ' — ' : '' ?><?= e(config('app.name')) ?></title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='6' fill='%231F3864'/><text x='16' y='23' font-size='19' fill='white' text-anchor='middle' font-family='sans-serif' font-weight='700'>L</text></svg>">
    <link rel="stylesheet" href="<?= e(asset('css/bootstrap-icons.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="flex min-h-full items-center justify-center bg-slate-100 px-4 py-10">
    <div class="w-full max-w-sm">
        <div class="mb-6 flex flex-col items-center text-center">
            <span class="grid h-12 w-12 place-items-center rounded-xl bg-navy font-bold text-white ring-1 ring-white/10">
                ICFa
            </span>
            <p class="mt-3 text-lg font-semibold text-navy"><?= e(config('app.name')) ?></p>
            <p class="text-xs text-slate-500">ICF Atlantique Formation — Saint-Nazaire</p>
        </div>

        <?= partial('partials/flash') ?>
        <?= $content ?? '' ?>

        <p class="mt-6 text-center text-xs text-slate-400"><?= e(__('footer.org')) ?></p>
    </div>

    <script src="<?= e(asset('js/jquery.min.js')) ?>"></script>
    <script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
