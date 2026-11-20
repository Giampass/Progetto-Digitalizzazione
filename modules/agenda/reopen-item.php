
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

// Verifica attività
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

// Riapre attività
$stmt = $pdo->prepare("
    UPDATE agenda_items
    SET status = 'pending'
    WHERE id = ?
    AND agenda_list_id = ?
");

$stmt->execute([$itemId, $listId]);

// Riporta la lista allo stato pianificato
$stmt = $pdo->prepare("
    UPDATE agenda_lists
    SET status = 'planned'
    WHERE id = ?
");

$stmt->execute([$listId]);

header('Location: view.php?id=' . $listId . '&reopened=1');
exit;
