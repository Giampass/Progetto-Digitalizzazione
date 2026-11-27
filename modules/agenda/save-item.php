
<?php

require_once '../../config/database.php';
require_once '../../includes/technician.php';

// Verifica il metodo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Verifica CSRF
$csrfToken = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_agenda']) ||
    !hash_equals($_SESSION['csrf_agenda'], $csrfToken)
) {
    die('Richiesta non valida. Aggiorna la pagina e riprova.');
}

// Recupera i dati
$listId = (int)($_POST['agenda_list_id'] ?? 0);
$clientId = (int)($_POST['client_id'] ?? 0);
$printerId = (int)($_POST['printer_id'] ?? 0);

$taskDescription = trim($_POST['task_description'] ?? '');

$saveAction = $_POST['save_action'] ?? 'add_another';

// Tipi di attività consentiti
$allowedTasks = [
    'Consegna',
    'Assistenza',
    'Configurazione',
    'Consegna Macchina'
];

if (!in_array($taskDescription, $allowedTasks, true)) {
    die('Seleziona un tipo di attività valido.');
}

// Verifica azione
if (!in_array($saveAction, ['add_another', 'back_to_list'], true)) {
    $saveAction = 'add_another';
}

// Validazione
if ($listId <= 0 || $clientId <= 0) {
    die('Dati attività non validi.');
}

// Verifica lista
$stmt = $pdo->prepare("
    SELECT id, status
    FROM agenda_lists
    WHERE id = ?
");
$stmt->execute([$listId]);

$agendaList = $stmt->fetch();

if (!$agendaList) {
    die('Lista attività non trovata.');
}

if ($agendaList['status'] === 'cancelled') {
    die('Non puoi aggiungere attività a una lista annullata.');
}

// Recupera cliente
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

// Recupera stampante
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

// Recupera prossimo ordine
$stmt = $pdo->prepare("
    SELECT COALESCE(MAX(sort_order), 0) + 1
    FROM agenda_items
    WHERE agenda_list_id = ?
");

$stmt->execute([$listId]);
$sortOrder = (int)$stmt->fetchColumn();

// Salva attività
try {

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
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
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

    // Aggiorna lo stato della lista se necessario
    $stmt = $pdo->prepare("
        UPDATE agenda_lists
        SET status = 'planned'
        WHERE id = ?
        AND status = 'completed'
    ");

    $stmt->execute([$listId]);

    // Reindirizzamento
    if ($saveAction === 'add_another') {

        header(
            'Location: add-item.php?list_id=' .
            $listId . '&success=1'
        );

    } else {

        header(
            'Location: view.php?id=' .
            $listId . '&success=1'
        );
    }

    exit;

} catch (PDOException $e) {

    error_log($e->getMessage());

    die('Errore durante il salvataggio dell’attività.');
}
