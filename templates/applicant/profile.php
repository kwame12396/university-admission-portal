<h1>Personal details</h1>
<p>Only administrators reviewing your application can see these. Contact details can be updated after you submit.</p>
<?= $form->summary() ?>
<?= $form->open('/profile') ?>
    <?= $form->input('id_number', 'National ID or passport number', 'text', $profile['id_number'] ?? '') ?>
    <div class="form-row"><?= $form->input('date_of_birth', 'Date of birth', 'date', $profile['date_of_birth'] ?? '', '', ['autocomplete' => 'bday']) ?><?= $form->input('nationality', 'Nationality', 'text', $profile['nationality'] ?? '') ?></div>
    <?= $form->input('phone', 'Phone number', 'tel', $profile['phone'] ?? '', '', ['autocomplete' => 'tel']) ?>
    <?= $form->textarea('address', 'Postal address', $profile['address'] ?? '', '', 3) ?>
    <button>Save details</button>
</form>
