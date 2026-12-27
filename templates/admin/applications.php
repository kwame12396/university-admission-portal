<?php use App\Domain\{Score, Status}; use App\Services\Applications; $query = ['q' => $filter['q'], 'status' => $filter['status'], 'programme' => $filter['programme'] ?: '']; ?>
<h1>Applications</h1>
<form class="filters" method="get" action="<?= e(url('/admin/applications')) ?>">
    <div class="field"><label for="q">Name or email</label><input id="q" name="q" type="search" value="<?= e($filter['q']) ?>"></div>
    <div class="field"><label for="status">Status</label><select id="status" name="status"><option value="">Any status</option><?php foreach (array_diff_key(Status::LABELS, ['draft' => 1]) as $value => $label): ?><option value="<?= e($value) ?>"<?= $value === $filter['status'] ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach ?></select></div>
    <div class="field"><label for="programme">Programme</label><?= $this->partial('_programme_select', ['name' => 'programme', 'groups' => $groups, 'current' => $filter['programme'], 'empty' => 'Any programme']) ?></div>
    <button>Search</button>
    <a class="button button-quiet" href="<?= e(url('/admin/applications/export') . '?' . http_build_query($query)) ?>">Download these (CSV)</a>
</form>
<p class="muted"><?= e($total) ?> <?= $total === 1 ? 'application' : 'applications' ?></p>
<?php if ($rows !== []): ?>
<div class="table-wrap"><table><thead><tr><th>Applicant</th><th>Programme</th><th>Qualification</th><th class="number">Score</th><th>Status</th><th>Submitted</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr><td><a href="<?= e(url("/admin/applications/{$r['id']}")) ?>"><?= e($r['full_name']) ?></a><br><span class="muted"><?= e(Applications::reference($r['id'])) ?></span></td><td><?= e($r['programme']) ?></td><td><?= e($r['qualification']) ?></td><td class="number"><?= e($r['score']) ?></td><td><span class="state state-<?= e($r['status']) ?>"><?= e(Status::LABELS[$r['status']]) ?></span></td><td><?= e(show_date($r['submitted_at'])) ?></td></tr><?php endforeach ?>
</tbody></table></div>
<?php endif ?>
<?php if ($pages > 1): ?><nav class="pager" aria-label="Pages"><?php if ($page > 1): ?><a href="<?= e(url('/admin/applications') . '?' . http_build_query($query + ['page' => $page - 1])) ?>">Previous</a><?php endif ?><span>Page <?= e($page) ?> of <?= e($pages) ?></span><?php if ($page < $pages): ?><a href="<?= e(url('/admin/applications') . '?' . http_build_query($query + ['page' => $page + 1])) ?>">Next</a><?php endif ?></nav><?php endif ?>
