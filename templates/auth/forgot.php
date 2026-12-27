<h1>Reset your password</h1>
<p>Enter the email you registered with. We will send you a link to choose a new password.</p>
<?= $form->open('/forgot-password') ?>
    <?= $form->input('email', 'Email', 'email', '', '', ['autocomplete' => 'username', 'required' => 'required']) ?>
    <button>Send reset link</button>
</form>
