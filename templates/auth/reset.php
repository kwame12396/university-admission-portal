<h1>Choose a new password</h1>
<?php if (!$valid): ?>
    <p>This link has expired or has already been used.</p>
    <p><a class="button" href="<?= e(url('/forgot-password')) ?>">Get a new link</a></p>
<?php else: ?>
    <?= $form->open('/reset-password') ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <?= $form->input('password', 'New password', 'password', '', 'At least 10 characters. A short phrase works well.', ['autocomplete' => 'new-password', 'required' => 'required']) ?>
        <?= $form->input('password_confirm', 'New password again', 'password', '', '', ['autocomplete' => 'new-password', 'required' => 'required']) ?>
        <button>Save password</button>
    </form>
<?php endif ?>
