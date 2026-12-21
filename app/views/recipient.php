<?php

function back_link(string $page, string $label = 'Back'): string
{
    return '<a class="back" href="' . url($page) . '">‹ ' . e($label) . '</a>';
}

/** The first screen: a door that opens onto the Christmas tree. */
function view_door(array $user): void
{
    $picture = media_url('snoopy'); ?>
    <header class="title">
        <h1>Merry Christmas, Baby ♡</h1>
        <p class="door-hint" aria-live="polite">Knock, knock… tap the door.</p>
    </header>
    <div class="doorway">
        <?= arch_lights() ?>
        <div class="room">
            <?= big_tree() ?>
            <div class="under-tree<?= $picture ? ' together' : '' ?>"><?php if ($picture): ?><img src="<?= e($picture) ?>" alt="Snoopy by the Christmas tree"><?php endif; ?><?= companion() ?></div>
        </div>
        <button type="button" class="doors" aria-label="Welcome sa misis kong doctor. Open the door">
            <span class="door left"><i class="panel window"></i><i class="panel"></i><b class="knob"></b></span>
            <span class="door right"><i class="panel window"></i><i class="panel"></i><b class="knob"></b></span>
            <span class="wreath" aria-hidden="true"><?= wreath() ?></span>
            <span class="sign"><small>✦ Welcome ✦</small><strong>sa misis kong doctor</strong><?= stethoscope() ?></span>
        </button>
    </div>
    <p class="center enter"><a class="btn" href="<?= url('home') ?>">Come in ♡</a></p>
    <noscript><p class="center"><a href="<?= url('home') ?>">Come in ♡</a></p></noscript>
<?php }

/** Shared calendar: both of them can say "I miss you". */
function view_misses(array $user): void
{
    $sender = $user['role'] === 'sender';
    if ($sender) sender_tabs('misses'); else echo back_link('home', 'Home'); ?>
    <header class="title">
        <h1>Miss You ♡</h1>
        <p><?= $sender ? 'Tap the button and your person gets a little nudge.' : 'Miss me? Tap the button and I will know.' ?></p>
    </header>
    <form id="miss-form" class="card">
        <input maxlength="140" placeholder="Add a tiny note (optional)" aria-label="Tiny note">
        <button class="btn miss-button">♥ I miss you</button>
        <p id="miss-result" role="status" class="soft center"></p>
    </form>
    <section class="card" id="miss-calendar" data-today="<?= date('Y-m-d') ?>" aria-label="Calendar"></section>
    <p class="center soft"><span class="from-recipient">♥</span> <?= $sender ? 'They missed you' : 'You missed them' ?> &nbsp; <span class="from-sender">♥</span> <?= $sender ? 'You missed them' : 'They missed you' ?></p>
    <section class="card" id="miss-day" aria-live="polite"></section>
    <p class="center"><button type="button" class="btn ghost" id="allow-notifications" hidden>Turn on notifications</button></p>
<?php }

/** A different short greeting each visit, never the same one twice in a row. */
function greeting(): string
{
    $all = [
        "I hope you're having a good day.",
        "Don't forget to take care of yourself.",
        "Someone is rooting for you.",
        'You deserve something good today.',
        'Proud of you, Doc. Today too.',
        'Have you eaten? Asking for your misis.',
    ];
    $choices = array_values(array_diff(array_keys($all), [$_SESSION['greeting'] ?? -1]));
    $_SESSION['greeting'] = $choices[random_int(0, count($choices) - 1)];
    return $all[$_SESSION['greeting']];
}

