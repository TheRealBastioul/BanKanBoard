<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/board_data.php';
require_once __DIR__ . '/includes/theme_data.php';

$userId = $_SESSION['user_id'];
$boardId = (int)($_GET['id'] ?? 0);
$pdo = get_pdo_connection();

$membership = get_board_membership($pdo, $boardId, $userId);
if (!$membership) {
    http_response_code(403);
    die('You do not have access to this board.');
}
$currentRole = $membership['role'];
$canManage = role_can_manage_board_content($currentRole);

$boardStmt = $pdo->prepare('SELECT id, name, description FROM boards WHERE id = ?');
$boardStmt->execute([$boardId]);
$board = $boardStmt->fetch();
if (!$board) {
    http_response_code(404);
    die('Board not found.');
}

$membersStmt = $pdo->prepare(
    'SELECT cms_users.id, cms_users.username FROM board_members
     INNER JOIN cms_users ON cms_users.id = board_members.user_id
     WHERE board_members.board_id = ? ORDER BY cms_users.username ASC'
);
$membersStmt->execute([$boardId]);
$boardMembers = $membersStmt->fetchAll();

$columnsStmt = $pdo->prepare('SELECT id, name, position FROM columns_table WHERE board_id = ? ORDER BY position ASC');
$columnsStmt->execute([$boardId]);
$columns = $columnsStmt->fetchAll();

$cardsByColumn = [];
if (!empty($columns)) {
    $columnIds = array_column($columns, 'id');
    $placeholders = implode(',', array_fill(0, count($columnIds), '?'));

    $cardsStmt = $pdo->prepare(
        "SELECT cards.id, cards.column_id, cards.title, cards.created_date, cards.due_date,
                cards.priority_color, cards.project_id, cards.owner_user_id,
                projects.name AS project_name, projects.text_color AS project_text_color, projects.bg_color AS project_bg_color,
                owner.username AS owner_username,
                (SELECT COUNT(*) FROM checklist_items WHERE checklist_items.card_id = cards.id) AS checklist_total,
                (SELECT COUNT(*) FROM checklist_items WHERE checklist_items.card_id = cards.id AND is_checked = 1) AS checklist_done
         FROM cards
         LEFT JOIN projects ON projects.id = cards.project_id
         LEFT JOIN cms_users owner ON owner.id = cards.owner_user_id
         WHERE cards.column_id IN ($placeholders)
         ORDER BY cards.position ASC"
    );
    $cardsStmt->execute($columnIds);
    $allCards = $cardsStmt->fetchAll();

    $cardIds = array_column($allCards, 'id');
    $categoriesByCard = [];
    if (!empty($cardIds)) {
        $cardPlaceholders = implode(',', array_fill(0, count($cardIds), '?'));
        $catStmt = $pdo->prepare(
            "SELECT card_categories.card_id, categories.id, categories.name, categories.text_color, categories.bg_color
             FROM card_categories
             INNER JOIN categories ON categories.id = card_categories.category_id
             WHERE card_categories.card_id IN ($cardPlaceholders)"
        );
        $catStmt->execute($cardIds);
        foreach ($catStmt->fetchAll() as $row) {
            $categoriesByCard[$row['card_id']][] = $row;
        }
    }

    foreach ($allCards as $card) {
        $card['categories'] = $categoriesByCard[$card['id']] ?? [];
        $card['theme'] = get_card_theme($pdo, $card['id']);
        $cardsByColumn[$card['column_id']][] = $card;
    }
}

foreach ($columns as &$columnRef) {
    $columnRef['theme'] = get_column_theme($pdo, $columnRef['id']);
}
unset($columnRef);

