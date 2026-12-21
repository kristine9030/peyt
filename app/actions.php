<?php
// Every POST request lands here. Each action checks the caller's role itself.

function fail(string $message, string $to): never
{
    flash($message, 'error');
    redirect($to);
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function post(string $name, int $max = 200): string
{
    $v = $_POST[$name] ?? '';
    $v = is_string($v) ? trim(str_replace("\r\n", "\n", $v)) : '';
    return mb_substr($v, 0, $max);
}

/** Passwords are used exactly as typed. */
function password_post(string $name): string
{
    $v = $_POST[$name] ?? '';
    return is_string($v) ? substr($v, 0, 200) : '';
}

function check_new_credentials(string $username, string $password, string $back): void
{
    if (mb_strlen($username) < 2) fail('Please choose a username with at least 2 characters.', $back);
    if (strlen($password) < 8) fail('Please use a password with at least 8 characters.', $back);
    if ($password !== password_post('password2')) fail('The two passwords do not match.', $back);
}

function handle_post(?array $user): void
{
    $action = post('action', 40);
    $ajax = in_array($action, ['upload_chunk', 'upload_finish', 'miss_send', 'miss_seen'], true);

    // PHP discards the whole request when it exceeds post_max_size.
    if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        fail('That file is too large for the server.', url('home'));
    }
    if (!hash_equals(csrf(), post('csrf', 100))) {
        if ($ajax) json_out(['error' => 'Your session expired. Refresh the page and try again.'], 403);
        fail('That page expired. Please try again.', url($user ? 'home' : 'login'));
    }

    $need = function (string $role) use ($user, $ajax): array {
        if (!$user || $user['role'] !== $role) {
            if ($ajax) json_out(['error' => 'Not allowed.'], 403);
            http_response_code(403);
            exit('Not allowed.');
        }
        return $user;
    };

    switch ($action) {

    /* ----- accounts ----- */

    case 'setup':
        if (user_by_role('sender')) redirect(url('login'));
        if (!is_local_request()) {
            $keyFile = STORAGE . '/setup-key.txt';
            $expected = is_cloud() ? (string)getenv('SETUP_KEY') : (is_file($keyFile) ? trim(file_get_contents($keyFile)) : '');
            if ($expected === '' || !hash_equals($expected, post('setup_key'))) {
                fail('Wrong setup key.', url('setup'));
            }
        }
        $name = post('username', 40);
        check_new_credentials($name, password_post('password'), url('setup'));
        q("INSERT INTO users (role, username, password_hash) VALUES ('sender',?,?)",
            [$name, password_hash(password_post('password'), PASSWORD_DEFAULT)]);
        set_setting('invite', bin2hex(random_bytes(24)));
        @unlink(STORAGE . '/setup-key.txt');
        log_in(user_by_role('sender'));
        flash('Your account is ready. Now send the invite link to your person.');
        redirect(url('dashboard'));

    case 'claim':
        $token = post('token', 100);
        $invite = setting('invite');
        if ($invite === '' || !hash_equals($invite, $token) || user_by_role('recipient')) {
            fail('That invite link is no longer valid.', url('login'));
        }
        $back = url('claim', ['token' => $token]);
        $name = post('username', 40);
        $password = password_post('password');
        check_new_credentials($name, $password, $back);
        if (q('SELECT 1 FROM users WHERE lower(username)=lower(?)', [$name])->fetch()) fail('That username is taken.', $back);
        $key = random_bytes(32);
        $code = new_recovery_code();
        q("INSERT INTO users (role, username, password_hash, key_by_password, key_by_recovery) VALUES ('recipient',?,?,?,?)",
            [$name, password_hash($password, PASSWORD_DEFAULT), wrap_key($key, $password), wrap_key($key, normalize_code($code))]);
        set_setting('invite', '');
        log_in(user_by_role('recipient'));
        hold_journal_key($key);
        $_SESSION['recovery_code'] = $code;
        redirect(url('recovery-code'));

    case 'login':
        $name = post('username', 40);
        if (too_many_attempts('login')) fail('Too many tries. Please wait 15 minutes.', url('login'));
        $u = q('SELECT * FROM users WHERE lower(username)=lower(?)', [$name])->fetch();
        if (!$u || !password_verify(password_post('password'), $u['password_hash'])) {
            record_attempt('login');
            fail('That username or password is not right.', url('login'));
        }
        log_in($u);
        if ($u['role'] === 'recipient') {
            $key = unwrap_key($u['key_by_password'], password_post('password'));
            if ($key !== null) hold_journal_key($key);
        }
        redirect(url($u['role'] === 'sender' ? 'dashboard' : 'door'));

    case 'recover':
        $back = url('recover');
        if (too_many_attempts('recover')) fail('Too many tries. Please wait 15 minutes.', $back);
        $u = user_by_role('recipient');
        $password = password_post('password');
        $code = normalize_code(post('code', 60));
        check_new_credentials(post('username', 40), $password, $back);
        $key = ($u && strcasecmp($u['username'], post('username', 40)) === 0) ? unwrap_key($u['key_by_recovery'], $code) : null;
        if ($key === null) {
            record_attempt('recover');
            fail('That username and recovery code do not match.', $back);
        }
        q('UPDATE users SET password_hash=?, key_by_password=?, session_version=session_version+1 WHERE id=?',
            [password_hash($password, PASSWORD_DEFAULT), wrap_key($key, $password), $u['id']]);
        log_in(user_by_role('recipient'));
        hold_journal_key($key);
        flash('Your password is updated.');
        redirect(url('home'));

    case 'change_password':
        if (!$user) redirect(url('login'));
        $back = url('account');
        $password = password_post('password');
        if (!password_verify(password_post('current'), $user['password_hash'])) fail('Your current password is not right.', $back);
        check_new_credentials($user['username'], $password, $back);
        $wrapped = $user['key_by_password'];
        $key = null;
        if ($user['role'] === 'recipient') {
            $key = unwrap_key($wrapped, password_post('current'));
            if ($key === null) fail('Your journal key could not be opened. Use your recovery code instead.', $back);
            $wrapped = wrap_key($key, $password);
        }
        q('UPDATE users SET password_hash=?, key_by_password=?, session_version=session_version+1 WHERE id=?',
            [password_hash($password, PASSWORD_DEFAULT), $wrapped, $user['id']]);
        log_in(q('SELECT * FROM users WHERE id=?', [$user['id']])->fetch());
        if ($key !== null) hold_journal_key($key);
        flash('Password changed.');
        redirect($back);

    case 'logout':
        log_out();
        redirect(url('login'));

    /* ----- sender: letters ----- */

    case 'letter_save':
        $need('sender');
        $id = (int)post('id');
        $back = url('edit-letter', $id ? ['id' => $id] : []);
        $title = post('title', 80);
        $body = post('body', 20000);
        $mode = post('unlock_mode');
        $date = post('unlock_date', 10);
        if (!in_array($mode, ['locked', 'open', 'scheduled'], true)) $mode = 'locked';
        $d = DateTime::createFromFormat('Y-m-d', $date);
        $validDate = $d && $d->format('Y-m-d') === $date;
        if ($title === '' || $body === '' || ($mode === 'scheduled' && !$validDate)) {
            $_SESSION['draft'] = $_POST;
            fail($title === '' || $body === '' ? 'A letter needs a title and a message.' : 'Pick the date this letter should open.', $back);
        }
        $values = [$title, post('category', 40), post('preview', 160), $body, $mode, $mode === 'scheduled' ? $date : null];
        if ($id) {
            q('UPDATE letters SET title=?, category=?, preview=?, body=?, unlock_mode=?, unlock_date=? WHERE id=?', [...$values, $id]);
        } else {
            q('INSERT INTO letters (title, category, preview, body, unlock_mode, unlock_date, position)
               VALUES (?,?,?,?,?,?, (SELECT COALESCE(MAX(position),0)+1 FROM letters))', $values);
        }
        flash('Letter saved. ♡');
        redirect(url('manage-letters'));

    case 'letter_toggle':
        $need('sender');
        $l = q('SELECT * FROM letters WHERE id=?', [(int)post('id')])->fetch();
        if ($l) {
            q('UPDATE letters SET unlock_mode=?, unlock_date=NULL WHERE id=?', [is_unlocked($l) ? 'locked' : 'open', $l['id']]);
            flash(is_unlocked($l) ? 'Letter locked.' : 'Letter unlocked. ♡');
        }
        redirect(url('manage-letters'));

    case 'letter_delete':
        $need('sender');
        q('DELETE FROM letters WHERE id=?', [(int)post('id')]);
        q('DELETE FROM letter_reads WHERE letter_id=?', [(int)post('id')]);
        flash('Letter deleted.');
        redirect(url('manage-letters'));

    /* ----- sender: surprise messages ----- */

    case 'surprise_save':
        $need('sender');
        $message = post('message', 200);
        if ($message === '') fail('Write a message first.', url('dashboard'));
        $id = (int)post('id');
        if ($id) q('UPDATE surprises SET message=? WHERE id=?', [$message, $id]);
        else q('INSERT INTO surprises (message) VALUES (?)', [$message]);
        flash('Surprise message saved. ♡');
        redirect(url('dashboard'));

    case 'surprise_delete':
        $need('sender');
        q('DELETE FROM surprises WHERE id=?', [(int)post('id')]);
        flash('Surprise message deleted.');
        redirect(url('dashboard'));

    /* ----- sender: appreciation page and uploads ----- */

    case 'peyt_save':
        $need('sender');
        set_setting('peyt_heading', post('heading', 80));
        set_setting('peyt_letter', post('letter', 20000));
        flash('Your letter is saved. ♡');
        redirect(url('manage-peyt'));

    case 'upload_chunk':
        $need('sender');
        $id = post('upload_id', 32);
        $offset = (int)post('offset');
        $chunk = $_FILES['chunk'] ?? null;
        if (!preg_match('/^[a-f0-9]{32}$/', $id) || !$chunk || $chunk['error'] !== UPLOAD_ERR_OK) {
            json_out(['error' => 'The upload was interrupted.'], 400);
        }
        $have = upload_size($id);
        if ($offset !== $have) json_out(['error' => 'The upload got out of order. Please try again.'], 409);
        if ($have + $chunk['size'] > MAX_VIDEO_BYTES) {
            upload_discard($id);
            json_out(['error' => 'Videos can be up to ' . (MAX_VIDEO_BYTES >> 20) . ' MB.'], 413);
        }
        if (!upload_append($id, $offset, $chunk['tmp_name'])) {
            json_out(['error' => 'The server could not save the file.'], 500);
        }
        json_out(['ok' => true]);

    case 'upload_finish':
        $need('sender');
        $id = post('upload_id', 32);
        if (!preg_match('/^[a-f0-9]{32}$/', $id)) json_out(['error' => 'Bad upload.'], 400);
        $name = upload_store($id, ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov', 'video/x-m4v' => 'mp4'], MAX_VIDEO_BYTES);
        if (!$name) {
            upload_discard($id);
            json_out(['error' => 'That does not look like an MP4, WebM or MOV video.'], 415);
        }
        replace_media('video', $name);
        replace_media('thumb', '');
        $thumb = $_FILES['thumb'] ?? null;
        if ($thumb && $thumb['error'] === UPLOAD_ERR_OK) {
            $t = store_media($thumb['tmp_name'], ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'], 8 * 1024 * 1024);
            if ($t) replace_media('thumb', $t);
        }
        flash('Video uploaded. ♡');
        json_out(['ok' => true]);

    case 'image_save':
        $need('sender');
        $kind = in_array(post('kind'), ['companion', 'snoopy'], true) ? post('kind') : 'thumb';
        $back = url($kind === 'thumb' ? 'manage-peyt' : 'dashboard');
        $f = $_FILES['image'] ?? null;
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        $name = ($f && $f['error'] === UPLOAD_ERR_OK) ? store_media($f['tmp_name'], $types, 8 * 1024 * 1024) : null;
        if (!$name) fail('Please choose a JPG, PNG, WebP or GIF image under 8 MB.', $back);
        replace_media($kind, $name);
        flash('Image saved.');
        redirect($back);

    case 'media_remove':
        $need('sender');
        $kind = post('kind');
        if ($kind === 'video') { replace_media('video', ''); replace_media('thumb', ''); }
        if (in_array($kind, ['companion', 'snoopy'], true)) replace_media($kind, '');
        flash('Removed.');
        redirect(url($kind === 'video' ? 'manage-peyt' : 'dashboard'));

    /* ----- both: "I miss you" ----- */

    case 'miss_send':
        if (!$user) json_out(['error' => 'Please log in again.'], 403);
        $last = q('SELECT created_at FROM misses WHERE from_role=? ORDER BY id DESC LIMIT 1', [$user['role']])->fetchColumn();
        if ($last && time() - strtotime($last) < 30) json_out(['error' => 'Just sent one. Give it a few seconds. ♡'], 429);
        q('INSERT INTO misses (from_role, day, note, created_at) VALUES (?,?,?,?)', [$user['role'], date('Y-m-d'), post('note', 140), date('c')]);
        json_out(['ok' => true]);

    case 'miss_seen':
        if (!$user) json_out(['error' => 'Please log in again.'], 403);
        // Only the other person's messages can be marked as seen.
        q('UPDATE misses SET seen=1 WHERE from_role<>? AND id<=?', [$user['role'], (int)post('up_to')]);
        json_out(['ok' => true]);

    /* ----- recipient: private journal ----- */

    case 'journal_save':
        $me = $need('recipient');
        $key = journal_key();
        if ($key === null) fail('Please log in again to unlock your journal.', url('journal'));
        $id = (int)post('id');
        $content = post('content', 50000);
        if ($content === '') fail('Write a little something first. ♡', url('journal'));
        if ($id) {
            q('UPDATE journal SET content=?, updated_at=? WHERE id=? AND user_id=?', [seal($content, $key), date('c'), $id, $me['id']]);
        } else {
            q('INSERT INTO journal (user_id, content, created_at) VALUES (?,?,?)', [$me['id'], seal($content, $key), date('c')]);
        }
        flash('Saved, just for you. ♡');
        redirect(url('journal'));

    case 'journal_delete':
        $me = $need('recipient');
        q('DELETE FROM journal WHERE id=? AND user_id=?', [(int)post('id'), $me['id']]);
        flash('Entry deleted.');
        redirect(url('journal'));
    }

    http_response_code(400);
    exit('Unknown action.');
}