function view_home(array $user): void
{
    $new = has_new_letter();
    $surprises = q('SELECT message FROM surprises')->fetchAll(PDO::FETCH_COLUMN); ?>
    <header class="hero">
        <h1>Merry Christmas, Baby ♡</h1>
        <p>Here's a little something for you. I hope this makes your day a little brighter.</p>
        <p class="greeting"><?= e(greeting()) ?></p>
        <div class="stage">
            <p class="speech" role="status" hidden></p>
            <button type="button" class="mascot" aria-label="Say hi to the cat"><?= companion() ?></button>
        </div>
    </header>
    <nav class="cards" aria-label="Your gifts">
        <a class="card feature" data-fx="envelope" href="<?= url('letters') ?>">
            <?php if ($new): ?><span class="new-badge">new letter ♡</span><?php endif; ?>
            <?= art('envelope') ?>
            <span><strong>Dear, Don't. ♡</strong><em>No to Yabu, ayaw ni misis.</em><small>Little reminders to resist the temptation.</small></span>
        </a>
        <a class="card feature pink" data-fx="hearts" href="<?= url('peyt') ?>">
            <?= art('frame') ?>
            <span><strong>My Peyt ♡</strong><em>To my <b>walking sunshine</b></em></span>
        </a>
        <a class="card feature peach" data-fx="page" href="<?= url('journal') ?>">
            <?= art('notebook') ?>
            <span><strong>Brain Dump, Baby. ♡</strong><em>Your thoughts, your little space.</em><small>A reminder that you deserve your own love, too.</small></span>
        </a>
    </nav>
    <div class="keepsakes">
        <?php if ($surprises): ?>
        <button type="button" class="keepsake" id="surprise" data-messages="<?= e(json_encode($surprises, JSON_UNESCAPED_UNICODE)) ?>"><?= art('envelope') ?><span>a secret for you</span></button>
        <?php endif; ?>
        <a class="keepsake" href="<?= url('misses') ?>">
            <?php if (q('SELECT 1 FROM misses WHERE from_role<>? AND seen=0', [$user['role']])->fetch()): ?><em class="miss-badge">new</em><?php endif; ?>
            <b aria-hidden="true">📅</b><span>miss you calendar</span></a>
        <button type="button" class="keepsake" id="hug"><b aria-hidden="true">♥</b><span>virtual hug</span></button>
    </div>
    <p class="hug-message" role="status"></p>
    <dialog id="surprise-dialog">
        <div class="note-card"><p class="hand"></p></div>
        <form method="dialog"><button class="btn">Close</button></form>
    </dialog>
    <div class="trim"><span></span><a href="<?= url('door') ?>" aria-label="Back to the Christmas tree"><?= art('tree') ?></a><span></span></div>
<?php }

function view_letters(array $user): void
{
    $all = letters(); ?>
    <?= back_link('home', 'Home') ?>
    <header class="title">
        <h1>Dear, Don't. ♡</h1>
        <p><strong>"No to Yabu, ayaw ni misis."</strong></p>
        <p class="soft">Before you give in, maybe read a little something first.</p>
    </header>
    <?php if (!$all): ?>
        <div class="empty"><?= art('envelope') ?><p>No letters yet. Something sweet is on the way.</p></div>
    <?php endif; ?>
    <ul class="envelopes">
    <?php foreach ($all as $l): $open = is_unlocked($l); ?>
        <li>
            <a class="envelope <?= $open ? 'is-open' : 'is-locked' ?>" href="<?= url('letter', ['id' => $l['id']]) ?>"
               <?php if (!$open): ?>data-locked="<?= e(lock_message($l)) ?>" data-title="<?= e($l['title']) ?>"<?php endif; ?>>
                <span class="flap" aria-hidden="true"></span>
                <span class="seal" aria-hidden="true"><?= $open ? '♡' : '🔒' ?></span>
                <span class="text">
                    <?php if ($l['category'] !== ''): ?><i><?= e($l['category']) ?></i><?php endif; ?>
                    <strong><?= e($l['title']) ?></strong>
                    <small><?= e($l['preview']) ?></small>
                    <b><?= $open ? 'Open me' : 'Locked' ?></b>
                </span>
            </a>
        </li>
    <?php endforeach; ?>
    </ul>
    <dialog id="locked-dialog">
        <div class="locked-art"><?= art('envelope') ?><span>🔒</span></div>
        <h2 data-slot="title"></h2>
        <p data-slot="message"></p>
        <form method="dialog">
            <?php if ($user['role'] === 'sender'): ?><a class="btn ghost" data-slot="test" href="#">Test unlocking</a><?php endif; ?>
            <button class="btn">Okay ♡</button>
        </form>
    </dialog>
<?php }

function view_letter(array $user): void
{
    $l = q('SELECT * FROM letters WHERE id=?', [(int)($_GET['id'] ?? 0)])->fetch();
    echo back_link('letters', 'All letters');
    if (!$l) {
        echo '<div class="empty">' . art('envelope') . '<p>That letter is not here anymore.</p></div>';
        return;
    }
    $test = $user['role'] === 'sender' && isset($_GET['test']);
    if ($user['role'] === 'recipient' && is_unlocked($l)) q('INSERT INTO letter_reads (letter_id) VALUES (?) ON CONFLICT DO NOTHING', [$l['id']]);
    if (!is_unlocked($l) && !$test): ?>
        <div class="empty">
            <div class="locked-art wobble"><?= art('envelope') ?><span>🔒</span></div>
            <h2><?= e($l['title']) ?></h2>
            <p><?= e(lock_message($l)) ?></p>
            <?php if ($user['role'] === 'sender'): ?><a class="btn ghost" href="<?= url('letter', ['id' => $l['id'], 'test' => 1]) ?>">Test unlocking</a><?php endif; ?>
        </div>
    <?php return; endif; ?>
    <?php if ($test): ?><p class="note">Test only. This letter's lock has not changed.</p><?php endif; ?>
    <div class="opening" aria-hidden="true"><div class="env"><span class="env-paper"></span><span class="env-front"></span><span class="env-flap"></span></div></div>
    <article class="paper reveal">
        <span class="sticker">♡</span>
        <h1><?= e($l['title']) ?></h1>
        <div class="hand"><?= nl2br(e($l['body'])) ?></div>
    </article>
<?php }

