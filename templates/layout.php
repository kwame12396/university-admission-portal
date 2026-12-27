<?php
/** @var string $content @var string $title @var App\Domain\User|null $user @var array{type:string,message:string}|null $flash @var App\Core\Form $form */
$menu = match (true) {
    $user === null => ['/programmes' => 'Programmes', '/sign-in' => 'Sign in', '/register' => 'Create an account'],
    $user->isAdmin() => ['/admin' => 'Overview', '/admin/applications' => 'Applications', '/admin/ranking' => 'Ranking', '/admin/programmes' => 'Programmes', '/account' => 'Account'],
    default => ['/overview' => 'Your application', '/profile' => 'Personal details', '/programmes' => 'Programmes', '/account' => 'Account'],
};
$here = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | University Admission Portal</title>
    <link rel="icon" href="<?= e(url('/assets/icon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(url('/assets/app.css')) ?>">
    <script src="<?= e(url('/assets/app.js')) ?>" defer></script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="top">
    <div class="wrap top-row">
        <a class="brand" href="<?= e(url($user === null ? '/' : '/home')) ?>">University Admission Portal</a>
        <button class="menu-button" type="button" data-menu aria-expanded="false">Menu</button>
        <nav aria-label="Main">
            <?php foreach ($menu as $path => $label): ?><a href="<?= e(url($path)) ?>"<?= $here === url($path) ? ' aria-current="page"' : '' ?>><?= e($label) ?></a><?php endforeach ?>
            <?php if ($user !== null): ?><?= $form->button('/sign-out', 'Sign out', 'link-button') ?><?php endif ?>
        </nav>
    </div>
</header>
<main class="wrap" id="main">
    <?php if ($flash !== null): ?><div class="notice notice-<?= e($flash['type']) ?>" role="status"><p><?= e($flash['message']) ?></p></div><?php endif ?>
    <?= $content ?>
</main>
<footer class="wrap foot"><p>This is a student project with example programmes. It does not belong to any university and is not taking real applications.</p></footer>
</body>
</html>
