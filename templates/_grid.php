<?php
/* Six columns, one for each result that counts, and eight blocks high. A full grid is 48 points. */
use App\Domain\Score;
$counted = Score::counted($results);
$total = Score::total($results);
?>
<figure class="score" data-score>
    <div class="score-grid" aria-hidden="true">
        <?php for ($i = 0; $i < Score::SUBJECTS; $i++): $r = $counted[$i] ?? null; ?>
            <div class="score-column"><div class="score-blocks"><?php for ($b = Score::BEST; $b >= 1; $b--): ?><i<?= $r !== null && $b <= $r['points'] ? ' class="on"' : '' ?>></i><?php endfor ?></div>
                <b><?= e($r['grade'] ?? '') ?></b><span><?= e($r['subject'] ?? '') ?></span></div>
        <?php endfor ?>
    </div>
    <figcaption aria-live="polite"><strong><?= e($total) ?></strong> of <?= Score::MAX ?> points<?= ($caption ?? '') !== '' ? '. ' . e($caption) : '' ?></figcaption>
</figure>
