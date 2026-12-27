<?php use App\Domain\Status; ?>
<h1>Overview</h1>
<ul class="counts"><?php foreach (['pending', 'review', 'accepted', 'rejected'] as $s): ?><li><a href="<?= e(url('/admin/applications') . '?status=' . $s) ?>"><b><?= e($counts[$s] ?? 0) ?></b> <?= e(Status::LABELS[$s]) ?></a></li><?php endforeach ?></ul>
<h2>Programmes waiting for decisions</h2>
<?php if ($programmes === []): ?><p class="empty">No applications are waiting for a decision.</p><?php else: ?>
<div class="table-wrap"><table><thead><tr><th>Programme</th><th class="number">Undecided</th><th class="number">Accepted</th><th class="number">Seats</th><th class="number">All applications</th></tr></thead><tbody>
    <?php foreach ($programmes as $p): ?><tr><td><a href="<?= e(url('/admin/ranking') . '?programme=' . $p['id']) ?>"><?= e($p['name']) ?></a></td><td class="number"><?= e($p['undecided']) ?></td><td class="number"><?= e($p['accepted']) ?></td><td class="number"><?= e($p['seats'] ?? 'Not set') ?></td><td class="number"><?= e($p['total']) ?></td></tr><?php endforeach ?>
</tbody></table></div>
<?php endif ?>
