<?php

namespace {
    if (class_exists('Layout')) {
        !Layout::path('form/user') && Layout::set('form/user', __DIR__ . D . 'form' . D . 'user.phtml');
        !Layout::path('user') && Layout::set('user', __DIR__ . D . 'index.phtml');
    }
    State::set('with.user', isset($user) && $user->exist ? $user->user : false);
}

namespace x\user {
    use Alert, Asset, Hook, State, To, User, Users;
    use const D, LOT, P, PATH, TEST;
    use const EXTR_SKIP, PASSWORD_DEFAULT;
    use function _abort, _check, _content, _cookie, _delete, _exist, _first, _ip, _kick, _status, _top, g, i, q, x\page\part, x\page\x;
    use function array_key_exists, basename, chmod, date, defined, dirname, extract, file_get_contents, file_put_contents, function_exists, hash, is_dir, is_file, is_int, is_string, ltrim, mkdir, password_get_info, password_hash, password_verify, rawurldecode, str_repeat, strlen, strpos, strstr, strtr, substr, substr_count, trim;
    function page__author($author) {
        $author ??= _first($this->offsetGet('authors') ?? []);
        if (is_string($author ?? 0) && '@' === ($author[0] ?? 0) && ($file = _exist(LOT . D . 'user' . D . substr($author, 1) . '.{' . x() . '}', 1))) {
            return new User($file);
        }
        return $author;
    }
    function page__authors($authors) {
        if (!$authors) {
            return null;
        }
        $lot = [];
        foreach ($authors as $author) {
            if ($author = page__author($author)) {
                $author instanceof User ? ($lot[$author->name()] = $author) : ($lot[] = $author);
            }
        }
        return new Users($lot);
    }
    function page__user($user) {
        $user ??= _first($this->offsetGet('users') ?? []);
        // Get user name by ID
        if (is_int($user)) {
            $user = seek\name($user);
        }
        // Get user path by name
        if (is_string($user) && ($file = _exist(LOT . D . 'user' . D . $user . '.{' . x() . '}', 1))) {
            return new User($file);
        }
        return null; // User does not exist
    }
    function page__users($users) {
        if (!$users) {
            return null;
        }
        $lot = [];
        foreach ($users as $user) {
            if ($user = page__user($user)) {
                $lot[$user->name()] = $user;
            }
        }
        return new Users($lot);
    }
    Hook::set('page.author', page__author(...), 2);
    Hook::set('page.authors', page__authors(...), 2);
    Hook::set('page.user', page__user(...), 2);
    Hook::set('page.users', page__users(...), 2);
    if ($part = part($path = trim($link->path ?? "", '/'))) {
        $path = substr($path, 0, -strlen('/' . $part));
    }
    $at = ($part ?? 0) - 1;
    $sub = trim($state->x->user->sub ?? 'user', '/');
    $sub_covert = trim($state->x->user->covert->sub ?? $sub, '/');
    // For `/user/…`
    if ('GET' === $_SERVER['REQUEST_METHOD'] && $sub !== $sub_covert && substr_count($path, '/') > 0 && !array_key_exists('exit', $_GET)) {
        $sub_covert = $sub;
    }
    if ($at < 0 && 0 === strpos($path . '/', $sub_covert . '/') && !_exist(LOT . D . 'page' . D . rawurldecode($path) . '.{' . x() . '}', 1)) {
        Hook::set('route', route(...), 90);
        Hook::set('route.user', route__user(...), 100);
        // A user does not need to exist in order to declare route query data. Given the subjective nature of this
        // method, it is up to the developer of the extension to keep track of the data for later use. It can then be
        // used across the route since Mecha lacks a native mechanism to collect route information.
        State::set([
            'is' => [
                'covert' => $sub !== $sub_covert,
                'user' => true
            ],
            'q' => [
                'user' => [
                    'name' => $path !== $sub_covert ? rawurldecode(substr(strstr($path, '/'), 1)) : null,
                    'part' => null
                ]
            ]
        ]);
    }
    function route($content, $path, $query, $hash) {
        if (null !== $content) {
            return $content;
        }
        return Hook::hit('route.user', [$content, null, $query, $hash]);
    }
    function route__user($content, $path, $query, $hash) {
        if (null !== $content) {
            return $content;
        }
        extract(_top(), EXTR_SKIP);
        $sub = trim($state->x->user->sub ?? 'user', '/');
        $sub_covert = trim($state->x->user->covert->sub ?? $sub, '/');
        $with_alert = isset($state->x->alert);
        // For `/user/…`
        if ($name = $state->q('user.name')) {
            $folder = LOT . D . 'user' . D . $name;
            if (!$file = _exist($folder . '.{' . x() . '}', 1)) {
                _top('t')[] = i('Error');
                return 404;
            }
            _top('page', $user = new User($file));
            _top('t')[] = i('User');
            _top('t')[] = $user->title;
            $token = $user->token ?? "";
            // Force log-out with `/user/:name?exit=:token`
            if ('GET' === $_SERVER['REQUEST_METHOD'] && ($exit = $_GET['exit'] ?? 0)) {
                $kick = $_GET['kick'] ?? null;
                if ($token && $exit === $token) {
                    _cookie('user.name', "", -1);
                    _cookie('user.token', "", -1);
                    _delete($folder . D . '+' . D . 'try' . D . hash('xxh3', _ip() ?? P) . '.json');
                    _delete($folder . D . '+' . D . 'token.txt');
                    $with_alert && Alert::success('Logged out.');
                    // Trigger the hook
                    Hook::hit('on.user.exit', [$file], $user);
                } else {
                    $with_alert && Alert::error('Invalid token.');
                }
                // Redirect to the log-in page (by default)
                _kick($kick ?? $link->base('/' . $sub_covert, [
                    'exit' => false,
                    'kick' => false
                ], true));
            }
            State::set('is.active', $name === _cookie('user.name'));
            return 200;
        }
        // For `/user`
        $count = q(g($folder = LOT . D . 'user', x()));
        if ('POST' !== $_SERVER['REQUEST_METHOD']) {
            if (isset($state->x->asset)) {
                Asset::set(__DIR__ . D . 'index' . (defined('TEST') && TEST ? '.' : '.min.') . 'css', 20.1);
            }
            _top('t')[] = i(0 === $count ? 'Create' : (isset($user) && $user->exist ? 'Exit' : 'Enter'));
            return ['status' => 200, 'view' => 'user'];
        }
        $error = $valid = 0;
        $key = $_POST['key'] ?? "";
        $kick = $_POST['kick'] ?? null;
        $pass = $_POST['pass'] ?? "";
        $token = $_POST['token'] ?? null;
        // Has only 1 user
        if ("" === $key && 1 === $count) {
            // Set the `key` value to the only user if it is not present in the HTTP request. This will also entail the
            // elimination of the key field from the user’s log-in form. This way, the only user in the system only has
            // to enter their pass data to sign in.
            $key = pathinfo(g($folder, x())->key(), PATHINFO_FILENAME);
        }
        // Check token…
        if ("" === $token || !_check($token, 'user')) {
            $with_alert && Alert::error('Invalid token.');
            ++$error;
        // Check user key…
        } else if ("" === $key) {
            $with_alert && Alert::error('Please fill out the %s field.', 'Key');
            ++$error;
        // Check user pass…
        } else if ("" === $pass) {
            $with_alert && Alert::error('Please fill out the %s field.', 'Pass');
            ++$error;
        }
        // No user(s) yet. The form will be used to create the first user and will resemble a registration form, despite
        // having the same structure as the log-in form.
        if (0 === $count) {
            if (0 === $error) {
                $with_alert && Alert::info('Your %s is %s.', ['pass', '<em>' . $pass . '</em>']);
                $name = To::kebab(ltrim($key, '@')); // Force `foo-bar-baz` format
                $pass = password_hash($pass . '@' . $name, PASSWORD_DEFAULT);
                if (!is_dir($folder .= D . $name . D . '+')) {
                    mkdir($folder, 0775, true);
                }
                is_int(file_put_contents($file = $folder . D . 'pass.txt', $pass)) && chmod($file, 0600);
                is_int(file_put_contents($file = $folder . D . 'time.txt', date('Y-m-d H:i:s'))) && chmod($file, 0600);
                is_int(file_put_contents($file = $folder . D . 'token.txt', $token)) && chmod($file, 0600);
                is_int(file_put_contents($file = dirname($folder) . '.txt', To::page([
                    'content' => "",
                    'status' => 1
                ]))) && chmod($file, 0600);
                _cookie('user.name', $name, '+7 days');
                _cookie('user.token', $token, '+7 days');
                // Show success alert
                $with_alert && Alert::success('Logged in.');
                // Trigger the hook
                Hook::hit('on.user.start', [$file], new User($file));
                // Redirect to the user page (by default)
                _kick($kick ?? $link->base('/' . $sub_covert, [
                    'kick' => false
                ], true));
            }
            // Store form `key` to session
            _session('form.key', $key);
            _kick($link->base('/' . $sub_covert, true, true));
        }
        $file = _exist(($folder .= D . ($name = ltrim($key, '@'))) . '.{' . x() . '}', 1);
        $try_max = $state->x->user->try->max ?? 5;
        $try_now = (int) (_content($try_file = $folder . D . '+' . D . 'try' . \D . hash('xxh3', _ip() ?? P) . '.json') ?? 0);
        // Check for the log-in attempt quota. It should continue to reject the attempt, even after it successfully
        // figures out the user’s pass value.
        if ($try_now >= $try_max) {
            // Clear all previous alert(s)…
            $with_alert && Alert::let();
            if (defined('TEST') && TEST) {
                $path = strtr(dirname($try_file, 3), [PATH . D => '.' . D]) . D . $name[0] . str_repeat('&#x2022;', strlen($name) - 1) . D . '+' . D . 'try' . D . basename($try_file);
                if (function_exists('_abort')) {
                    _status(403);
                    _abort(i('Please delete the %s file to enter.', '<code>' . $path . '</code>'));
                }
                _kick('/');
            }
            $with_alert && Alert::error('Too many failed attempts.');
            _kick($link->base('/' . $sub_covert, true, true));
        }
        if (0 === $error) {
            // Check if user already exists…
            if (is_file($file)) {
                // Reset pass by deleting the `pass.txt` file manually, then log-in with the new pass!
                if (!is_file($f = $folder . \D . '+' . \D . 'pass.txt')) {
                    is_int(file_put_contents($f, password_hash($pass . '@' . $name, PASSWORD_DEFAULT))) && chmod($f, 0600);
                    $with_alert && Alert::info('Your %s is %s.', ['pass', '<em>' . $pass . '</em>']);
                }
                // Validate pass hash…
                if (password_get_info($p = file_get_contents($f))['algo'] ?? 0) {
                    $valid = password_verify($pass . '@' . $name, $p);
                // Validate pass text…
                } else {
                    $valid = $pass === $p;
                }
                // Is valid, then…
                if ($valid) {
                    // Use the stored token value from another device if exists
                    // e.g. the user has not decided to log-out on that device yet
                    if (is_file($f = $folder . D . '+' . D . 'token.txt')) {
                        $token = file_get_contents($f);
                    // Create the token file
                    } else {
                        is_int(file_put_contents($f, $token)) && chmod($f, 0600);
                    }
                    _cookie('user.name', $name, '+7 days');
                    _cookie('user.token', $token, '+7 days');
                    // Clear all previous alert(s)
                    $with_alert && Alert::let();
                    // Show success alert
                    $with_alert && Alert::success('Logged in.');
                    // Trigger the hook
                    Hook::hit('on.user.enter', [$file], new User($file));
                    // Remove the log-in attempt log
                    _delete($try_file);
                    // Redirect to the home page (by default)
                    _kick($kick ?? $link->base('/', [
                        'kick' => false
                    ], true));
                }
            }
            $with_alert && Alert::error('Invalid key or pass.');
            ++$error;
        }
        if ($error > 0) {
            // Store form `key` to session
            _session('form.key', $key);
            if (is_file($file)) {
                // Show remaining log-in attempt quota
                $with_alert && Alert::info('Try again for %d more time' . (1 === ($v = $try_max - $try_now) ? "" : 's') . '.', $v);
                // Record log-in attempt
                is_int(file_put_contents($try_file, (string) ($try_now + 1))) && chmod($try_file, 0600);
                // Trigger the hook
                Hook::hit('on.user.try', [$file, $try_now, $try_max], new User($file));
            }
        }
        _kick($link->base('/' . $sub_covert, true, true));
    }
}