function view_peyt(array $user): void
{
    $video = media_url('video');
    $thumb = media_url('thumb');
    $heading = setting('peyt_heading', 'To my favorite person, ♡');
    $letter = setting('peyt_letter', "Thank you for being unapologetically you. Even with all your kaingayan, you're still my favorite person to listen to.\n\nI hope you know how much you mean to me. I may not always say it, but I notice the little things about you, and I appreciate you more than words can explain."); ?>
    <?= back_link('home', 'Home') ?>
    <header class="title">
        <h1>My Peyt ♡</h1>
        <p><strong>"To my fave maingay"</strong></p>
        <p class="soft">A little appreciation for the person who makes my world a little louder and a lot happier.</p>
    </header>
    <section class="scrap video-scrap" aria-label="Appreciation video">
        <span class="tape left"></span><span class="tape right"></span>
        <?php if ($video): ?>
            <div class="player">
                <video src="<?= e($video) ?>" <?= $thumb ? 'poster="' . e($thumb) . '"' : '' ?> controls playsinline preload="metadata"></video>
                <button type="button" class="play" aria-label="Play video"><span></span></button>
            </div>
            <p class="video-error note" hidden>This video can't play on this device. Ask your sender to upload it as an MP4.</p>
        <?php else: ?>
            <div class="empty"><?= art('frame') ?><p>A video is still being wrapped. Check back soon. ♡</p></div>
        <?php endif; ?>
    </section>
    <article class="paper scrap letter-scrap">
        <span class="sticker">✿</span>
        <h2><?= e($heading) ?></h2>
        <div class="hand"><?= nl2br(e($letter)) ?></div>
    </article>
<?php }

function view_journal(array $user): void
{
    echo back_link('home', 'Home'); ?>
    <header class="title">
        <h1>Brain Dump, Baby. ♡</h1>
        <p>Your thoughts, your little space.</p>
    </header>
    <?php
    // The sender only ever gets this placeholder: no journal rows are queried for them.
    if ($user['role'] !== 'recipient'): ?>
        <div class="empty"><?= art('notebook') ?><p>This little space is private. Only your person can see or write what's inside.</p></div>
    <?php return; endif;

    $key = journal_key();
    if ($key === null): ?>
        <div class="empty"><?= art('notebook') ?><p>Your journal is locked on this device. Log in again to open it.</p>
            <form method="post"><?= csrf_field() ?><button class="btn" name="action" value="logout">Log in again</button></form>
        </div>
    <?php return; endif; ?>

    <form method="post" class="notebook" data-guard>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="journal_save">
        <label for="new-entry"><?= date('l, F j, Y') ?></label>
        <textarea id="new-entry" name="content" rows="10" maxlength="50000" required placeholder="Write whatever is on your heart..."></textarea>
        <button class="btn">Save entry</button>
    </form>
    <?php
    $rows = q('SELECT * FROM journal WHERE user_id=? ORDER BY id DESC', [$user['id']])->fetchAll();
    if (!$rows): ?>
        <div class="empty"><?= art('notebook') ?><p>Your pages are still blank. Whenever you're ready, I'll keep them safe.</p></div>
    <?php endif;
    foreach ($rows as $r):
        $text = unseal($r['content'], $key); ?>
        <article class="card entry">
            <h3><?= date('l, F j, Y', strtotime($r['created_at'])) ?></h3>
            <small class="soft"><?= date('g:i A', strtotime($r['created_at'])) ?><?= $r['updated_at'] ? ' · edited' : '' ?></small>
            <div class="entry-text"><?= $text === null ? '<em>This entry could not be opened.</em>' : nl2br(e($text)) ?></div>
            <?php if ($text !== null): ?>
            <details>
                <summary>Edit</summary>
                <form method="post" data-guard>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="journal_save">
                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <textarea name="content" rows="8" maxlength="50000" required aria-label="Edit entry"><?= e($text) ?></textarea>
                    <button class="btn">Save changes</button>
                </form>
            </details>
            <?php endif; ?>
            <form method="post" data-confirm="Delete this entry for good?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="journal_delete">
                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="link danger">Delete</button>
            </form>
        </article>
    <?php endforeach;
}
