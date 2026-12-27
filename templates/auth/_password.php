<?= $form->input('password', 'Password', 'password', '', 'At least 10 characters. A short phrase works well.', ['autocomplete' => 'new-password', 'required' => 'required']) ?>
<?= $form->input('password_confirm', 'Password again', 'password', '', '', ['autocomplete' => 'new-password', 'required' => 'required']) ?>
