<?php
/**
 * KonsistenKu — Simple Database Viewer
 * Password-protected SQLite browser (no external libraries)
 */

define('DB_PASSWORD', 'konsistenku2024');
define('DB_PATH', __DIR__ . '/../database/database.sqlite');
define('PER_PAGE', 25);

session_start();

// --- Auth ---
if (isset($_POST['logout'])) { session_destroy(); redirect('dbviewer.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
    if ($_POST['password'] === DB_PASSWORD) {
        $_SESSION['dbviewer'] = true;
        redirect('dbviewer.php' . ($_GET ? '?' . http_build_query($_GET) : ''));
    }
    $error = 'Password salah.';
}

if (empty($_SESSION['dbviewer'])) { showLogin($error ?? null); exit; }

// --- DB ---
try {
    $pdo = new PDO('sqlite:' . DB_PATH, '', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    die('<p style="color:red;font-family:sans-serif;padding:2rem">Gagal buka database: ' . $e->getMessage() . '</p>');
}

// Get all tables
$tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")
               ->fetchAll(PDO::FETCH_COLUMN);

$activeTable = $_GET['table'] ?? ($tables[0] ?? null);
$page        = max(1, (int)($_GET['page'] ?? 1));
$search      = trim($_GET['search'] ?? '');
$action      = $_GET['action'] ?? 'browse';

$tableData   = [];
$columns     = [];
$totalRows   = 0;
$structure   = [];

if ($activeTable && in_array($activeTable, $tables)) {
    // Table columns
    $cols = $pdo->query("PRAGMA table_info(" . quote($activeTable) . ")")->fetchAll();
    $columns = array_column($cols, 'name');
    $structure = $cols;

    if ($action === 'browse') {
        // Build WHERE for search
        $where = '';
        $params = [];
        if ($search !== '' && count($columns) > 0) {
            $parts = array_map(fn($c) => quote($c) . " LIKE :search_$c", $columns);
            $where = 'WHERE ' . implode(' OR ', $parts);
            foreach ($columns as $c) $params[":search_$c"] = "%$search%";
        }

        $countSql = "SELECT COUNT(*) FROM " . quote($activeTable) . " $where";
        $stmt = $pdo->prepare($countSql);
        $stmt->execute($params);
        $totalRows = (int) $stmt->fetchColumn();

        $offset  = ($page - 1) * PER_PAGE;
        $dataSql = "SELECT * FROM " . quote($activeTable) . " $where LIMIT " . PER_PAGE . " OFFSET $offset";
        $stmt = $pdo->prepare($dataSql);
        $stmt->execute($params);
        $tableData = $stmt->fetchAll();
    }
}

$totalPages = $totalRows > 0 ? ceil($totalRows / PER_PAGE) : 1;

function quote($name) { return '"' . str_replace('"', '""', $name) . '"'; }
function redirect($url) { header('Location: ' . $url); exit; }
function qs($extra = []) {
    $params = array_merge(['table' => $_GET['table'] ?? '', 'search' => $_GET['search'] ?? ''], $extra);
    return '?' . http_build_query(array_filter($params, fn($v) => $v !== ''));
}

function showLogin($error) { ?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>DB Viewer</title>
<style>
*{box-sizing:border-box}
body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;background:#f1f5f9;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
.card{background:#fff;padding:2rem;border-radius:10px;box-shadow:0 4px 20px rgba(0,0,0,.08);width:320px}
h2{margin:0 0 1.5rem;font-size:1.1rem;color:#1e293b}
input{width:100%;padding:.65rem .9rem;border:1px solid #e2e8f0;border-radius:6px;font-size:.95rem;outline:none;transition:border .15s}
input:focus{border-color:#6366f1}
button{margin-top:.9rem;width:100%;padding:.7rem;background:#6366f1;color:#fff;border:none;border-radius:6px;font-size:.95rem;cursor:pointer;font-weight:500}
button:hover{background:#4f46e5}
.err{color:#dc2626;font-size:.85rem;margin-top:.5rem}
</style></head>
<body>
<div class="card">
    <h2>Database Viewer — KonsistenKu</h2>
    <form method="POST">
        <input type="password" name="password" placeholder="Password" autofocus>
        <?php if ($error): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <button type="submit">Masuk</button>
    </form>
</div>
</body></html>
<?php }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>DB Viewer — KonsistenKu</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;background:#f1f5f9;color:#1e293b;font-size:.875rem}
a{color:#6366f1;text-decoration:none}
a:hover{text-decoration:underline}

/* Layout */
.layout{display:flex;height:100vh;overflow:hidden}
.sidebar{width:220px;min-width:220px;background:#1e293b;color:#cbd5e1;overflow-y:auto;display:flex;flex-direction:column}
.sidebar-header{padding:1rem 1.2rem;font-weight:700;font-size:.95rem;color:#fff;border-bottom:1px solid #334155;flex-shrink:0}
.sidebar-header small{display:block;font-weight:400;font-size:.75rem;color:#94a3b8;margin-top:.15rem}
.table-list{list-style:none;padding:.5rem 0;flex:1}
.table-list li a{display:flex;align-items:center;justify-content:space-between;padding:.45rem 1.2rem;color:#cbd5e1;font-size:.825rem;border-left:3px solid transparent;transition:background .1s}
.table-list li a:hover{background:#334155;text-decoration:none;color:#fff}
.table-list li.active a{background:#334155;border-left-color:#6366f1;color:#fff}
.table-list .badge{background:#334155;color:#94a3b8;font-size:.7rem;padding:.1rem .4rem;border-radius:999px}
.table-list li.active .badge{background:#6366f1;color:#fff}
.sidebar-footer{padding:.8rem 1.2rem;border-top:1px solid #334155;flex-shrink:0}
.sidebar-footer form button{background:transparent;border:1px solid #475569;color:#94a3b8;padding:.35rem .8rem;border-radius:5px;cursor:pointer;font-size:.8rem;width:100%}
.sidebar-footer form button:hover{background:#334155;color:#cbd5e1}

/* Main */
.main{flex:1;overflow:auto;display:flex;flex-direction:column}
.topbar{background:#fff;border-bottom:1px solid #e2e8f0;padding:.75rem 1.5rem;display:flex;align-items:center;gap:1rem;flex-shrink:0}
.topbar h1{font-size:1rem;font-weight:600;color:#1e293b;flex:1}
.tabs{display:flex;gap:.25rem}
.tabs a{padding:.4rem .9rem;border-radius:5px;font-size:.8rem;color:#64748b;font-weight:500}
.tabs a:hover{background:#f1f5f9;text-decoration:none}
.tabs a.active{background:#6366f1;color:#fff}
.search-form{display:flex;gap:.5rem}
.search-form input{padding:.4rem .8rem;border:1px solid #e2e8f0;border-radius:6px;font-size:.85rem;width:200px;outline:none}
.search-form input:focus{border-color:#6366f1}
.search-form button{padding:.4rem .9rem;background:#6366f1;color:#fff;border:none;border-radius:6px;cursor:pointer;font-size:.85rem}
.content{padding:1.5rem;flex:1}

/* Stats */
.stats{display:flex;gap:.75rem;margin-bottom:1rem;flex-wrap:wrap}
.stat{background:#fff;border:1px solid #e2e8f0;border-radius:8px;padding:.6rem 1rem;font-size:.8rem;color:#64748b}
.stat strong{display:block;font-size:1rem;color:#1e293b;font-weight:600}

/* Table */
.table-wrap{background:#fff;border:1px solid #e2e8f0;border-radius:8px;overflow:hidden}
table{width:100%;border-collapse:collapse;font-size:.825rem}
thead th{background:#f8fafc;padding:.6rem .9rem;text-align:left;font-weight:600;color:#475569;border-bottom:1px solid #e2e8f0;white-space:nowrap;font-size:.8rem}
tbody tr:hover{background:#fafbff}
tbody td{padding:.55rem .9rem;border-bottom:1px solid #f1f5f9;color:#334155;max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
tbody tr:last-child td{border-bottom:none}
.null{color:#94a3b8;font-style:italic}
.empty{padding:3rem;text-align:center;color:#94a3b8}

/* Pagination */
.pagination{display:flex;align-items:center;gap:.4rem;margin-top:1rem;flex-wrap:wrap}
.pagination a,.pagination span{padding:.35rem .65rem;border:1px solid #e2e8f0;border-radius:5px;font-size:.8rem;color:#475569}
.pagination a:hover{background:#f1f5f9;text-decoration:none}
.pagination .active{background:#6366f1;color:#fff;border-color:#6366f1}
.pagination .info{border:none;color:#94a3b8}

/* Structure */
.structure-table th{text-align:left;padding:.5rem .9rem;background:#f8fafc;color:#475569;font-size:.8rem;border-bottom:1px solid #e2e8f0}
.structure-table td{padding:.5rem .9rem;border-bottom:1px solid #f1f5f9;font-size:.825rem}
.pk-badge{background:#fef3c7;color:#92400e;font-size:.7rem;padding:.1rem .4rem;border-radius:4px;margin-left:.3rem}
.notnull{color:#059669;font-size:.75rem}
</style>
</head>
<body>
<div class="layout">

  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="sidebar-header">
      DB Viewer
      <small>KonsistenKu &middot; SQLite</small>
    </div>
    <ul class="table-list">
      <?php foreach ($tables as $t):
          $cnt = $pdo->query("SELECT COUNT(*) FROM " . quote($t))->fetchColumn();
          $isActive = $t === $activeTable;
      ?>
      <li class="<?= $isActive ? 'active' : '' ?>">
        <a href="?table=<?= urlencode($t) ?>"><?= htmlspecialchars($t) ?> <span class="badge"><?= number_format($cnt) ?></span></a>
      </li>
      <?php endforeach; ?>
    </ul>
    <div class="sidebar-footer">
      <form method="POST"><button type="submit" name="logout" value="1">Logout</button></form>
    </div>
  </aside>

  <!-- Main content -->
  <div class="main">
    <?php if ($activeTable): ?>
    <div class="topbar">
      <h1><?= htmlspecialchars($activeTable) ?></h1>
      <div class="tabs">
        <a href="<?= qs(['action' => 'browse', 'page' => 1]) ?>" class="<?= $action === 'browse' ? 'active' : '' ?>">Data</a>
        <a href="<?= qs(['action' => 'structure']) ?>" class="<?= $action === 'structure' ? 'active' : '' ?>">Struktur</a>
      </div>
      <?php if ($action === 'browse'): ?>
      <form class="search-form" method="GET">
        <input type="hidden" name="table" value="<?= htmlspecialchars($activeTable) ?>">
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari...">
        <button type="submit">Cari</button>
        <?php if ($search): ?><a href="?table=<?= urlencode($activeTable) ?>" style="font-size:.8rem;align-self:center">Reset</a><?php endif; ?>
      </form>
      <?php endif; ?>
    </div>

    <div class="content">

      <?php if ($action === 'browse'): ?>

      <!-- Stats -->
      <div class="stats">
        <div class="stat"><strong><?= number_format($totalRows) ?></strong><?= $search ? 'hasil pencarian' : 'total baris' ?></div>
        <div class="stat"><strong><?= count($columns) ?></strong> kolom</div>
        <div class="stat"><strong><?= $totalPages ?></strong> halaman</div>
      </div>

      <!-- Data table -->
      <div class="table-wrap">
        <?php if (empty($tableData)): ?>
          <div class="empty"><?= $search ? 'Tidak ada hasil untuk "' . htmlspecialchars($search) . '"' : 'Tabel kosong.' ?></div>
        <?php else: ?>
        <table>
          <thead><tr>
            <?php foreach ($columns as $col): ?>
            <th><?= htmlspecialchars($col) ?></th>
            <?php endforeach; ?>
          </tr></thead>
          <tbody>
            <?php foreach ($tableData as $row): ?>
            <tr>
              <?php foreach ($row as $val): ?>
              <td title="<?= htmlspecialchars((string)$val) ?>">
                <?php if (is_null($val)): ?>
                  <span class="null">NULL</span>
                <?php else: ?>
                  <?= htmlspecialchars(mb_strimwidth((string)$val, 0, 120, '…')) ?>
                <?php endif; ?>
              </td>
              <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>

      <!-- Pagination -->
      <?php if ($totalPages > 1): ?>
      <div class="pagination">
        <span class="info">Halaman <?= $page ?> dari <?= $totalPages ?></span>
        <?php if ($page > 1): ?>
          <a href="<?= qs(['page' => 1]) ?>">&laquo;</a>
          <a href="<?= qs(['page' => $page - 1]) ?>">&#8249;</a>
        <?php endif; ?>
        <?php
          $start = max(1, $page - 3);
          $end   = min($totalPages, $page + 3);
          for ($p = $start; $p <= $end; $p++):
        ?>
          <?php if ($p === $page): ?>
            <span class="active"><?= $p ?></span>
          <?php else: ?>
            <a href="<?= qs(['page' => $p]) ?>"><?= $p ?></a>
          <?php endif; ?>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
          <a href="<?= qs(['page' => $page + 1]) ?>">&#8250;</a>
          <a href="<?= qs(['page' => $totalPages]) ?>">&raquo;</a>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <?php elseif ($action === 'structure'): ?>

      <!-- Structure -->
      <div class="table-wrap">
        <table class="structure-table">
          <thead><tr>
            <th>#</th><th>Nama Kolom</th><th>Tipe</th><th>Nullable</th><th>Default</th>
          </tr></thead>
          <tbody>
          <?php foreach ($structure as $col): ?>
          <tr>
            <td><?= $col['cid'] ?></td>
            <td>
              <?= htmlspecialchars($col['name']) ?>
              <?php if ($col['pk']): ?><span class="pk-badge">PK</span><?php endif; ?>
            </td>
            <td><?= htmlspecialchars($col['type'] ?: '—') ?></td>
            <td><?= $col['notnull'] ? '<span class="notnull">NOT NULL</span>' : '<span class="null">NULL</span>' ?></td>
            <td><?= $col['dflt_value'] !== null ? htmlspecialchars($col['dflt_value']) : '<span class="null">—</span>' ?></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <?php endif; ?>
    </div>

    <?php else: ?>
    <div class="content"><div class="empty" style="margin-top:5rem">Pilih tabel di sidebar kiri.</div></div>
    <?php endif; ?>
  </div>

</div>
</body>
</html>
