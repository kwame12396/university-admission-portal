<?php use App\Domain\Qualification; ?>
<?= $this->partial('_steps', ['step' => '/application']) ?>
<h1>Programme and qualification</h1>
<?= $form->summary() ?>
<?= $form->open('/application') ?>
    <div class="field"><label for="programme_id">Programme</label>
        <?= $this->partial('_programme_select', ['name' => 'programme_id', 'groups' => $groups, 'current' => is_string($old['programme_id'] ?? null) ? $old['programme_id'] : ($application['programme_id'] ?? ''), 'empty' => 'Choose a programme', 'error' => $errors['programme_id'] ?? '']) ?>
        <?php if (isset($errors['programme_id'])): ?><p class="field-error" id="programme_id-error"><?= e($errors['programme_id']) ?></p><?php endif ?></div>
    <?= $form->select('qualification', 'School qualification', Qualification::LABELS, $application['qualification'] ?? '', $application === null ? '' : 'Changing this clears your results, and you will need to upload the matching certificate.') ?>
    <?= $form->input('qualification_name', 'Name of the qualification', 'text', $application['qualification_name'] ?? '', 'Only needed if you chose another qualification.') ?>
    <button>Save and continue</button>
</form>
