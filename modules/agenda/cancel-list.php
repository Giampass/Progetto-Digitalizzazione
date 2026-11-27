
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

// Annulla la lista
$stmt = $pdo->prepare("
    UPDATE agenda_lists
    SET status = 'cancelled'
    WHERE id = ?
");
$stmt->execute([$listId]);

header('Location: view.php?id=' . $listId . '&cancelled=1');
exit;
