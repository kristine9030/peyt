<?php

function auth_form(string $action, string $title, string $intro, callable $fields, string $button): void
{ ?>
    <header class="hero small-hero">
        <h1><?= e($title) ?></h1>
        <p><?= e($intro) ?></p>
        <?= companion_public() ?>
    </header>
    <form method="post" class="card form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= e($action) ?>">
        <?php $fields(); ?>
        <button class="btn"><?= e($button) ?></button>
    </form>
<?php }

/** Uploaded images are private, so logged-out screens show only the envelope. */
function companion_public(): string
{
    return art('envelope');
}

function field_username(): void
{ ?>
    <label>Username<input name="username" required minlength="2" maxlength="40" autocomplete="username" autocapitalize="none"></label>
<?php }

function field_new_password(): void
{ ?>
    <label>Password <small class="soft">(8 characters or more)</small><input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
    <label>Password again<input type="password" name="password2" required minlength="8" autocomplete="new-password"></label>
<?php }

function view_setup(): void
{
    auth_form('setup', 'Wrap the gift', "Create the sender account. You only do this once.", function () {
        if (!is_local_request()) echo '<label>Setup key <small class="soft">(' . (is_cloud() ? 'the SETUP_KEY you set in Vercel' : 'from storage/setup-key.txt') . ')</small><input name="setup_key" required></label>';
        field_username();
        field_new_password();
    }, 'Create my account');
}

function view_claim(): void
{
    $token = (string)($_GET['token'] ?? '');
    $invite = setting('invite');
    if ($invite === '' || !hash_equals($invite, $token)) {
        echo '<div class="empty">' . art('envelope') . '<p>This invite link is no longer valid.</p><a class="btn" href="' . url('login') . '">Log in</a></div>';
        return;
    }
    auth_form('claim', 'Merry Christmas, Baby ♡', 'This little world is yours. Pick a username and password to open it.', function () use ($token) {
        echo '<input type="hidden" name="token" value="' . e($token) . '">';
        field_username();
        field_new_password();
    }, 'Open my gift');
}

function view_login(): void
{
    auth_form('login', 'Merry Christmas, Baby ♡', 'Someone made a little something just for you.', function () {
        field_username();
        echo '<label>Password<input type="password" name="password" required autocomplete="current-password"></label>';
    }, 'Come in ♡');
    echo '<p class="center"><a href="' . url('recover') . '">Forgot your password?</a></p>';
}

function view_recover(): void
{
    auth_form('recover', 'Find your way back', 'Use the recovery code you saved when you first opened your gift.', function () {
        field_username();
        echo '<label>Recovery code<input name="code" required autocapitalize="characters" autocomplete="off"></label>';
        field_new_password();
    }, 'Set new password');
    echo '<p class="center"><a href="' . url('login') . '">Back to log in</a></p>';
}

function view_recovery_code(): void
{ ?>
    <div class="card center">
        <h1>Keep this safe ♡</h1>
        <p>This recovery code is the only way back into your private journal if you forget your password. It is shown once. Screenshot it or write it down.</p>
        <p class="code"><?= e($_SESSION['recovery_code'] ?? '') ?></p>
        <a class="btn" href="<?= url('door') ?>">I saved it</a>
    </div>
<?php }

function view_account(array $user): void
{ ?>
    <?= back_link($user['role'] === 'sender' ? 'dashboard' : 'home') ?>
    <h1>Your account</h1>
    <p class="soft">Signed in as <?= e($user['username']) ?></p>
    <form method="post" class="card form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="change_password">
        <label>Current password<input type="password" name="current" required autocomplete="current-password"></label>
        <?php field_new_password(); ?>
        <button class="btn">Change password</button>
    </form>
<?php }
