<?php
if (!defined('NPC_ADMIN')) {
    http_response_code(403);
    exit;
}
$data = results_load();
$accept = 'image/jpeg,image/png,image/webp,image/heic,image/heif';
$streamOptions = function (string $selected = '') {
    foreach (RESULT_STREAMS as $s) {
        echo '<option', $s === $selected ? ' selected' : '', '>', h($s), '</option>';
    }
};
?>
<section class="card">
    <h2>Batch year: <?= h($data['year']) ?></h2>
    <p class="muted small">Shown in the heading of the Achievements page.</p>
    <form method="post" action="./?view=results" class="row js-busy">
        <?= csrf_field() ?>
        <label>Year <input name="year" value="<?= h($data['year']) ?>" pattern="20[0-9]{2}-[0-9]{2}" placeholder="2026-27" required></label>
        <button class="btn" name="action" value="results_year">Save year only</button>
        <button class="btn btn--danger js-confirm-btn" name="action" value="results_new_batch" data-confirm="Start a new batch? All current toppers will be removed from the website. Achievers stay. You can undo this from History.">Start new batch (clear toppers)</button>
    </form>
</section>

<section class="card" id="toppers">
    <h2>Add a topper</h2>
    <form method="post" action="./?view=results" enctype="multipart/form-data" class="js-busy">
        <?= csrf_field() ?><input type="hidden" name="action" value="results_topper_save">
        <div class="row">
            <label class="grow">Student name <input name="name" maxlength="80" required></label>
            <label>Percentage <input name="percent" inputmode="decimal" placeholder="95.83" required></label>
            <label>Stream <select name="stream"><?php $streamOptions(); ?></select></label>
            <label class="grow">Photo <span class="muted">(passport style)</span> <input type="file" name="photo" accept="<?= $accept ?>" required></label>
        </div>
        <button class="btn btn--primary">Add &amp; publish</button>
    </form>
</section>

<?php foreach (RESULT_STREAMS as $stream): $rows = results_sorted($data['toppers'], $stream); ?>
    <div class="section-head">
        <h2><?= h($stream) ?> toppers (<?= count($rows) ?>)</h2>
        <a class="btn btn--ghost" href="../achievements" target="_blank" rel="noopener">View page &#8599;</a>
    </div>
    <p class="muted small">Sorted by percentage automatically. The first 3 get the gold laurel card.</p>
    <div class="students">
        <?php foreach ($rows as $n => $t): ?>
            <article class="student">
                <img src="<?= h(asset_url($t['photo'])) ?>" alt="" loading="lazy" width="64" height="64">
                <form method="post" action="./?view=results" enctype="multipart/form-data" class="student__form js-busy">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="results_topper_save"><input type="hidden" name="id" value="<?= h($t['id']) ?>">
                    <input name="name" value="<?= h($t['name']) ?>" maxlength="80" required aria-label="Name">
                    <div class="row row--tight">
                        <input name="percent" value="<?= h($t['percent']) ?>" inputmode="decimal" required aria-label="Percentage" class="pct">
                        <select name="stream" aria-label="Stream"><?php $streamOptions($t['stream']); ?></select>
                    </div>
                    <label class="small">New photo (optional) <input type="file" name="photo" accept="<?= $accept ?>"></label>
                    <button class="btn btn--small">Save</button>
                </form>
                <span class="student__rank"><?= $n < 3 ? '&#9733; ' : '' ?><?= $n + 1 ?></span>
                <form method="post" action="./?view=results" class="js-confirm student__del" data-confirm="Remove <?= h($t['name']) ?> from the toppers?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="results_delete"><input type="hidden" name="list" value="toppers"><input type="hidden" name="id" value="<?= h($t['id']) ?>">
                    <button class="btn btn--small btn--danger">Delete</button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>

<section class="card">
    <h2>Add a student achiever</h2>
    <p class="muted small">Students who joined a college after II PU. New ones appear first.</p>
    <form method="post" action="./?view=results" enctype="multipart/form-data" class="js-busy">
        <?= csrf_field() ?><input type="hidden" name="action" value="results_achiever_save">
        <div class="row">
            <label class="grow">Student name <input name="name" maxlength="80" required></label>
            <label class="grow">Course <input name="course" maxlength="80" placeholder="Computer Science Engineering" required></label>
            <label class="grow">College joined <input name="college" maxlength="120" required></label>
            <label class="grow">Photo <input type="file" name="photo" accept="<?= $accept ?>"></label>
            <label class="grow">or use photo of topper
                <select name="photo_from"><option value="">-</option>
                    <?php foreach ($data['toppers'] as $t): ?><option value="<?= h($t['id']) ?>"><?= h($t['name']) ?></option><?php endforeach; ?>
                </select>
            </label>
        </div>
        <button class="btn btn--primary">Add &amp; publish</button>
    </form>
</section>

<div class="section-head"><h2>Student achievers (<?= count($data['achievers']) ?>)</h2></div>
<div class="students">
    <?php foreach ($data['achievers'] as $a): ?>
        <article class="student">
            <img src="<?= h(asset_url($a['photo'])) ?>" alt="" loading="lazy" width="64" height="64">
            <form method="post" action="./?view=results" enctype="multipart/form-data" class="student__form js-busy">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="results_achiever_save"><input type="hidden" name="id" value="<?= h($a['id']) ?>">
                <input name="name" value="<?= h($a['name']) ?>" maxlength="80" required aria-label="Name">
                <input name="course" value="<?= h($a['course']) ?>" maxlength="80" required aria-label="Course">
                <input name="college" value="<?= h($a['college']) ?>" maxlength="120" required aria-label="College">
                <label class="small">New photo (optional) <input type="file" name="photo" accept="<?= $accept ?>"></label>
                <button class="btn btn--small">Save</button>
            </form>
            <form method="post" action="./?view=results" class="js-confirm student__del" data-confirm="Remove <?= h($a['name']) ?> from the achievers?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="results_delete"><input type="hidden" name="list" value="achievers"><input type="hidden" name="id" value="<?= h($a['id']) ?>">
                <button class="btn btn--small btn--danger">Delete</button>
            </form>
        </article>
    <?php endforeach; ?>
</div>
