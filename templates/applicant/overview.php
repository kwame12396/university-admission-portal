<?php use App\Domain\{DocumentType, Status}; use App\Services\Applications; $status = $application['status'] ?? 'draft'; ?>
<?php if ($application === null): ?>
    <h1>Start your application</h1>
    <p>You can save it at any point and come back later. Nothing is sent until you submit it.</p>
    <ol class="todo"><?php foreach ($missing as $m): ?><li><a href="<?= e(url($m['link'])) ?>"><?= e($m['text']) ?></a></li><?php endforeach ?></ol>
<?php else: ?>
    <p class="muted"><?= e(Applications::reference($application['id'])) ?></p>
    <h1><?= e($application['programme']) ?></h1>
    <p><span class="state state-<?= e($status) ?>"><?= e(Status::LABELS[$status]) ?></span> <?= e($application['faculty']) ?></p>
    <?php if ($status === 'draft'): ?>
        <?php if ($history !== [] && $history[0]['status'] === 'draft'): ?><div class="reply"><p><strong>Returned for corrections</strong> on <?= e(show_date($history[0]['created_at'])) ?></p><p class="prose"><?= e($history[0]['message']) ?></p></div><?php endif ?>
        <?php if ($missing !== []): ?>
            <h2>Still to do</h2><ol class="todo"><?php foreach ($missing as $m): ?><li><a href="<?= e(url($m['link'])) ?>"><?= e($m['text']) ?></a></li><?php endforeach ?></ol>
        <?php else: ?><p>Everything is filled in. Check it once more, then submit it.</p><?php endif ?>
        <div class="actions"><a class="button" href="<?= e(url($missing === [] ? '/application/submit' : $missing[0]['link'])) ?>"><?= $missing === [] ? 'Check and submit' : 'Continue' ?></a><a class="button button-quiet" href="<?= e(url('/application')) ?>">Change programme</a></div>
    <?php endif ?>
    <?php if ($results !== []): ?><h2>Your score</h2><?= $this->partial('_grid', ['results' => $results]) ?><?php endif ?>
    <?php if ($status !== 'draft'): ?>
        <h2>Progress</h2>
        <ol class="timeline"><?php foreach ($history as $h): ?><li><strong><?= e($h['status'] === 'pending' ? 'Submitted' : ($h['status'] === 'draft' ? 'Returned for corrections' : Status::LABELS[$h['status']])) ?></strong> <span class="muted"><?= e(show_date($h['created_at'], 'j M Y, H:i')) ?></span><?php if ($h['message'] !== ''): ?><p class="prose"><?= e($h['message']) ?></p><?php endif ?></li><?php endforeach ?></ol>
    <?php endif ?>
    <?php if ($documents !== []): ?><h2>Your documents</h2><ul><?php foreach ($documents as $d): ?><li><a href="<?= e(url("/documents/{$d['id']}")) ?>"><?= e($d['original_name']) ?></a>, <?= e(DocumentType::labels($application['qualification'])[$d['type']]) ?></li><?php endforeach ?></ul><?php endif ?>
<?php endif ?>
