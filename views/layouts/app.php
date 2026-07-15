<?php /** @var string $content  Rendered page body (provided by View::render). */ ?>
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
<body class="flex min-h-full flex-col bg-slate-50 text-slate-800 antialiased">

    <header class="bg-navy text-white shadow-sm">
        <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-3">
            <a href="<?= e(url('/')) ?>" class="flex items-center gap-3">
                <span class="grid h-10 w-10 place-items-center rounded-lg bg-white/10 font-bold tracking-tight ring-1 ring-white/20">
                    ICFa
                </span>
                <div class="leading-tight">
                    <p class="font-semibold"><?= e(config('app.name')) ?></p>
                    <p class="text-xs text-icf-pale">ICF Atlantique Formation — Saint-Nazaire</p>
                </div>
            </a>
            <nav class="ml-auto flex items-center gap-3 text-sm">
                <?php if (is_logged_in()): $navUser = current_user(); ?>
                    <a href="<?= e(url('/dashboard')) ?>" class="rounded-md px-2 py-1.5 text-icf-pale transition hover:bg-white/10 hover:text-white"><?= e(__('nav.dashboard')) ?></a>
                    <?php if (user_has_role('admin')): ?>
                        <a href="<?= e(url('/admin/users')) ?>" class="rounded-md px-2 py-1.5 text-icf-pale transition hover:bg-white/10 hover:text-white"><?= e(__('admin.users.title')) ?></a>
                        <a href="<?= e(url('/admin/promotions')) ?>" class="rounded-md px-2 py-1.5 text-icf-pale transition hover:bg-white/10 hover:text-white"><?= e(__('admin.promotions.title')) ?></a>
                        <a href="<?= e(url('/admin/livrets')) ?>" class="rounded-md px-2 py-1.5 text-icf-pale transition hover:bg-white/10 hover:text-white"><?= e(__('admin.livrets.title')) ?></a>
                    <?php endif; ?>
                    <div class="user-menu relative">
                        <button type="button" class="user-menu-trigger flex items-center gap-2 rounded-md px-2 py-1.5 text-icf-pale transition hover:bg-white/10 hover:text-white" aria-haspopup="true" aria-expanded="false">
                            <span class="hidden sm:inline"><?= e(trim($navUser['first_name'] . ' ' . $navUser['last_name'])) ?></span>
                            <span class="rounded-full bg-white/10 px-2 py-0.5 text-xs text-white ring-1 ring-white/20"><?= e(__('roles.' . $navUser['role'])) ?></span>
                            <i class="bi bi-chevron-down text-xs" aria-hidden="true"></i>
                        </button>
                        <div class="user-menu-panel absolute right-0 top-full z-20 mt-2 hidden w-44 overflow-hidden rounded-lg border border-slate-200 bg-white text-slate-700 shadow-lg">
                            <form method="post" action="<?= e(url('/logout')) ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="block w-full px-3 py-2 text-left text-sm hover:bg-slate-50">
                                    <?= e(__('nav.logout')) ?>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="<?= e(url('/login')) ?>" class="rounded-md px-3 py-1.5 text-icf-pale transition hover:bg-white/10 hover:text-white">
                        <?= e(__('nav.login')) ?>
                    </a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="flex-1">
        <div class="mx-auto max-w-6xl px-4 py-8">
            <?= partial('partials/flash') ?>
            <?= $content ?? '' ?>
        </div>
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto max-w-6xl px-4 py-4 text-xs text-slate-500">
            <p class="font-medium text-slate-600"><?= e(__('footer.org')) ?></p>
            <p class="mt-0.5"><?= e(__('footer.legal')) ?></p>
        </div>
    </footer>

    <script src="<?= e(asset('js/jquery.min.js')) ?>"></script>
    <script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
