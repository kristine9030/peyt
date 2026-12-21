<?php

function sender_tabs(string $active): void
{
    echo '<nav class="tabs" aria-label="Dashboard">';
    foreach (['dashboard' => 'Overview', 'manage-letters' => "Dear, Don't", 'manage-peyt' => 'My Peyt', 'misses' => 'Miss you', 'preview' => 'Preview'] as $p => $label) {
        echo '<a href="' . url($p) . '"' . ($p === $active ? ' aria-current="page"' : '') . '>' . e($label) . '</a>';
    }
    echo '</nav>';
}

function invite_link(): string
{
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    $dir = str_replace(' ', '%20', $dir);
    return (is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $dir . '/' . url('claim', ['token' => setting('invite')]);
}

function view_dashboard(array $user): void
{
    $all = letters();
    $open = count(array_filter($all, 'is_unlocked'));
    sender_tabs('dashboard'); ?>
    <h1>Overview</h1>
    <div class="stats">
        <div class="card"><b><?= count($all) ?></b><span>Motivational letters</span></div>
        <div class="card"><b><?= $open ?></b><span>Unlocked</span></div>
        <div class="card"><b><?= count($all) - $open ?></b><span>Locked</span></div>
        <div class="card"><b><?= setting('video') !== '' ? '✓' : '–' ?></b><span><?= setting('video') !== '' ? 'Video uploaded' : 'No video yet' ?></span></div>
    </div>

    <section class="card">
        <h2>Your person's account</h2>
        <?php if ($r = user_by_role('recipient')): ?>
            <p><strong><?= e($r['username']) ?></strong> has joined. Their journal is encrypted and only they can read it.</p>
        <?php else: ?>
            <p>Send this one-time link to them. They choose their own username and password, so don't open it yourself.</p>
            <div class="row"><input id="invite" readonly value="<?= e(invite_link()) ?>" aria-label="Invite link">
                <button type="button" class="btn" data-copy="#invite">Copy</button></div>
            <?php if (preg_match('/^(localhost|127\.0\.0\.1)/', $_SERVER['HTTP_HOST'] ?? '')): ?>
                <p class="soft">A "localhost" link only works on this computer. Open this dashboard through your network or website address to get a link that works on their phone.</p>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>Surprise messages</h2>
        <p class="soft">One of these appears at random when they tap the little envelope on the home screen.</p>
        <?php foreach (q('SELECT * FROM surprises ORDER BY id')->fetchAll() as $s): ?>
            <div class="surprise-row">
                <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                    <input name="message" maxlength="200" required value="<?= e($s['message']) ?>" aria-label="Surprise message">
                    <button class="btn small" name="action" value="surprise_save">Save</button></form>
                <form method="post" data-confirm="Delete this message?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                    <button class="link danger" name="action" value="surprise_delete">Delete</button></form>
            </div>
        <?php endforeach; ?>
        <form method="post" class="row"><?= csrf_field() ?>
            <input name="message" maxlength="200" required placeholder="Write a new surprise..." aria-label="New surprise message">
            <button class="btn small" name="action" value="surprise_save">Add</button></form>
    </section>

    <section class="card">
        <h2>Snoopy under the tree</h2>
        <p class="soft">Shown next to the cat by the big Christmas tree when the door opens. A PNG with a transparent background looks best.</p>
        <?php if (setting('snoopy') !== ''): ?><img class="upload-preview" src="<?= e(media_url('snoopy')) ?>" alt="Your picture"><?php else: ?><p><strong>No picture yet.</strong> Only the cat is by the tree for now.</p><?php endif; ?>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="image_save">
            <input type="hidden" name="kind" value="snoopy">
            <input type="file" data-max="<?= is_cloud() ? 4 : 8 ?>" name="image" accept="image/png,image/gif,image/webp,image/jpeg" required aria-label="Snoopy picture">
            <button class="btn">Upload picture</button>
        </form>
        <?php if (setting('snoopy') !== ''): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="kind" value="snoopy">
                <button class="link danger" name="action" value="media_remove">Remove picture</button></form>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>Home screen companion</h2>
        <p class="soft">An original Persian cat dances on the home screen. You can upload your own picture or GIF to replace it.</p>
        <?= companion() ?>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="image_save">
            <input type="hidden" name="kind" value="companion">
            <input type="file" data-max="<?= is_cloud() ? 4 : 8 ?>" name="image" accept="image/png,image/gif,image/webp,image/jpeg" required aria-label="Companion image">
            <button class="btn">Use this image</button>
        </form>
        <?php if (setting('companion') !== ''): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="kind" value="companion">
                <button class="link" name="action" value="media_remove">Bring back the cat</button></form>
        <?php endif; ?>
    </section>
<?php }

function view_manage_letters(array $user): void
{
    sender_tabs('manage-letters'); ?>
    <div class="heading-row"><h1>Manage Dear, Don't</h1><a class="btn" href="<?= url('edit-letter') ?>">+ New letter</a></div>
    <?php foreach (letters() as $l): $open = is_unlocked($l); ?>
        <article class="card manage">
            <div>
                <h3><?= e($l['title']) ?></h3>
                <p class="soft"><?= e($l['category']) ?></p>
                <span class="pill <?= $open ? 'on' : '' ?>"><?= $open ? 'Unlocked' : ($l['unlock_mode'] === 'scheduled' ? 'Opens ' . e(date('M j, Y', strtotime($l['unlock_date']))) : 'Locked') ?></span>
            </div>
            <div class="actions">
                <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
                    <button class="btn small" name="action" value="letter_toggle"><?= $open ? 'Lock' : 'Unlock now' ?></button></form>
                <a class="btn small ghost" href="<?= url('edit-letter', ['id' => $l['id']]) ?>">Edit</a>
                <a class="btn small ghost" href="<?= url('letter', ['id' => $l['id'], 'test' => 1]) ?>">Preview</a>
                <form method="post" data-confirm="Delete this letter for good?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
                    <button class="link danger" name="action" value="letter_delete">Delete</button></form>
            </div>
        </article>
    <?php endforeach;
}

function view_edit_letter(array $user): void
{
    $id = (int)($_GET['id'] ?? 0);
    $l = $id ? q('SELECT * FROM letters WHERE id=?', [$id])->fetch() : null;
    $draft = $_SESSION['draft'] ?? [];
    unset($_SESSION['draft']);
    $v = fn(string $k, string $d = '') => e((string)($draft[$k] ?? $l[$k] ?? $d));
    $mode = $draft['unlock_mode'] ?? $l['unlock_mode'] ?? 'locked';
    sender_tabs('manage-letters'); ?>
    <h1><?= $l ? 'Edit letter' : 'New letter' ?></h1>
    <form method="post" class="card form" data-guard>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="letter_save">
        <input type="hidden" name="id" value="<?= $l ? (int)$l['id'] : 0 ?>">
        <label>Title<input name="title" maxlength="80" required value="<?= $v('title') ?>"></label>
        <label>Category<input name="category" maxlength="40" list="categories" value="<?= $v('category') ?>"></label>
        <datalist id="categories">
            <?php foreach (q("SELECT DISTINCT category FROM letters WHERE category<>''")->fetchAll(PDO::FETCH_COLUMN) as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?>
        </datalist>
        <label>Short preview <small class="soft">(they can see this even while it's locked)</small><input name="preview" maxlength="160" value="<?= $v('preview') ?>"></label>
        <label>Your letter<textarea name="body" rows="14" maxlength="20000" required><?= $v('body') ?></textarea></label>
        <label>Availability
            <select name="unlock_mode" id="unlock-mode">
                <?php foreach (['locked' => 'Locked until I unlock it', 'open' => 'Available now', 'scheduled' => 'Opens on a date'] as $k => $label): ?>
                    <option value="<?= $k ?>" <?= $mode === $k ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label id="date-field">Opening date<input type="date" name="unlock_date" value="<?= $v('unlock_date') ?>"></label>
        <button class="btn">Save letter</button>
    </form>
<?php }

function view_manage_peyt(array $user): void
{
    $video = media_url('video');
    sender_tabs('manage-peyt'); ?>
    <div class="heading-row"><h1>Manage My Peyt</h1><a class="btn ghost" href="<?= url('peyt') ?>">Preview page</a></div>

    <section class="card">
        <h2><?= $video ? 'Replace your video' : 'Upload your video' ?></h2>
        <?php if ($video): ?>
            <video class="current" src="<?= e($video) ?>" <?= setting('thumb') !== '' ? 'poster="' . e(media_url('thumb')) . '"' : '' ?> controls playsinline preload="metadata"></video>
        <?php endif; ?>
        <p class="soft">MP4 works best on every phone. Up to <?= is_cloud() ? '400 MB' : '1 GB' ?>.</p>
        <form id="video-form" data-max="<?= MAX_VIDEO_BYTES >> 20 ?>">
            <?= csrf_field() ?>
            <input type="file" id="video-file" accept="video/mp4,video/webm,video/quicktime" required aria-label="Video file">
            <button class="btn">Upload video</button>
            <progress id="progress" max="100" value="0" hidden></progress>
            <p id="upload-status" role="status"></p>
        </form>
        <?php if ($video): ?>
            <form method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="image_save">
                <input type="hidden" name="kind" value="thumb">
                <label>Custom thumbnail (optional)<input type="file" data-max="<?= is_cloud() ? 4 : 8 ?>" name="image" accept="image/jpeg,image/png,image/webp" required></label>
                <button class="btn ghost">Save thumbnail</button>
            </form>
            <form method="post" data-confirm="Remove the video?"><?= csrf_field() ?><input type="hidden" name="kind" value="video">
                <button class="link danger" name="action" value="media_remove">Remove video</button></form>
        <?php endif; ?>
    </section>

    <form method="post" class="card form" data-guard>
        <h2>Your appreciation letter</h2>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="peyt_save">
        <label>Heading<input name="heading" maxlength="80" required value="<?= e(setting('peyt_heading', 'To my favorite person, ♡')) ?>"></label>
        <label>Message<textarea name="letter" rows="14" maxlength="20000" required><?= e(setting('peyt_letter', "Thank you for being unapologetically you. Even with all your kaingayan, you're still my favorite person to listen to.\n\nI hope you know how much you mean to me. I may not always say it, but I notice the little things about you, and I appreciate you more than words can explain.")) ?></textarea></label>
        <button class="btn">Save changes</button>
    </form>
<?php }

function view_preview(array $user): void
{
    sender_tabs('preview'); ?>
    <h1>Recipient preview</h1>
    <p class="soft">This is their real app at phone size. Tap a locked letter to test unlocking; nothing changes for them.</p>
    <div class="phone"><iframe src="<?= url('door') ?>" title="Recipient app preview"></iframe></div>
    <p class="center"><a class="btn ghost" href="<?= url('door') ?>">Open full screen</a></p>
<?php }
