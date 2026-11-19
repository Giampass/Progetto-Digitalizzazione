
<?php
require_once '../../config/database.php';
require_once '../../includes/technician.php';

// Verifica che il form sia stato inviato
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Recupera i dati
$listId = (int)($_POST['agenda_list_id'] ?? 0);
$clientId = (int)($_POST['client_id'] ?? 0);
$printerId = (int)($_POST['printer_id'] ?? 0);
$taskDescription = trim($_POST['task_description'] ?? '');

// Validazione dati
if ($listId <= 0 || $clientId <= 0 || $taskDescription === '') {
    die('Dati attività non validi.');
}

// Verifica che la lista esista
$stmt = $pdo->prepare("
    SELECT id
    FROM agenda_lists
    WHERE id = ?
");
$stmt->execute([$listId]);

$agendaList = $stmt->fetch();

if (!$agendaList) {
    die('Lista attività non trovata.');
}

// Recupera i dati del cliente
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

// Recupera la stampante, se selezionata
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

// Recupera il prossimo ordine della lista
$stmt = $pdo->prepare("
    SELECT COALESCE(MAX(sort_order), 0) + 1
    FROM agenda_items
    WHERE agenda_list_id = ?
");
$stmt->execute([$listId]);

$sortOrder = (int)$stmt->fetchColumn();

// Salva l'attività
$stmt = $pdo->prepare("
    INSERT INTO agenda_items (
        agenda_list_id,
        client_id,
        printer_id,
        client_name,
        client_address,
        client_city,
        client_province,
        client_phone,
        printer_brand,
        printer_model,
        printer_serial,
        task_description,
        sort_order
    )
    VALUES (
        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
    )
");

$stmt->execute([
    $listId,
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
    $sortOrder
]);

// Torna al form per aggiungere altre attività
header('Location: add-item.php?list_id=' . $listId . '&success=1');
exit;
