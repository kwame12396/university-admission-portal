<h1>Sign in</h1>
<?= $form->open('/sign-in') ?>
    <?= $form->input('email', 'Email', 'email', '', '', ['autocomplete' => 'username', 'required' => 'required']) ?>
    <?= $form->input('password', 'Password', 'password', '', '', ['autocomplete' => 'current-password', 'required' => 'required']) ?>
    <button>Sign in</button>
</form>
<p class="after"><a href="<?= e(url('/forgot-password')) ?>">Reset a forgotten password</a></p>
<p>New here? <a href="<?= e(url('/register')) ?>">Create an account</a></p>
