<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth_check.php';

$userId = $_SESSION['user_id'];
$pdo = get_pdo_connection();

$viewMode = ($_GET['view'] ?? 'tile') === 'list' ? 'list' : 'tile';
$sortBy = $_GET['sort'] ?? 'updated_at';
$search = trim($_GET['q'] ?? '');

$allowedSorts = [
    'updated_at' => 'b.updated_at DESC',
    'name' => 'b.name ASC',
    'board_master' => 'board_master_name ASC',
];
$orderClause = $allowedSorts[$sortBy] ?? $allowedSorts['updated_at'];

$sql = "SELECT b.id, b.name, b.description, b.updated_at, u.username AS board_master_name
        FROM boards b
        INNER JOIN board_members bm ON bm.board_id = b.id AND bm.user_id = :user_id
        LEFT JOIN cms_users u ON u.id = b.board_master_user_id
        WHERE 1=1";

$params = ['user_id' => $userId];

if ($search !== '') {
    $sql .= " AND b.name LIKE :search";
    $params['search'] = '%' . $search . '%';
}

$sql .= " ORDER BY " . $orderClause;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$boards = $stmt->fetchAll();

function buildQuery($overrides, $currentView, $currentSort, $currentSearch) {
    $params = array_merge([
        'view' => $currentView,
        'sort' => $currentSort,
        'q' => $currentSearch,
    ], $overrides);
    return '?' . http_build_query($params);
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Boards</title>
</head>
<body>

<div style="display:flex;justify-content:space-between;align-items:center;">
    <h1>Your boards</h1>
    <a href="create_board.php">Add board</a>
</div>

<form method="get" style="display:flex;gap:8px;align-items:center;">
    <input type="hidden" name="view" value="<?php echo htmlspecialchars($viewMode); ?>">
    <input type="text" name="q" placeholder="Search boards" value="<?php echo htmlspecialchars($search); ?>">
    <select name="sort" onchange="this.form.submit()">
        <option value="updated_at" <?php echo $sortBy === 'updated_at' ? 'selected' : ''; ?>>Last updated</option>
        <option value="name" <?php echo $sortBy === 'name' ? 'selected' : ''; ?>>Board name</option>
        <option value="board_master" <?php echo $sortBy === 'board_master' ? 'selected' : ''; ?>>Board master</option>
    </select>
    <button type="submit">Search</button>
</form>

<div>
    <a href="<?php echo htmlspecialchars(buildQuery(['view' => 'tile'], $viewMode, $sortBy, $search)); ?>">Tile view</a>
    |
    <a href="<?php echo htmlspecialchars(buildQuery(['view' => 'list'], $viewMode, $sortBy, $search)); ?>">List view</a>
</div>

<?php if (empty($boards)): ?>
    <p>No boards yet. Create your first board to get started.</p>
<?php elseif ($viewMode === 'tile'): ?>
    <div style="display:flex;flex-wrap:wrap;gap:16px;">
        <?php foreach ($boards as $board): ?>
            <div style="border:1px solid #ccc;border-radius:8px;padding:12px;width:220px;">
                <a href="board.php?id=<?php echo (int)$board['id']; ?>"><strong><?php echo htmlspecialchars($board['name']); ?></strong></a>
                <p style="font-size:13px;color:#666;">Board master: <?php echo htmlspecialchars($board['board_master_name'] ?? 'Unknown'); ?></p>
                <p style="font-size:12px;color:#999;">Updated <?php echo htmlspecialchars($board['updated_at']); ?></p>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <table style="width:100%;border-collapse:collapse;">
        <tr style="text-align:left;border-bottom:1px solid #ccc;">
            <th>Board name</th>
            <th>Board master</th>
            <th>Last updated</th>
        </tr>
        <?php foreach ($boards as $board): ?>
        <tr style="border-bottom:1px solid #eee;">
            <td><a href="board.php?id=<?php echo (int)$board['id']; ?>"><?php echo htmlspecialchars($board['name']); ?></a></td>
            <td><?php echo htmlspecialchars($board['board_master_name'] ?? 'Unknown'); ?></td>
            <td><?php echo htmlspecialchars($board['updated_at']); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

</body>
</html>
