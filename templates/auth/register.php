<h1>Create an account</h1>
<?= $form->summary() ?>
<?= $form->open('/register') ?>
    <?= $form->input('full_name', 'Full name', 'text', '', 'As it appears on your ID.', ['autocomplete' => 'name']) ?>
    <?= $form->input('email', 'Email', 'email', '', 'News about your application is sent here.', ['autocomplete' => 'username']) ?>
    <?= $this->partial('auth/_password', ['form' => $form]) ?>
    <button>Create account</button>
</form>
