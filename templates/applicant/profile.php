<h1>Personal details</h1>
<p>Only administrators reviewing your application can see these.<?php if ($fixed): ?> You can still update your phone number and address. The rest was submitted with your application, so ask for it to be returned if something is wrong.<?php endif ?></p>
<?= $form->summary() ?>
<?php if ($fixed): ?><dl class="facts"><div><dt>National ID or passport number</dt><dd><?= e($profile['id_number'] ?? '') ?></dd></div><div><dt>Date of birth</dt><dd><?= e(show_date($profile['date_of_birth'] ?? null)) ?></dd></div><div><dt>Nationality</dt><dd><?= e($profile['nationality'] ?? '') ?></dd></div></dl><?php endif ?>
<?= $form->open('/profile') ?>
    <?php if (!$fixed): ?>
    <?= $form->input('id_number', 'National ID or passport number', 'text', $profile['id_number'] ?? '') ?>
    <div class="form-row"><?= $form->input('date_of_birth', 'Date of birth', 'date', $profile['date_of_birth'] ?? '', '', ['autocomplete' => 'bday']) ?><?= $form->input('nationality', 'Nationality', 'text', $profile['nationality'] ?? '') ?></div>
    <?php endif ?>
    <?= $form->input('phone', 'Phone number', 'tel', $profile['phone'] ?? '', '', ['autocomplete' => 'tel']) ?>
    <?= $form->textarea('address', 'Postal address', $profile['address'] ?? '', '', 3) ?>
    <button>Save details</button>
</form>
