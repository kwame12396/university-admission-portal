<?php use App\Domain\{DocumentType, Score, Status}; use App\Services\Applications; $a = $application; $next = Status::next($a['status']); $score = Score::total($results); ?>
<p class="muted"><?= e(Applications::reference($a['id'])) ?></p>
<h1><?= e($a['full_name']) ?></h1>
<p><span class="state state-<?= e($a['status']) ?>"><?= e(Status::LABELS[$a['status']]) ?></span> <?= e($a['programme']) ?>, <?= e($a['faculty']) ?></p>
<div class="results-layout">
<section>
    <h2>Score</h2>
    <?= $this->partial('_grid', ['results' => $results]) ?>
    <p>Position <?= e($position) ?> of <?= e($rankedTotal) ?> <a href="<?= e(url('/admin/ranking') . '?programme=' . $a['programme_id']) ?>">in the ranking</a>.<?php if ($a['min_points'] !== null): ?> The minimum for this programme is <?= e($a['min_points']) ?>, so this applicant <?= $score >= (int) $a['min_points'] ? 'meets it' : '<strong>is below it</strong>' ?>.<?php endif ?></p>
    <h2><?= e($a['qualification'] === 'Other' ? $a['qualification_name'] : $a['qualification']) ?> results</h2>
    <table class="key"><tr><th>Subject</th><th>Grade</th><th>Points</th></tr><?php foreach ($results as $i => $r): ?><tr<?= $i >= Score::SUBJECTS ? ' class="muted"' : '' ?>><td><?= e($r['subject']) ?></td><td><?= e($r['grade']) ?></td><td><?= e($r['points']) ?><?= $i >= Score::SUBJECTS ? ' (not counted)' : '' ?></td></tr><?php endforeach ?></table>
    <h2>Documents</h2>
    <ul><?php foreach ($documents as $d): ?><li><a href="<?= e(url("/documents/{$d['id']}")) ?>"><?= e($d['original_name']) ?></a>, <?= e(DocumentType::labels($a['qualification'])[$d['type']]) ?></li><?php endforeach ?></ul>
    <h2>Personal details</h2>
    <dl class="facts">
        <div><dt>Email</dt><dd><?= e($a['email']) ?></dd></div><div><dt>Phone</dt><dd><?= e($a['phone']) ?></dd></div><div><dt>Date of birth</dt><dd><?= e(show_date($a['date_of_birth'])) ?></dd></div>
        <div><dt>Nationality</dt><dd><?= e($a['nationality']) ?></dd></div><div><dt>ID or passport</dt><dd><?= e($a['id_number']) ?></dd></div><div><dt>Address</dt><dd class="prose"><?= e($a['address']) ?></dd></div>
    </dl>
</section>
<aside>
    <h2>Decision</h2>
    <?= $form->summary() ?>
    <?= $form->open("/admin/applications/{$a['id']}/status") ?>
        <input type="hidden" name="version" value="<?= e($history[0]['id'] ?? 0) ?>">
        <?= $form->textarea('message', 'Message to the applicant', '', 'Needed when you return it for corrections, optional otherwise.') ?>
        <div class="actions"><?php foreach ($next as $to => $label): ?><button name="to" value="<?= e($to) ?>"<?= in_array($to, ['review', 'accepted'], true) ? '' : ' class="button-quiet"' ?><?= in_array($to, ['accepted', 'rejected'], true) ? ' data-confirm="' . e($label) . ' this application and email the applicant?"' : ($to === 'draft' ? ' data-confirm="Return this application? You cannot open it again until the applicant submits it."' : '') ?>><?= e($label) ?></button><?php endforeach ?></div>
    </form>
    <h2>History</h2>
    <ol class="timeline"><?php foreach ($history as $h): ?><li><strong><?= e($h['status'] === 'draft' ? 'Returned for corrections' : ($h['status'] === 'pending' ? 'Submitted' : Status::LABELS[$h['status']])) ?></strong> <span class="muted"><?= e(show_date($h['created_at'], 'j M Y, H:i')) ?>, <?= e($h['changed_by_name'] ?? 'Unknown') ?></span><?php if ($h['message'] !== ''): ?><p class="prose"><?= e($h['message']) ?></p><?php endif ?></li><?php endforeach ?></ol>
</aside>
</div>