$csrfToken = csrf_token();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title><?php echo htmlspecialchars($board['name']); ?></title>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter&family=Roboto&family=Open+Sans&family=Lato&family=Montserrat&family=Poppins&family=Nunito&family=Merriweather&family=Playfair+Display&family=Source+Code+Pro&display=swap" rel="stylesheet">
    <style>
        body { font-family: sans-serif; }
        .columns-wrap { display: flex; gap: 16px; align-items: flex-start; }
        .column { min-width: 240px; max-width: 240px; border-radius: 8px; padding: 10px; }
        .column-header { display: flex; justify-content: space-between; align-items: center; }
        .column-title { cursor: grab; }
        .card-list { min-height: 20px; }
        .card-item { border-radius: 6px; padding: 8px; margin-top: 8px; border: 1px solid #ddd; position: relative; cursor: pointer; }
        .card-top-row { display: flex; justify-content: space-between; font-size: 11px; color: #888; }
        .card-title { font-size: 13px; margin: 4px 0; }
        .card-footer-row { display: flex; justify-content: space-between; align-items: center; margin-top: 6px; }
        .tag { font-size: 10px; padding: 2px 6px; border-radius: 999px; display: inline-flex; align-items: center; gap: 4px; margin-right: 4px; margin-bottom: 4px; cursor: pointer; }
        .tag-remove { cursor: pointer; font-weight: bold; }
        .priority-swatch { width: 16px; height: 16px; border-radius: 50%; border: 1px solid #999; padding: 0; -webkit-appearance: none; appearance: none; }
        .priority-swatch::-webkit-color-swatch-wrapper { padding: 0; border-radius: 50%; }
        .priority-swatch::-webkit-color-swatch { border: none; border-radius: 50%; }
        .drag-handle { cursor: grab; color: #999; }
        .add-card-btn, .add-column-btn { width: 100%; padding: 6px; margin-top: 8px; cursor: pointer; }
        .menu-wrap { position: relative; display: inline-block; }
        .menu-popover { display: none; position: absolute; top: 100%; right: 0; background: #fff; border: 1px solid #ccc; border-radius: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.15); z-index: 50; min-width: 130px; }
        .menu-popover button { display: block; width: 100%; text-align: left; padding: 6px 10px; border: none; background: none; cursor: pointer; }
        .menu-popover button:hover { background: #f5f5f5; }
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); align-items: center; justify-content: center; z-index: 100; }
        .modal-box { background: #fff; border-radius: 8px; padding: 20px; width: 420px; max-height: 85vh; overflow-y: auto; }
        .checklist-item { display: flex; align-items: center; gap: 6px; }
        .checklist-item.checked span.item-text { text-decoration: line-through; color: #999; }
        .autocomplete-wrap { position: relative; }
        .autocomplete-list { display: none; position: absolute; top: 100%; left: 0; right: 0; background: #fff; border: 1px solid #ccc; border-radius: 4px; max-height: 140px; overflow-y: auto; z-index: 60; }
        .autocomplete-list div { padding: 6px 8px; cursor: pointer; }
        .autocomplete-list div:hover { background: #f5f5f5; }
        .modal-footer { display: flex; gap: 8px; margin-top: 16px; border-top: 1px solid #eee; padding-top: 12px; }
    </style>
</head>
<body>

<p><a href="dashboard.php">Back to boards</a></p>
<div style="display:flex;justify-content:space-between;align-items:center;">
    <div>
        <h1><?php echo htmlspecialchars($board['name']); ?></h1>
        <?php if (!empty($board['description'])): ?>
            <p><?php echo htmlspecialchars($board['description']); ?></p>
        <?php endif; ?>
        <p style="color:#666;font-size:13px;">Your role: <?php echo htmlspecialchars($currentRole); ?></p>
    </div>
    <div>
        <button type="button" onclick="document.getElementById('template-modal-overlay').style.display='flex'">Templates</button>
        <button type="button" onclick="document.getElementById('history-modal-overlay').style.display='flex'">History</button>
    </div>
</div>

<div class="columns-wrap" id="columns-wrap">
    <?php foreach ($columns as $column):
        $ct = $column['theme'];
        $colStyle = $ct ? sprintf('background:%s;border:1px solid %s;color:%s;', htmlspecialchars($ct['background_color'] ?: '#f0f0f0'), htmlspecialchars($ct['border_color'] ?: '#ccc'), htmlspecialchars($ct['text_color'] ?: '#000')) : 'background:#f0f0f0;';
    ?>
        <div class="column" data-column-id="<?php echo (int)$column['id']; ?>" style="<?php echo $colStyle; ?>">
            <div class="column-header">
                <strong class="column-title drag-handle"><?php echo htmlspecialchars($column['name']); ?></strong>
                <?php if ($canManage): ?>
                <div class="menu-wrap">
                    <button type="button" onclick="toggleMenu(this)">&#8942;</button>
                    <div class="menu-popover">
                        <button type="button" onclick="deleteColumn(<?php echo (int)$column['id']; ?>)">Delete column</button>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="card-list" data-column-id="<?php echo (int)$column['id']; ?>">
                <?php foreach ($cardsByColumn[$column['id']] ?? [] as $card):
                    $cardTheme = $card['theme'];
                    $styleParts = [];
                    if ($cardTheme) {
                        if (!empty($cardTheme['background_color'])) $styleParts[] = 'background:' . htmlspecialchars($cardTheme['background_color']);
                        if (!empty($cardTheme['border_color'])) $styleParts[] = 'border-color:' . htmlspecialchars($cardTheme['border_color']);
                        if (!empty($cardTheme['border_style'])) $styleParts[] = 'border-style:' . htmlspecialchars($cardTheme['border_style']);
                        if (isset($cardTheme['border_radius']) && $cardTheme['border_radius'] !== null) $styleParts[] = 'border-radius:' . (int)$cardTheme['border_radius'] . 'px';
                        if (!empty($cardTheme['shadow_color']) && isset($cardTheme['shadow_offset_x']) && isset($cardTheme['shadow_offset_y'])) {
                            $styleParts[] = 'box-shadow:' . (int)$cardTheme['shadow_offset_x'] . 'px ' . (int)$cardTheme['shadow_offset_y'] . 'px 0 ' . htmlspecialchars($cardTheme['shadow_color']);
                        }
                        if (!empty($cardTheme['text_color'])) $styleParts[] = 'color:' . htmlspecialchars($cardTheme['text_color']);
                        if (!empty($cardTheme['font_family'])) $styleParts[] = "font-family:'" . htmlspecialchars($cardTheme['font_family']) . "'";
                        if (!empty($cardTheme['font_size'])) $styleParts[] = 'font-size:' . (int)$cardTheme['font_size'] . 'px';
                        if (!empty($cardTheme['text_decoration'])) $styleParts[] = 'text-decoration:' . htmlspecialchars($cardTheme['text_decoration']);
                        if (!empty($cardTheme['text_transform'])) $styleParts[] = 'text-transform:' . htmlspecialchars($cardTheme['text_transform']);
                        if (isset($cardTheme['letter_spacing']) && $cardTheme['letter_spacing'] !== null) $styleParts[] = 'letter-spacing:' . htmlspecialchars($cardTheme['letter_spacing']) . 'px';
                    }
                    if (empty($styleParts) || strpos(implode(',', $styleParts), 'background:') === false) $styleParts[] = 'background:#fff';
                    $cardStyle = implode(';', $styleParts) . ';';
                    $canQuickEdit = $canManage || ((int)($card['owner_user_id'] ?? 0) === $userId);
                ?>
                    <div class="card-item" data-card-id="<?php echo (int)$card['id']; ?>" data-can-edit="<?php echo $canQuickEdit ? '1' : '0'; ?>" style="<?php echo $cardStyle; ?>" onclick="if(!event.target.closest('.no-view-click')){openCardView(<?php echo (int)$card['id']; ?>)}">
                        <div class="card-top-row">
                            <span class="drag-handle card-drag-handle no-view-click">&#8942;&#8942;</span>
                            <span><?php echo htmlspecialchars($card['created_date']); ?></span>
                            <span><?php echo $card['due_date'] ? 'Due ' . htmlspecialchars($card['due_date']) : ''; ?></span>
                        </div>
                        <div class="card-title"><?php echo htmlspecialchars($card['title']); ?></div>
                        <?php if (!empty($card['categories']) || !empty($card['project_name'])): ?>
                        <div>
                            <?php foreach ($card['categories'] as $cat): ?>
                                <span class="tag <?php echo $canQuickEdit ? 'no-view-click' : ''; ?>" style="color:<?php echo htmlspecialchars($cat['text_color']); ?>;background:<?php echo htmlspecialchars($cat['bg_color']); ?>;"
                                    <?php if ($canQuickEdit): ?>onclick="openSwatchPopover(event, {type:'category', id:<?php echo (int)$cat['id']; ?>}, '<?php echo htmlspecialchars($cat['text_color']); ?>', '<?php echo htmlspecialchars($cat['bg_color']); ?>')"<?php endif; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </span>
                            <?php endforeach; ?>
                            <?php if (!empty($card['project_name'])): ?>
                                <span class="tag <?php echo $canQuickEdit ? 'no-view-click' : ''; ?>" style="color:<?php echo htmlspecialchars($card['project_text_color']); ?>;background:<?php echo htmlspecialchars($card['project_bg_color']); ?>;"
                                    <?php if ($canQuickEdit): ?>onclick="openSwatchPopover(event, {type:'project', id:<?php echo (int)$card['project_id']; ?>}, '<?php echo htmlspecialchars($card['project_text_color']); ?>', '<?php echo htmlspecialchars($card['project_bg_color']); ?>')"<?php endif; ?>>
                                    <?php echo htmlspecialchars($card['project_name']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        <div class="card-footer-row">
                            <span style="font-size:11px;">&#9776; <?php echo (int)$card['checklist_done']; ?>/<?php echo (int)$card['checklist_total']; ?></span>
                            <?php if ($canQuickEdit): ?>
                            <input type="color" class="priority-swatch no-view-click" value="<?php echo htmlspecialchars($card['priority_color'] ?: '#cccccc'); ?>" onchange="updatePriority(<?php echo (int)$card['id']; ?>, this.value)">
                            <?php else: ?>
                            <span class="priority-swatch" style="background:<?php echo htmlspecialchars($card['priority_color'] ?: '#cccccc'); ?>;display:inline-block;"></span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <button type="button" class="add-card-btn" onclick="openCardAdd(<?php echo (int)$column['id']; ?>)">+</button>
        </div>
    <?php endforeach; ?>

    <div style="min-width:220px;">
        <button type="button" class="add-column-btn" onclick="openColumnModal()">+ Add column</button>
    </div>
</div>

<?php require __DIR__ . '/components/card_modal.php'; ?>
<?php require __DIR__ . '/components/column_modal.php'; ?>
<?php require __DIR__ . '/components/template_panel.php'; ?>
<?php require __DIR__ . '/components/history_panel.php'; ?>

<script>
const boardId = <?php echo (int)$boardId; ?>;
const csrfToken = <?php echo json_encode($csrfToken); ?>;
const currentUserIsTeamMember = <?php echo json_encode($currentRole === 'team_member'); ?>;
const currentUserId = <?php echo (int)$userId; ?>;

function postAction(url, data) {
    return fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(Object.assign({ csrf_token: csrfToken, board_id: boardId }, data))
    }).then(r => r.json());
}

function toggleMenu(button) {
    const popover = button.nextElementSibling;
    const isOpen = popover.style.display === 'block';
    document.querySelectorAll('.menu-popover').forEach(function(p) { p.style.display = 'none'; });
    popover.style.display = isOpen ? 'none' : 'block';
}
document.addEventListener('click', function(evt) {
    if (!evt.target.closest('.menu-wrap')) {
        document.querySelectorAll('.menu-popover').forEach(function(p) { p.style.display = 'none'; });
    }
});

function deleteColumn(columnId) {
    if (!confirm('Delete this column and all its cards?')) return;
    postAction('column_actions.php', { action: 'delete_column', column_id: columnId }).then(res => {
        if (res.success) { location.reload(); } else { alert(res.error); }
    });
}

function updatePriority(cardId, color) {
    postAction('card_actions.php', { action: 'update_priority_color', card_id: cardId, color: color }).then(res => {
        if (res.success) { location.reload(); } else { alert(res.error); }
    });
}

new Sortable(document.getElementById('columns-wrap'), {
    handle: '.column-title',
    animation: 150,
    onEnd: function() {
        const columnIds = Array.from(document.querySelectorAll('.column')).map(el => el.dataset.columnId);
        postAction('column_actions.php', { action: 'reorder_columns', column_ids: columnIds });
    }
});

document.querySelectorAll('.card-list').forEach(function(list) {
    new Sortable(list, {
        group: 'cards-board-' + boardId,
        handle: '.card-drag-handle',
        animation: 150,
        onEnd: function(evt) {
            const targetColumnId = evt.to.dataset.columnId;
            const cardIds = Array.from(evt.to.querySelectorAll('.card-item')).map(el => el.dataset.cardId);
            postAction('card_actions.php', { action: 'reorder_cards', column_id: targetColumnId, card_ids: cardIds });
        }
    });
});
</script>

</body>
</html>
