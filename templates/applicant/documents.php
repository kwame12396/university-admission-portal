<?php use App\Domain\DocumentType; $labels = DocumentType::labels((string) $application['qualification']); $have = array_column($documents, 'type'); ?>
<?= $this->partial('_steps', ['step' => '/application/documents']) ?>
<h1>Your documents</h1>
<p>You need to upload your ID and your certificate. The others are optional.</p>
<ul class="checklist"><?php foreach (DocumentType::REQUIRED as $type): $done = in_array($type, $have, true); ?><li><span class="state state-<?= $done ? 'accepted' : 'pending' ?>"><?= $done ? 'Uploaded' : 'Needed' ?></span> <?= e($labels[$type]) ?></li><?php endforeach ?></ul>
<?php if ($documents !== []): ?>
<div class="table-wrap"><table><thead><tr><th>Document</th><th>File</th><th></th></tr></thead><tbody>
    <?php foreach ($documents as $d): ?><tr><td><?= e($labels[$d['type']]) ?></td><td><a href="<?= e(url("/documents/{$d['id']}")) ?>"><?= e($d['original_name']) ?></a></td><td><?= $form->button("/application/documents/{$d['id']}/remove", 'Remove', 'button button-quiet', "Remove {$d['original_name']}?") ?></td></tr><?php endforeach ?>
</tbody></table></div>
<?php endif ?>
<h2>Add a document</h2>
<?= $form->open('/application/documents', true) ?>
    <?= $form->select('type', 'What is it?', $labels) ?>
    <?= $form->input('document', 'File', 'file', '', 'PDF, JPG or PNG, up to 5 MB.', ['accept' => '.pdf,.jpg,.jpeg,.png']) ?>
    <button>Upload</button>
</form>
<p class="after"><a class="button button-quiet" href="<?= e(url('/application/submit')) ?>">Continue to check and submit</a></p>
