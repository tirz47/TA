<?php
// Simple password protection
define('DB_VIEWER_PASSWORD', 'konsistenku2024');
define('SQLITE_PATH', __DIR__ . '/../database/database.sqlite');

session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
    if ($_POST['password'] === DB_VIEWER_PASSWORD) {
        $_SESSION['dbviewer_auth'] = true;
    } else {
        $error = 'Password salah.';
    }
}

if (isset($_POST['logout'])) {
    session_destroy();
    header('Location: dbviewer.php');
    exit;
}

if (!isset($_SESSION['dbviewer_auth'])) {
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>DB Viewer - Login</title>
        <style>
            body { font-family: sans-serif; background: #f3f4f6; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
            .box { background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,.1); width: 300px; }
            h2 { margin: 0 0 1.5rem; color: #111; font-size: 1.2rem; }
            input[type=password] { width: 100%; padding: .6rem .8rem; border: 1px solid #d1d5db; border-radius: 6px; font-size: 1rem; box-sizing: border-box; }
            button { margin-top: 1rem; width: 100%; padding: .7rem; background: #4f46e5; color: white; border: none; border-radius: 6px; font-size: 1rem; cursor: pointer; }
            button:hover { background: #4338ca; }
            .error { color: #dc2626; margin-top: .5rem; font-size: .9rem; }
        </style>
    </head>
    <body>
        <div class="box">
            <h2>🔐 Database Viewer</h2>
            <form method="POST">
                <input type="password" name="password" placeholder="Masukkan password" autofocus>
                <?php if (!empty($error)): ?>
                    <div class="error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <button type="submit">Masuk</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Connected — load Adminer with SQLite pre-selected
$_GET['sqlite'] = '';
$_GET['db'] = SQLITE_PATH;

function adminer_object() {
    class AdminerSQLite extends Adminer {
        function login($login, $password) { return true; }
        function name() { return 'KonsistenKu — DB Viewer'; }
        function credentials() {
            return ['', '', ''];
        }
        function database() {
            return SQLITE_PATH;
        }
        function databases($flush = true) {
            return [SQLITE_PATH];
        }
        function headers() {}
    }
    return new AdminerSQLite();
}

ob_start();
include __DIR__ . '/adminer.php';
$content = ob_get_clean();

// Inject logout button
$content = str_replace(
    '</body>',
    '<form method="POST" style="position:fixed;top:10px;right:10px;z-index:9999">
        <button name="logout" value="1" style="background:#dc2626;color:white;border:none;padding:.4rem .8rem;border-radius:5px;cursor:pointer;font-size:.85rem">Logout</button>
    </form></body>',
    $content
);

echo $content;
