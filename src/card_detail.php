<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/board_data.php';
require_once __DIR__ . '/includes/theme_data.php';

$userId = $_SESSION['user_id'];
$pdo = get_pdo_connection();

$cardId = (int)($_GET['card_id'] ?? 0);
$boardId = (int)($_GET['board_id'] ?? 0);

$membership = get_board_membership($pdo, $boardId, $userId);
if (!$membership) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'No access to this board.']);
    exit;
}

if (!card_belongs_to_board($pdo, $cardId, $boardId)) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Card not found.']);
    exit;
}

$cardStmt = $pdo->prepare(
    'SELECT cards.id, cards.title, cards.created_date, cards.due_date, cards.priority_color,
            cards.description, cards.project_id, cards.owner_user_id,
            projects.name AS project_name, projects.text_color AS project_text_color, projects.bg_color AS project_bg_color,
            owner.username AS owner_username
     FROM cards
     LEFT JOIN projects ON projects.id = cards.project_id
     LEFT JOIN cms_users owner ON owner.id = cards.owner_user_id
     WHERE cards.id = ?'
);
$cardStmt->execute([$cardId]);
$card = $cardStmt->fetch();

$checklistStmt = $pdo->prepare(
    'SELECT id, content, is_checked FROM checklist_items
     WHERE card_id = ? ORDER BY is_checked ASC, position ASC'
);
$checklistStmt->execute([$cardId]);
$checklist = $checklistStmt->fetchAll();

$categoriesStmt = $pdo->prepare(
    'SELECT categories.id, categories.name, categories.text_color, categories.bg_color
     FROM card_categories
     INNER JOIN categories ON categories.id = card_categories.category_id
     WHERE card_categories.card_id = ?'
);
$categoriesStmt->execute([$cardId]);
$categories = $categoriesStmt->fetchAll();

$currentUserId = (int)$userId;
$canManageCheck = in_array($membership['role'], ['board_master', 'admin', 'content_manager'], true);
$canQuickEdit = $canManageCheck || ((int)($card['owner_user_id'] ?? 0) === $currentUserId);

echo json_encode([
    'success' => true,
    'card' => $card,
    'checklist' => $checklist,
    'categories' => $categories,
    'theme' => get_card_theme($pdo, $cardId),
    'can_quick_edit' => $canQuickEdit,
]);
