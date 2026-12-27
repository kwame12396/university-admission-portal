<h1>Confirm your email address</h1>
<p>This finishes creating your account.</p>
<?= $form->open('/confirm-email') ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <button>Confirm email address</button>
</form>
