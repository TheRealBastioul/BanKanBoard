<?php
// Shared helpers for board data. Included by board.php and the ajax action endpoints.

function get_board_membership($pdo, $boardId, $userId) {
    $stmt = $pdo->prepare('SELECT role FROM board_members WHERE board_id = ? AND user_id = ?');
    $stmt->execute([$boardId, $userId]);
    return $stmt->fetch();
}

function column_belongs_to_board($pdo, $columnId, $boardId) {
    $stmt = $pdo->prepare('SELECT id FROM columns_table WHERE id = ? AND board_id = ?');
    $stmt->execute([$columnId, $boardId]);
    return (bool)$stmt->fetch();
}

function card_belongs_to_board($pdo, $cardId, $boardId) {
    $stmt = $pdo->prepare(
        'SELECT cards.id FROM cards
         INNER JOIN columns_table ON columns_table.id = cards.column_id
         WHERE cards.id = ? AND columns_table.board_id = ?'
    );
    $stmt->execute([$cardId, $boardId]);
    return (bool)$stmt->fetch();
}

// Roles allowed to delete columns and any card, per the role scope defined for this project.
function role_can_manage_board_content($role) {
    return in_array($role, ['board_master', 'admin', 'content_manager'], true);
}

function is_valid_hex_color($value) {
    return (bool)preg_match('/^#[0-9a-fA-F]{6}$/', $value);
}
