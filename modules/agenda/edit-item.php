
<?php
require_once '../../config/database.php';
require_once '../../includes/technician.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$listId = (int)($_POST['id'] ?? 0);
$title = trim($_POST['title'] ?? '');
$listDate = $_POST['list_date'] ?? '';
$technicianId = (int)($_POST['technician_id'] ?? 0);

if ($listId <= 0 || $listDate === '' || $technicianId <= 0) {
    die('Dati lista non validi.');
}

// Verifica la data
$date = DateTime::createFromFormat('Y-m-d', $listDate);

if (!$date || $date->format('Y-m-d') !== $listDate) {
    die('Data non valida.');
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

// Recupera il tecnico attivo
$stmt = $pdo->prepare("
    SELECT id, name
    FROM technicians
    WHERE id = ?
    AND active = 1
");
$stmt->execute([$technicianId]);

$technician = $stmt->fetch();

if (!$technician) {
    die('Tecnico non valido o non attivo.');
}

// Aggiorna la lista
$stmt = $pdo->prepare("
    UPDATE agenda_lists
    SET
        title = ?,
        list_date = ?,
        technician_id = ?,
        technician_name = ?
    WHERE id = ?
");

$stmt->execute([
    $title !== '' ? $title : null,
    $listDate,
    $technician['id'],
    $technician['name'],
    $listId
]);

header('Location: view.php?id=' . $listId . '&list_updated=1');
exit;
