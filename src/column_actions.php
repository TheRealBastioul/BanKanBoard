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

    case 'add_column':
        $name = trim($input['name'] ?? '');
        if ($name === '' || strlen($name) > 100) {
            respond(['success' => false, 'error' => 'Column name must be between 1 and 100 characters.']);
        }

        $posStmt = $pdo->prepare('SELECT COALESCE(MAX(position), -1) AS max_pos FROM columns_table WHERE board_id = ?');
        $posStmt->execute([$boardId]);
        $nextPos = $posStmt->fetch()['max_pos'] + 1;

        $insert = $pdo->prepare('INSERT INTO columns_table (board_id, name, position) VALUES (?, ?, ?)');
        $insert->execute([$boardId, $name, $nextPos]);
        respond(['success' => true, 'column_id' => $pdo->lastInsertId()]);
        break;

    case 'rename_column':
        $columnId = (int)($input['column_id'] ?? 0);
        $name = trim($input['name'] ?? '');

        if (!column_belongs_to_board($pdo, $columnId, $boardId)) {
            respond(['success' => false, 'error' => 'Column not found on this board.']);
        }
        if ($name === '' || strlen($name) > 100) {
            respond(['success' => false, 'error' => 'Column name must be between 1 and 100 characters.']);
        }

        $update = $pdo->prepare('UPDATE columns_table SET name = ? WHERE id = ?');
        $update->execute([$name, $columnId]);
        respond(['success' => true]);
        break;

    case 'delete_column':
        $columnId = (int)($input['column_id'] ?? 0);

        if (!role_can_manage_board_content($role)) {
            respond(['success' => false, 'error' => 'You do not have permission to delete columns.']);
        }
        if (!column_belongs_to_board($pdo, $columnId, $boardId)) {
            respond(['success' => false, 'error' => 'Column not found on this board.']);
        }

        $delete = $pdo->prepare('DELETE FROM columns_table WHERE id = ?');
        $delete->execute([$columnId]);
        respond(['success' => true]);
        break;

    case 'reorder_columns':
        $columnIds = $input['column_ids'] ?? [];

        $update = $pdo->prepare('UPDATE columns_table SET position = ? WHERE id = ? AND board_id = ?');
        foreach ($columnIds as $index => $columnId) {
            $update->execute([$index, (int)$columnId, $boardId]);
        }
        respond(['success' => true]);
        break;

    default:
        http_response_code(400);
        respond(['success' => false, 'error' => 'Unknown action.']);
}
