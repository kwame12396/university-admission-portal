<?php
use App\Domain\Qualification;
use App\Services\Applications;
$type = (string) $application['qualification'];
$clean = Applications::readResults($type, $rows)['results'];
?>
<?= $this->partial('_steps', ['step' => '/application/results']) ?>
<h1>Your <?= $type === 'Other' ? e($application['qualification_name']) : e($type) ?> results</h1>
<p>Enter at least <?= Applications::MIN_RESULTS ?> subjects. Only your six best count towards the score, so it never hurts to add more.</p>
<?= $form->summary() ?>
<div class="results-layout">
<?= $form->open('/application/results', false, 'form results-form') ?>
    <table class="results"><thead><tr><th>Subject</th><th>Grade</th></tr></thead><tbody>
    <?php for ($i = 0; $i < Applications::MAX_RESULTS; $i++): $row = is_array($rows[$i] ?? null) ? $rows[$i] : []; ?>
        <tr>
            <td><select id="subject-<?= $i ?>" name="results[<?= $i ?>][subject]" aria-label="Subject <?= $i + 1 ?>"<?= isset($errors["subject-{$i}"]) ? ' aria-invalid="true"' : '' ?>><option value="">Choose a subject</option><?php foreach (Qualification::subjects($type) as $subject): ?><option<?= $subject === ($row['subject'] ?? '') ? ' selected' : '' ?>><?= e($subject) ?></option><?php endforeach ?></select></td>
            <td><select id="grade-<?= $i ?>" name="results[<?= $i ?>][grade]" aria-label="Grade for subject <?= $i + 1 ?>"<?= isset($errors["grade-{$i}"]) ? ' aria-invalid="true"' : '' ?>><option value="">Grade</option><?php foreach (Qualification::grades($type) as $grade => $points): ?><option value="<?= e($grade) ?>" data-points="<?= $points ?>"<?= (string) $grade === (string) ($row['grade'] ?? '') ? ' selected' : '' ?>><?= e($grade) ?></option><?php endforeach ?></select></td>
        </tr>
    <?php endfor ?>
    </tbody></table>
    <button>Save and continue</button>
</form>
<aside><?= $this->partial('_grid', ['results' => $clean]) ?>
    <details><summary>How grades become points</summary><table class="key"><tr><th>Grade</th><th>Points</th></tr><?php foreach (Qualification::grades($type) as $grade => $points): ?><tr><td><?= e($grade) ?></td><td><?= $points ?></td></tr><?php endforeach ?></table></details></aside>
</div>
