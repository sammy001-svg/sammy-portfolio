<?php
/** Who may open what. The owner sees everything; everyone else only the parts chosen for them. */
const STAFF_AREAS = ['plan' => ['Plan', 'Schedule, reminders, tasks, letters and booked calls', 'calendar-days'], 'money' => ['Money', 'Spending, income, savings and debts', 'wallet'], 'life' => ['Life', 'Goals, assets, family and photos', 'heart'],
    'shop' => ['Marketplace', 'Products, quotes, proposals and sodas', 'store'], 'tell' => ['Notifications', 'Every email and SMS sent, announcements and subscribers', 'bell'], 'site' => ['Website', 'Everything on the website, messages and visitors', 'globe']];
const OWNER_ONLY = ['account', 'staff'];

function my_name(array $u): string { return ($u['name'] ?? '') !== '' ? $u['name'] : ($u['owner'] ? setting('name') : $u['username']); }

/** May the signed-in person open this page? */
function may_open(string $p, array $u): bool
{
    if ($u['owner'] || in_array($p, ['dashboard', 'calendar', 'logout', 'due', 'search', 'password'], true)) return true;
    return !in_array($p, OWNER_ONLY, true) && sees($p === 'balance' ? 'tell' : area($p));
}

function staff_sheet(array $r, array $err = []): string
{
    $new = empty($r['id']); $on = explode(',', $r['areas']);
    $body = $err ? note('circle-alert', 'Please fix the fields marked below.', 'bad') : '';
    $body .= field('name', ['text', 'Name', ['req' => 1]], $r['name'], $err['name'] ?? '') . field('username', ['text', 'Username', ['req' => 1, 'hint' => 'What they type to sign in']], $r['username'], $err['username'] ?? '')
        . '<label class="wide"><span>' . ($new ? 'Password' : 'New password') . '</span><input name="password" autocomplete="off" autocapitalize="none" spellcheck="false" minlength="10"' . ($new ? ' required' : '') . (isset($err['password']) ? ' aria-invalid="true"' : '') . '>' . (isset($err['password']) ? '<small class="err">' . e($err['password']) . '</small>' : '') . '<small>' . ($new ? 'At least 10 characters. Send it to them privately; they can change it after signing in.' : 'Leave empty to keep theirs. A new one signs them out.') . '</small></label>'
        . '<fieldset class="wide allow"><legend>What they can open</legend>' . (isset($err['areas']) ? '<small class="err">' . e($err['areas']) . '</small>' : '');
    foreach (STAFF_AREAS as $k => [$l, $t, $i]) $body .= '<label class="a-' . $k . '"><input type="checkbox" name="areas[]" value="' . $k . '"' . (in_array($k, $on, true) ? ' checked' : '') . '><span class="tile">' . icon($i) . '</span><span><b>' . $l . '</b><small>' . $t . '</small></span></label>';
    $body .= '</fieldset>' . field('can_delete', ['checkbox', 'May delete records'], $r['can_delete']) . field('active', ['checkbox', 'May sign in'], $r['active']);
    return sheet('staff', 'users', $new ? 'Add a person' : 'Edit ' . $r['name'], '?p=staff&a=save' . ($new ? '' : "&id={$r['id']}"), $body, 'Save', '?p=staff');
}

function staff(bool $post, string $a, int $id): void
{
    $r = $id ? row('SELECT * FROM {users} WHERE id=? AND owner=0', [$id]) : null;
    if ($id && !$r) go('?p=staff');
    if ($post && $a === 'delete' && $r) { q('DELETE FROM {users} WHERE id=? AND owner=0', [$id]); flash($r['name'] . ' can no longer sign in.'); go('?p=staff'); }
    if ($post && $a === 'save') {
        $s = fn(string $k) => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; $err = []; $pw = (string) (is_string($_POST['password'] ?? null) ? $_POST['password'] : '');
        $areas = array_values(array_intersect(array_keys(STAFF_AREAS), is_array($_POST['areas'] ?? null) ? $_POST['areas'] : []));
        $d = ['name' => mb_substr($s('name'), 0, 120), 'username' => $s('username'), 'areas' => implode(',', $areas), 'can_delete' => $s('can_delete') !== '' ? 1 : 0, 'active' => $s('active') !== '' ? 1 : 0];
        if ($d['name'] === '') $err['name'] = 'Their name is needed.';
        if (!preg_match('/^[\w.@-]{3,60}$/', $d['username'])) $err['username'] = 'Use at least 3 letters or numbers, without spaces.';
        elseif (val('SELECT id FROM {users} WHERE username=? AND id<>?', [$d['username'], $id])) $err['username'] = 'Someone already uses that username.';
        if (($pw !== '' || !$r) && strlen($pw) < 10) $err['password'] = 'Use at least 10 characters.';
        if (!$areas) $err['areas'] = 'Choose at least one.';
        if ($err) { http_response_code(422); pop(staff_sheet($d + ['id' => $id], $err), '?p=staff'); return; }
        if ($pw !== '') $d['password_hash'] = password_hash($pw, PASSWORD_DEFAULT);
        $r ? update('users', $id, $d) : insert('users', $d + ['owner' => 0]);
        flash('Saved.'); go('?p=staff');
    }
    if ($a === 'new' || ($a === 'edit' && $r)) { pop(staff_sheet($r ?? ['id' => 0, 'name' => '', 'username' => '', 'areas' => 'shop,site', 'can_delete' => 0, 'active' => 1]), '?p=staff'); return; }
    view('people', [], 'People');
}

/** Everyone except the owner changes their password here. */
function my_password(bool $post, array $user): void
{
    if ($user['owner']) go('?p=account');
    if ($post) {
        $new = is_string($_POST['new'] ?? null) ? $_POST['new'] : '';
        if (!password_verify(is_string($_POST['current'] ?? null) ? $_POST['current'] : '', $user['password_hash'])) flash('Your current password is not right.', 'bad');
        elseif (strlen($new) < 10) flash('Use a new password of at least 10 characters.', 'bad');
        elseif ($new !== ($_POST['new2'] ?? '')) flash('The two new passwords do not match.', 'bad');
        else { $h = password_hash($new, PASSWORD_DEFAULT); update('users', (int) $user['id'], ['password_hash' => $h]); $_SESSION['pw'] = hash('sha256', $h); flash('Password changed. Other devices have been signed out.'); go('?', true); }
        go('?p=password');
    }
    pop(sheet('staff', 'lock', 'Change my password', '?p=password', '<label class="wide"><span>Current password</span><input type="password" name="current" required autocomplete="current-password"></label><label><span>New password</span><input type="password" name="new" required minlength="10" autocomplete="new-password"></label><label><span>New password again</span><input type="password" name="new2" required autocomplete="new-password"></label>', 'Save', '?'), '?');
}
