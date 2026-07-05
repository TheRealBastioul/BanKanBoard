<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/board_data.php';

$userId = $_SESSION['user_id'];
$pdo = get_pdo_connection();

$input = json_decode(file_get_contents('php://input'), true) ?? [];

if (!csrf_verify($input['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Invalid session token.']);
    exit;
}

$action = $input['action'] ?? '';
$boardId = (int)($input['board_id'] ?? 0);

$membership = get_board_membership($pdo, $boardId, $userId);
if (!$membership) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'No access to this board.']);
    exit;
}
$role = $membership['role'];

function respond($data) {
    echo json_encode($data);
    exit;
}

switch ($action) {

    case 'add_card':
        $columnId = (int)($input['column_id'] ?? 0);
        $title = trim($input['title'] ?? '');
        $dueDate = trim($input['due_date'] ?? '');

        if (!column_belongs_to_board($pdo, $columnId, $boardId)) {
            respond(['success' => false, 'error' => 'Column does not belong to this board.']);
        }
        if ($title === '' || strlen($title) > 200) {
            respond(['success' => false, 'error' => 'Title must be between 1 and 200 characters.']);
        }
        if ($dueDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
            respond(['success' => false, 'error' => 'Invalid due date.']);
        }

        $posStmt = $pdo->prepare('SELECT COALESCE(MAX(position), -1) AS max_pos FROM cards WHERE column_id = ?');
        $posStmt->execute([$columnId]);
        $nextPos = $posStmt->fetch()['max_pos'] + 1;

        $insert = $pdo->prepare(
            'INSERT INTO cards (column_id, title, created_date, due_date, position) VALUES (?, ?, CURDATE(), ?, ?)'
        );
        $insert->execute([$columnId, $title, $dueDate ?: null, $nextPos]);

        respond(['success' => true, 'card_id' => $pdo->lastInsertId()]);
        break;

    case 'delete_card':
        $cardId = (int)($input['card_id'] ?? 0);

        if (!card_belongs_to_board($pdo, $cardId, $boardId)) {
            respond(['success' => false, 'error' => 'Card not found on this board.']);
        }

        if ($role === 'team_member') {
            $ownerStmt = $pdo->prepare('SELECT owner_user_id FROM cards WHERE id = ?');
            $ownerStmt->execute([$cardId]);
            $owner = $ownerStmt->fetch();
            if (!$owner || (int)$owner['owner_user_id'] !== $userId) {
                respond(['success' => false, 'error' => 'You do not have permission to delete this card.']);
            }
        }

        $delete = $pdo->prepare('DELETE FROM cards WHERE id = ?');
        $delete->execute([$cardId]);

        respond(['success' => true]);
        break;

    case 'reorder_cards':
        $columnId = (int)($input['column_id'] ?? 0);
        $cardIds = $input['card_ids'] ?? [];

        if (!column_belongs_to_board($pdo, $columnId, $boardId)) {
            respond(['success' => false, 'error' => 'Column does not belong to this board.']);
        }

        $update = $pdo->prepare('UPDATE cards SET column_id = ?, position = ? WHERE id = ?');
        foreach ($cardIds as $index => $cardId) {
            if (!card_belongs_to_board($pdo, (int)$cardId, $boardId)) {
                continue;
            }
            $update->execute([$columnId, $index, (int)$cardId]);
        }

        respond(['success' => true]);
        break;

    case 'update_title':
        $cardId = (int)($input['card_id'] ?? 0);
        $title = trim($input['title'] ?? '');

        if (!card_belongs_to_board($pdo, $cardId, $boardId)) {
            respond(['success' => false, 'error' => 'Card not found.']);
        }
        if ($title === '' || strlen($title) > 200) {
            respond(['success' => false, 'error' => 'Title must be between 1 and 200 characters.']);
        }

        $update = $pdo->prepare('UPDATE cards SET title = ? WHERE id = ?');
        $update->execute([$title, $cardId]);
        respond(['success' => true]);
        break;

    case 'update_due_date':
        $cardId = (int)($input['card_id'] ?? 0);
        $dueDate = trim($input['due_date'] ?? '');

        if (!card_belongs_to_board($pdo, $cardId, $boardId)) {
            respond(['success' => false, 'error' => 'Card not found.']);
        }
        if ($dueDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
            respond(['success' => false, 'error' => 'Invalid due date.']);
        }

        $update = $pdo->prepare('UPDATE cards SET due_date = ? WHERE id = ?');
        $update->execute([$dueDate ?: null, $cardId]);
        respond(['success' => true]);
        break;

    case 'update_priority_color':
        $cardId = (int)($input['card_id'] ?? 0);
        $color = trim($input['color'] ?? '');

        if (!card_belongs_to_board($pdo, $cardId, $boardId)) {
            respond(['success' => false, 'error' => 'Card not found.']);
        }
        if ($color !== '' && !is_valid_hex_color($color)) {
            respond(['success' => false, 'error' => 'Invalid color value.']);
        }

        $update = $pdo->prepare('UPDATE cards SET priority_color = ? WHERE id = ?');
        $update->execute([$color ?: null, $cardId]);
        respond(['success' => true]);
        break;

    case 'update_description':
        $cardId = (int)($input['card_id'] ?? 0);
        $description = trim($input['description'] ?? '');

        if (!card_belongs_to_board($pdo, $cardId, $boardId)) {
            respond(['success' => false, 'error' => 'Card not found.']);
        }

        $update = $pdo->prepare('UPDATE cards SET description = ? WHERE id = ?');
        $update->execute([$description, $cardId]);
        respond(['success' => true]);
        break;

    case 'update_project':
        $cardId = (int)($input['card_id'] ?? 0);
        $projectId = $input['project_id'] ?? null;

        if (!card_belongs_to_board($pdo, $cardId, $boardId)) {
            respond(['success' => false, 'error' => 'Card not found.']);
        }

        if ($projectId !== null && $projectId !== '') {
            $projectCheck = $pdo->prepare('SELECT id FROM projects WHERE id = ? AND board_id = ?');
            $projectCheck->execute([(int)$projectId, $boardId]);
            if (!$projectCheck->fetch()) {
                respond(['success' => false, 'error' => 'Project does not belong to this board.']);
            }
        } else {
            $projectId = null;
        }

        $update = $pdo->prepare('UPDATE cards SET project_id = ? WHERE id = ?');
        $update->execute([$projectId, $cardId]);
        respond(['success' => true]);
        break;

    case 'update_owner':
        $cardId = (int)($input['card_id'] ?? 0);
        $newOwnerId = $input['owner_user_id'] ?? null;
        $newOwnerId = ($newOwnerId === '' || $newOwnerId === null) ? null : (int)$newOwnerId;

        if (!card_belongs_to_board($pdo, $cardId, $boardId)) {
            respond(['success' => false, 'error' => 'Card not found.']);
        }

        $currentOwnerStmt = $pdo->prepare('SELECT owner_user_id FROM cards WHERE id = ?');
        $currentOwnerStmt->execute([$cardId]);
        $currentOwnerId = $currentOwnerStmt->fetch()['owner_user_id'];
        $currentOwnerId = $currentOwnerId !== null ? (int)$currentOwnerId : null;

        // Team members can only claim an unowned card for themselves or release their own ownership.
        // Every other role can assign ownership to any board member or clear it entirely.
        if ($role === 'team_member') {
            $isClaiming = ($newOwnerId === $userId && $currentOwnerId === null);
            $isReleasing = ($newOwnerId === null && $currentOwnerId === $userId);
            if (!$isClaiming && !$isReleasing) {
                respond(['success' => false, 'error' => 'You can only claim an unowned card or release a card you own.']);
            }
        } else {
            if ($newOwnerId !== null) {
                $memberCheck = $pdo->prepare('SELECT user_id FROM board_members WHERE board_id = ? AND user_id = ?');
                $memberCheck->execute([$boardId, $newOwnerId]);
                if (!$memberCheck->fetch()) {
                    respond(['success' => false, 'error' => 'That user is not a member of this board.']);
                }
            }
        }

        $update = $pdo->prepare('UPDATE cards SET owner_user_id = ? WHERE id = ?');
        $update->execute([$newOwnerId, $cardId]);
        respond(['success' => true]);
        break;

    case 'add_category_to_card':
        $cardId = (int)($input['card_id'] ?? 0);
        $categoryId = (int)($input['category_id'] ?? 0);

        if (!card_belongs_to_board($pdo, $cardId, $boardId)) {
            respond(['success' => false, 'error' => 'Card not found.']);
        }

        $categoryCheck = $pdo->prepare('SELECT id FROM categories WHERE id = ? AND board_id = ?');
        $categoryCheck->execute([$categoryId, $boardId]);
        if (!$categoryCheck->fetch()) {
            respond(['success' => false, 'error' => 'Category does not belong to this board.']);
        }

        $insert = $pdo->prepare('INSERT IGNORE INTO card_categories (card_id, category_id) VALUES (?, ?)');
        $insert->execute([$cardId, $categoryId]);
        respond(['success' => true]);
        break;

    case 'remove_category_from_card':
        $cardId = (int)($input['card_id'] ?? 0);
        $categoryId = (int)($input['category_id'] ?? 0);

        if (!card_belongs_to_board($pdo, $cardId, $boardId)) {
            respond(['success' => false, 'error' => 'Card not found.']);
        }

        $delete = $pdo->prepare('DELETE FROM card_categories WHERE card_id = ? AND category_id = ?');
        $delete->execute([$cardId, $categoryId]);
        respond(['success' => true]);
        break;

    case 'add_checklist_item':
        $cardId = (int)($input['card_id'] ?? 0);
        $content = trim($input['content'] ?? '');

        if (!card_belongs_to_board($pdo, $cardId, $boardId)) {
            respond(['success' => false, 'error' => 'Card not found.']);
        }
        if ($content === '' || strlen($content) > 300) {
            respond(['success' => false, 'error' => 'Checklist item must be between 1 and 300 characters.']);
        }

        $posStmt = $pdo->prepare('SELECT COALESCE(MAX(position), -1) AS max_pos FROM checklist_items WHERE card_id = ?');
        $posStmt->execute([$cardId]);
        $nextPos = $posStmt->fetch()['max_pos'] + 1;

        $insert = $pdo->prepare('INSERT INTO checklist_items (card_id, content, position) VALUES (?, ?, ?)');
        $insert->execute([$cardId, $content, $nextPos]);
        respond(['success' => true, 'item_id' => $pdo->lastInsertId()]);
        break;

    case 'toggle_checklist_item':
        $itemId = (int)($input['item_id'] ?? 0);

        $itemStmt = $pdo->prepare(
            'SELECT checklist_items.id, checklist_items.is_checked FROM checklist_items
             INNER JOIN cards ON cards.id = checklist_items.card_id
             INNER JOIN columns_table ON columns_table.id = cards.column_id
             WHERE checklist_items.id = ? AND columns_table.board_id = ?'
        );
        $itemStmt->execute([$itemId, $boardId]);
        $item = $itemStmt->fetch();

        if (!$item) {
            respond(['success' => false, 'error' => 'Checklist item not found.']);
        }

        $newState = $item['is_checked'] ? 0 : 1;
        $update = $pdo->prepare('UPDATE checklist_items SET is_checked = ? WHERE id = ?');
        $update->execute([$newState, $itemId]);
        respond(['success' => true, 'is_checked' => $newState]);
        break;

    case 'delete_checklist_item':
        $itemId = (int)($input['item_id'] ?? 0);

        $itemStmt = $pdo->prepare(
            'SELECT checklist_items.id FROM checklist_items
             INNER JOIN cards ON cards.id = checklist_items.card_id
             INNER JOIN columns_table ON columns_table.id = cards.column_id
             WHERE checklist_items.id = ? AND columns_table.board_id = ?'
        );
        $itemStmt->execute([$itemId, $boardId]);
        if (!$itemStmt->fetch()) {
            respond(['success' => false, 'error' => 'Checklist item not found.']);
        }

        $delete = $pdo->prepare('DELETE FROM checklist_items WHERE id = ?');
        $delete->execute([$itemId]);
        respond(['success' => true]);
        break;

    default:
        http_response_code(400);
        respond(['success' => false, 'error' => 'Unknown action.']);
}