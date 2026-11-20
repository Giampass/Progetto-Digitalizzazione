
<?php
require_once '../../config/database.php';
require_once '../../includes/technician.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$itemId = (int)($_POST['id'] ?? 0);
$listId = (int)($_POST['list_id'] ?? 0);

if ($itemId <= 0 || $listId <= 0) {
    die('Dati non validi.');
}

// Verifica che l'attività appartenga alla lista
$stmt = $pdo->prepare("
    SELECT id
    FROM agenda_items
    WHERE id = ?
    AND agenda_list_id = ?
");

$stmt->execute([$itemId, $listId]);

if (!$stmt->fetch()) {
    die('Attività non trovata.');
}

// Elimina l'attività
$stmt = $pdo->prepare("
    DELETE FROM agenda_items
    WHERE id = ?
    AND agenda_list_id = ?
");

$stmt->execute([$itemId, $listId]);

header('Location: view.php?id=' . $listId . '&deleted=1');
exit;
