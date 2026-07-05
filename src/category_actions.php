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

$boardId = (int)($input['board_id'] ?? 0);
$membership = get_board_membership($pdo, $boardId, $userId);
if (!$membership) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'No access to this board.']);
    exit;
}

$action = $input['action'] ?? '';

function respond($data) {
    echo json_encode($data);
    exit;
}

switch ($action) {

    case 'find_or_create':
        $name = trim($input['name'] ?? '');
        if ($name === '' || strlen($name) > 50) {
            respond(['success' => false, 'error' => 'Category name must be between 1 and 50 characters.']);
        }

        // Case insensitive match so "urgent" and "Urgent" reuse the same category rather than
        // creating a near duplicate, since the color should stay shared across every card using it.
        $findStmt = $pdo->prepare('SELECT id, name, text_color, bg_color FROM categories WHERE board_id = ? AND LOWER(name) = LOWER(?)');
        $findStmt->execute([$boardId, $name]);
        $existing = $findStmt->fetch();

        if ($existing) {
            respond(['success' => true, 'category' => $existing, 'created' => false]);
        }

        $defaultText = '#000000';
        $defaultBg = '#EEEEEE';
        $insert = $pdo->prepare('INSERT INTO categories (board_id, name, text_color, bg_color) VALUES (?, ?, ?, ?)');
        $insert->execute([$boardId, $name, $defaultText, $defaultBg]);

        respond([
            'success' => true,
            'created' => true,
            'category' => [
                'id' => $pdo->lastInsertId(),
                'name' => $name,
                'text_color' => $defaultText,
                'bg_color' => $defaultBg,
            ],
        ]);
        break;

    case 'search':
        $query = trim($input['query'] ?? '');
        $stmt = $pdo->prepare('SELECT id, name, text_color, bg_color FROM categories WHERE board_id = ? AND name LIKE ? ORDER BY name ASC LIMIT 10');
        $stmt->execute([$boardId, '%' . $query . '%']);
        respond(['success' => true, 'categories' => $stmt->fetchAll()]);
        break;

    case 'update_color':
        $categoryId = (int)($input['category_id'] ?? 0);
        $textColor = trim($input['text_color'] ?? '');
        $bgColor = trim($input['bg_color'] ?? '');

        $checkStmt = $pdo->prepare('SELECT id FROM categories WHERE id = ? AND board_id = ?');
        $checkStmt->execute([$categoryId, $boardId]);
        if (!$checkStmt->fetch()) {
            respond(['success' => false, 'error' => 'Category not found on this board.']);
        }
        if (!is_valid_hex_color($textColor) || !is_valid_hex_color($bgColor)) {
            respond(['success' => false, 'error' => 'Invalid color value.']);
        }

        $update = $pdo->prepare('UPDATE categories SET text_color = ?, bg_color = ? WHERE id = ?');
        $update->execute([$textColor, $bgColor, $categoryId]);
        respond(['success' => true]);
        break;

    default:
        http_response_code(400);
        respond(['success' => false, 'error' => 'Unknown action.']);
}