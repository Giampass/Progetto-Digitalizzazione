
<?php
require_once '../../config/database.php';
require_once '../../includes/technician.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$itemId = (int)($_POST['id'] ?? 0);
$listId = (int)($_POST['agenda_list_id'] ?? 0);
$clientId = (int)($_POST['client_id'] ?? 0);
$printerId = (int)($_POST['printer_id'] ?? 0);
$taskDescription = trim($_POST['task_description'] ?? '');

if (
    $itemId <= 0 ||
    $listId <= 0 ||
    $clientId <= 0 ||
    $taskDescription === ''
) {
    die('Dati attività non validi.');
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

// Recupera il cliente
$stmt = $pdo->prepare("
    SELECT
        id,
        company_name,
        address,
        city,
        province,
        phone
    FROM clients
    WHERE id = ?
");

$stmt->execute([$clientId]);

$client = $stmt->fetch();

if (!$client) {
    die('Cliente non trovato.');
}

// Recupera la stampante
$printer = null;

if ($printerId > 0) {

    $stmt = $pdo->prepare("
        SELECT
            id,
            client_id,
            brand,
            model,
            serial_number
        FROM printers
        WHERE id = ?
        AND client_id = ?
    ");

    $stmt->execute([$printerId, $clientId]);

    $printer = $stmt->fetch();

    if (!$printer) {
        die('Stampante non valida per il cliente selezionato.');
    }
}

// Aggiorna attività
$stmt = $pdo->prepare("
    UPDATE agenda_items
    SET
        client_id = ?,
        printer_id = ?,
        client_name = ?,
        client_address = ?,
        client_city = ?,
        client_province = ?,
        client_phone = ?,
        printer_brand = ?,
        printer_model = ?,
        printer_serial = ?,
        task_description = ?
    WHERE id = ?
    AND agenda_list_id = ?
");

$stmt->execute([
    $client['id'],
    $printer ? $printer['id'] : null,
    $client['company_name'],
    $client['address'],
    $client['city'],
    $client['province'],
    $client['phone'],
    $printer ? $printer['brand'] : null,
    $printer ? $printer['model'] : null,
    $printer ? $printer['serial_number'] : null,
    $taskDescription,
    $itemId,
    $listId
]);

header('Location: view.php?id=' . $listId . '&updated=1');
exit;
