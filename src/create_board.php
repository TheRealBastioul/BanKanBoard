<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/csrf.php';

$userId = $_SESSION['user_id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your session expired or the form was submitted incorrectly. Reload the page and try again.';
    }

    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (empty($errors)) {
        if (strlen($name) < 1 || strlen($name) > 100) {
            $errors[] = 'Board name must be between 1 and 100 characters.';
        }
        if (strlen($description) > 250) {
            $errors[] = 'Description must be 250 characters or fewer.';
        }
    }

    if (empty($errors)) {
        $pdo = get_pdo_connection();

        try {
            $pdo->beginTransaction();

            $insertBoard = $pdo->prepare(
                'INSERT INTO boards (name, description, board_master_user_id) VALUES (?, ?, ?)'
            );
            $insertBoard->execute([$name, $description ?: null, $userId]);
            $newBoardId = $pdo->lastInsertId();

            $insertMember = $pdo->prepare(
                'INSERT INTO board_members (board_id, user_id, role) VALUES (?, ?, ?)'
            );
            $insertMember->execute([$newBoardId, $userId, 'board_master']);

            $pdo->commit();

            header('Location: board.php?id=' . (int)$newBoardId);
            exit;

        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Something went wrong creating the board. Try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Create board</title>
</head>
<body>

<h1>Create a new board</h1>

<?php foreach ($errors as $error): ?>
    <p style="color:red;"><?php echo htmlspecialchars($error); ?></p>
<?php endforeach; ?>

<form method="post">
    <?php echo csrf_field(); ?>

    <label>Board name</label><br>
    <input type="text" name="name" value="<?php echo htmlspecialchars($name ?? ''); ?>" maxlength="100" required><br>

    <label>Description (optional, 250 characters max)</label><br>
    <textarea name="description" maxlength="250"><?php echo htmlspecialchars($description ?? ''); ?></textarea><br>

    <button type="submit">Create board</button>
</form>

<p><a href="dashboard.php">Back to boards</a></p>

</body>
</html>
