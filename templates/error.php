<h1><?= $status === 404 ? 'Page not found' : ($status === 403 ? 'No access' : 'That did not work') ?></h1>
<p><?= e($message) ?></p>
<p><a class="button" href="<?= e(url('/')) ?>">Go to the start page</a></p>
