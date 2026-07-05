<?php
// Fetches saved style overrides for a column or card, returns null if none set yet.

function get_column_theme($pdo, $columnId) {
    $stmt = $pdo->prepare('SELECT background_color, border_color, text_color FROM column_theme_overrides WHERE column_id = ?');
    $stmt->execute([$columnId]);
    return $stmt->fetch() ?: null;
}

function get_card_theme($pdo, $cardId) {
    $stmt = $pdo->prepare(
        'SELECT background_color, border_color, border_style, border_radius,
                shadow_offset_x, shadow_offset_y, shadow_color, text_color,
                font_family, font_size, text_decoration, text_transform, letter_spacing
         FROM card_theme_overrides WHERE card_id = ?'
    );
    $stmt->execute([$cardId]);
    return $stmt->fetch() ?: null;
}
