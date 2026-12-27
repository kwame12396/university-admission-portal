<?php use App\Domain\Score; ?>
<h1>Programmes</h1>
<p>A minimum score marks applicants who are below it, but never rejects anyone. Once the seats are full, no more applicants can be accepted. Leave either one empty if it does not apply.</p>
<?php foreach ($groups as $faculty => $programmes): ?>
<details<?= $faculty === $openFaculty ? ' open' : '' ?>><summary><?= e($faculty) ?> (<?= count($programmes) ?>)</summary>
    <div class="table-wrap"><?php foreach ($programmes as $p): $id = $p['id']; ?>
        <?= $form->open("/admin/programmes/{$id}", false, 'programme') ?>
            <strong><?= e($p['name']) ?><?php if ((int) $p['accepted'] > 0): ?> <span class="muted"><?= e($p['accepted']) ?> accepted</span><?php endif ?></strong>
            <span><label for="min-<?= e($id) ?>">Minimum score</label><input id="min-<?= e($id) ?>" name="min_points" type="number" min="0" max="<?= Score::MAX ?>" value="<?= e($p['min_points']) ?>"></span>
            <span><label for="seats-<?= e($id) ?>">Seats</label><input id="seats-<?= e($id) ?>" name="seats" type="number" min="0" max="5000" value="<?= e($p['seats']) ?>"></span>
            <label class="check"><input type="checkbox" name="is_open" value="1"<?= $p['is_open'] ? ' checked' : '' ?>> Open</label>
            <button class="button-quiet">Save<span class="hidden-text"> <?= e($p['name']) ?></span></button>
        </form>
    <?php endforeach ?></div>
</details>
<?php endforeach ?>
