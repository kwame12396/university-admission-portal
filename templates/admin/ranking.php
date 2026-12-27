<?php use App\Domain\{Score, Status}; $scores = array_map(intval(...), array_column($rows, 'score')); ?>
<h1>Ranking</h1>
<p>Applicants are ordered by the total of their six best subjects. Equal scores share a position.</p>
<form class="filters" method="get" action="<?= e(url('/admin/ranking')) ?>">
    <div class="field"><label for="programme">Programme</label><?= $this->partial('_programme_select', ['name' => 'programme', 'groups' => $groups, 'current' => $programme['id'] ?? '', 'empty' => 'Choose a programme']) ?></div>
    <button>Show ranking</button>
</form>
<?php if ($programme === null || $rows === []): ?>
    <p class="empty"><?= $programme === null ? 'No applications have been submitted yet.' : 'Nobody has submitted an application for ' . e($programme['name']) . ' yet.' ?></p>
<?php else: ?>
<h2><?= e($programme['name']) ?></h2>
<p><?= count($rows) ?> <?= count($rows) === 1 ? 'applicant' : 'applicants' ?>, average score <?= e(round(array_sum($scores) / count($scores), 1)) ?>.<?php if ($programme['seats'] !== null): ?> <?= e($programme['seats']) ?> seats.<?php endif ?><?php if ($programme['min_points'] !== null): ?> Minimum score <?= e($programme['min_points']) ?>.<?php endif ?></p>
<div class="table-wrap"><table class="ranking"><thead><tr><th class="number">Position</th><th>Applicant</th><th>Qualification</th><th>Score of <?= Score::MAX ?></th><th>Status</th></tr></thead><tbody>
    <?php foreach ($rows as $r): $below = $programme['min_points'] !== null && (int) $r['score'] < (int) $programme['min_points']; ?>
    <tr><td class="number"><?= e($r['position']) ?></td><td><a href="<?= e(url("/admin/applications/{$r['id']}")) ?>"><?= e($r['full_name']) ?></a></td><td><?= e($r['qualification']) ?></td><td><span class="bar"><b><?= e($r['score']) ?></b><meter min="0" max="<?= Score::MAX ?>" value="<?= e($r['score']) ?>" aria-hidden="true"></meter></span><?= $below ? '<span class="muted">Below the minimum</span>' : '' ?></td><td><span class="state state-<?= e($r['status']) ?>"><?= e(Status::LABELS[$r['status']]) ?></span></td></tr>
    <?php endforeach ?>
</tbody></table></div>
<?php endif ?>
