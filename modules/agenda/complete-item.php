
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

// Completa attività
$stmt = $pdo->prepare("
    UPDATE agenda_items
    SET status = 'completed'
    WHERE id = ?
    AND agenda_list_id = ?
");

$stmt->execute([$itemId, $listId]);

// Verifica se tutte le attività sono completate
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM agenda_items
    WHERE agenda_list_id = ?
    AND status != 'completed'
");

$stmt->execute([$listId]);

$pendingItems = (int)$stmt->fetchColumn();

if ($pendingItems === 0) {

    $stmt = $pdo->prepare("
        UPDATE agenda_lists
        SET status = 'completed'
        WHERE id = ?
    ");

    $stmt->execute([$listId]);
}

header('Location: view.php?id=' . $listId . '&completed=1');
exit;
