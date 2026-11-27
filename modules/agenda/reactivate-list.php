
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

$stmt = $pdo->prepare("
    SELECT id
    FROM agenda_lists
    WHERE id = ?
");
$stmt->execute([$listId]);

if (!$stmt->fetch()) {
    die('Lista attività non trovata.');
}

// Verifica se tutte le attività sono completate
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM agenda_items
    WHERE agenda_list_id = ?
    AND status != 'completed'
");
$stmt->execute([$listId]);

$pendingItems = (int)$stmt->fetchColumn();

$newStatus = ($pendingItems === 0) ? 'completed' : 'planned';

$stmt = $pdo->prepare("
    UPDATE agenda_lists
    SET status = ?
    WHERE id = ?
");
$stmt->execute([$newStatus, $listId]);

header('Location: view.php?id=' . $listId . '&reactivated=1');
exit;
