<h1>Programmes</h1>
<p>These are open for applications now.</p>
<div class="catalogue">
<?php foreach ($groups as $faculty => $programmes): ?><section><h2><?= e($faculty) ?></h2><ul><?php foreach ($programmes as $name): ?><li><?= e($name) ?></li><?php endforeach ?></ul></section><?php endforeach ?>
</div>
