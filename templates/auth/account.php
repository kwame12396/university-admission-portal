<h1>Your account</h1>
<p>You sign in with <strong><?= e($user->email) ?></strong>.</p>
<h2>Change your password</h2>
<?= $form->open('/account') ?>
    <?= $form->input('current_password', 'Current password', 'password', '', '', ['autocomplete' => 'current-password', 'required' => 'required']) ?>
    <?= $form->input('password', 'New password', 'password', '', 'At least 10 characters. A short phrase works well.', ['autocomplete' => 'new-password', 'required' => 'required']) ?>
    <?= $form->input('password_confirm', 'New password again', 'password', '', '', ['autocomplete' => 'new-password', 'required' => 'required']) ?>
    <button>Change password</button>
</form>
