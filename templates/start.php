<?php $example = [['subject' => 'Mathematics', 'grade' => 'A*', 'points' => 8], ['subject' => 'Physics', 'grade' => 'A', 'points' => 7], ['subject' => 'Computer Studies', 'grade' => 'A', 'points' => 7], ['subject' => 'English Language', 'grade' => 'B', 'points' => 6], ['subject' => 'Chemistry', 'grade' => 'C', 'points' => 5], ['subject' => 'Setswana', 'grade' => 'C', 'points' => 5]]; ?>
<section class="hero">
    <div>
        <h1>Your six best subjects make your score</h1>
        <p class="lead">Choose from <?= e($open) ?> programmes, enter your results and see your score as you type. Save your application and come back to it at any time.</p>
        <div class="actions"><?php if ($user === null): ?><a class="button" href="<?= e(url('/register')) ?>">Start an application</a><?php else: ?><a class="button" href="<?= e(url('/home')) ?>">Continue</a><?php endif ?><a class="button button-quiet" href="<?= e(url('/programmes')) ?>">See the programmes</a></div>
    </div>
    <?= $this->partial('_grid', ['results' => $example, 'caption' => 'An example with BGCSE results']) ?>
</section>
<section class="columns">
    <div><h2>What you need</h2><ul><li>Your results: at least five subjects, from BGCSE, IGCSE, IB, Matric or another qualification</li><li>Your national ID or passport, scanned or photographed</li><li>Your certificate</li></ul></div>
    <div><h2>After you submit</h2><p>An administrator reviews your application. You get an email whenever its status changes. If something needs correcting, it is sent back to you with a message.</p></div>
</section>
