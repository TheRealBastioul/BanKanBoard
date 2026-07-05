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

function clean_color($value) {
    $value = trim($value ?? '');
    return is_valid_hex_color($value) ? $value : null;
}

switch ($action) {

    case 'save_column_theme':
        $columnId = (int)($input['column_id'] ?? 0);
        if (!column_belongs_to_board($pdo, $columnId, $boardId)) {
            respond(['success' => false, 'error' => 'Column not found on this board.']);
        }

        $bg = clean_color($input['background_color'] ?? null);
        $border = clean_color($input['border_color'] ?? null);
        $text = clean_color($input['text_color'] ?? null);

        $stmt = $pdo->prepare(
            'INSERT INTO column_theme_overrides (column_id, background_color, border_color, text_color)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE background_color = VALUES(background_color),
                                     border_color = VALUES(border_color),
                                     text_color = VALUES(text_color)'
        );
        $stmt->execute([$columnId, $bg, $border, $text]);
        respond(['success' => true]);
        break;

    case 'save_card_theme':
        $cardId = (int)($input['card_id'] ?? 0);
        if (!card_belongs_to_board($pdo, $cardId, $boardId)) {
            respond(['success' => false, 'error' => 'Card not found on this board.']);
        }

        $allowedBorderStyles = ['solid', 'dashed', 'dotted', 'none'];
        $allowedDecorations = ['none', 'underline', 'line-through'];
        $allowedTransforms = ['none', 'uppercase', 'lowercase', 'capitalize'];
        $allowedFonts = ['Inter', 'Roboto', 'Open Sans', 'Lato', 'Montserrat', 'Poppins', 'Nunito', 'Merriweather', 'Playfair Display', 'Source Code Pro'];

        $bg = clean_color($input['background_color'] ?? null);
        $border = clean_color($input['border_color'] ?? null);
        $borderStyle = in_array($input['border_style'] ?? '', $allowedBorderStyles, true) ? $input['border_style'] : null;
        $borderRadius = isset($input['border_radius']) && is_numeric($input['border_radius']) ? (int)$input['border_radius'] : null;
        $shadowX = isset($input['shadow_offset_x']) && is_numeric($input['shadow_offset_x']) ? (int)$input['shadow_offset_x'] : null;
        $shadowY = isset($input['shadow_offset_y']) && is_numeric($input['shadow_offset_y']) ? (int)$input['shadow_offset_y'] : null;
        $shadowColor = clean_color($input['shadow_color'] ?? null);
        $text = clean_color($input['text_color'] ?? null);
        $fontFamily = in_array($input['font_family'] ?? '', $allowedFonts, true) ? $input['font_family'] : null;
        $fontSize = isset($input['font_size']) && is_numeric($input['font_size']) ? (int)$input['font_size'] : null;
        $textDecoration = in_array($input['text_decoration'] ?? '', $allowedDecorations, true) ? $input['text_decoration'] : null;
        $textTransform = in_array($input['text_transform'] ?? '', $allowedTransforms, true) ? $input['text_transform'] : null;
        $letterSpacing = isset($input['letter_spacing']) && is_numeric($input['letter_spacing']) ? (float)$input['letter_spacing'] : null;

        $stmt = $pdo->prepare(
            'INSERT INTO card_theme_overrides
                (card_id, background_color, border_color, border_style, border_radius,
                 shadow_offset_x, shadow_offset_y, shadow_color, text_color,
                 font_family, font_size, text_decoration, text_transform, letter_spacing)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                background_color = VALUES(background_color), border_color = VALUES(border_color),
                border_style = VALUES(border_style), border_radius = VALUES(border_radius),
                shadow_offset_x = VALUES(shadow_offset_x), shadow_offset_y = VALUES(shadow_offset_y),
                shadow_color = VALUES(shadow_color), text_color = VALUES(text_color),
                font_family = VALUES(font_family), font_size = VALUES(font_size),
                text_decoration = VALUES(text_decoration), text_transform = VALUES(text_transform),
                letter_spacing = VALUES(letter_spacing)'
        );
        $stmt->execute([
            $cardId, $bg, $border, $borderStyle, $borderRadius,
            $shadowX, $shadowY, $shadowColor, $text,
            $fontFamily, $fontSize, $textDecoration, $textTransform, $letterSpacing
        ]);
        respond(['success' => true]);
        break;

    default:
        http_response_code(400);
        respond(['success' => false, 'error' => 'Unknown action.']);
}
