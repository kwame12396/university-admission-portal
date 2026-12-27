<?php use App\Domain\DocumentType; $labels = DocumentType::labels((string) $application['qualification']); ?>
<?= $this->partial('_steps', ['step' => '/application/submit']) ?>
<h1>Check and submit</h1>
<?php if ($missing !== []): ?>
    <h2>Still to do</h2><ol class="todo"><?php foreach ($missing as $m): ?><li><a href="<?= e(url($m['link'])) ?>"><?= e($m['text']) ?></a></li><?php endforeach ?></ol>
<?php endif ?>
<h2>Programme</h2><p><?= e($application['programme']) ?>, <?= e($application['faculty']) ?></p>
<?php if ($results !== []): ?>
<h2>Results</h2><?= $this->partial('_grid', ['results' => $results]) ?>
<table class="key"><tr><th>Subject</th><th>Grade</th></tr><?php foreach ($results as $r): ?><tr><td><?= e($r['subject']) ?></td><td><?= e($r['grade']) ?></td></tr><?php endforeach ?></table>
<?php endif ?>
<?php if ($documents !== []): ?><h2>Documents</h2><ul><?php foreach ($documents as $d): ?><li><?= e($labels[$d['type']]) ?>: <?= e($d['original_name']) ?></li><?php endforeach ?></ul><?php endif ?>
<?php if ($missing === []): ?>
    <h2>Submit</h2><p>After this you cannot change your programme, results or documents unless an administrator returns the application to you.</p>
    <?= $form->button('/application/submit', 'Submit application', 'button', 'Submit your application now?') ?>
<?php endif ?>
