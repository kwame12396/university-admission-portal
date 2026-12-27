<select id="<?= e($name) ?>" name="<?= e($name) ?>"<?= ($error ?? '') !== '' ? ' aria-invalid="true" aria-describedby="' . e($name) . '-error"' : '' ?>>
    <option value=""><?= e($empty) ?></option>
    <?php foreach ($groups as $faculty => $programmes): ?><optgroup label="<?= e($faculty) ?>"><?php foreach ($programmes as $id => $label): ?><option value="<?= e($id) ?>"<?= (string) $id === (string) $current ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach ?></optgroup><?php endforeach ?>
</select>
