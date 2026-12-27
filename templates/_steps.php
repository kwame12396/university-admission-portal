<ol class="steps" aria-label="Application steps">
    <?php foreach (['/application' => 'Programme', '/application/results' => 'Results', '/application/documents' => 'Documents', '/application/submit' => 'Check and submit'] as $path => $label): ?>
        <li<?= $path === $step ? ' class="step-now" aria-current="step"' : '' ?>><a href="<?= e(url($path)) ?>"><?= e($label) ?></a></li>
    <?php endforeach ?>
</ol>
