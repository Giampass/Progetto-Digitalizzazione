
<?php
require_once '../../config/database.php';
require_once '../../includes/technician.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$listId = (int)($_POST['id'] ?? 0);

if ($listId <= 0) {
    die('Lista attività non valida.');
}

// Verifica che la lista esista
$stmt = $pdo->prepare("
    SELECT id
    FROM agenda_lists
    WHERE id = ?
");
$stmt->execute([$listId]);

if (!$stmt->fetch()) {
    die('Lista attività non trovata.');
}

// Elimina la lista.
// Le attività collegate vengono eliminate tramite ON DELETE CASCADE.
$stmt = $pdo->prepare("
    DELETE FROM agenda_lists
    WHERE id = ?
");
$stmt->execute([$listId]);

header('Location: index.php?list_deleted=1');
exit;
