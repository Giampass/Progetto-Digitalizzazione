
<?php

require_once '../../config/database.php';
require_once '../../includes/technician.php';

$technicianId = requireTechnician();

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

// Recupera dati generali
$title = trim($_POST['title'] ?? '');
$listDate = $_POST['list_date'] ?? '';
$items = $_POST['items'] ?? [];

// Validazione data
$date = DateTime::createFromFormat('!Y-m-d', $listDate);

if (!$date || $date->format('Y-m-d') !== $listDate) {
    die('La data inserita non è valida.');
}

// Validazione titolo
if (mb_strlen($title) > 150) {
    die('Il nome della lista non può superare 150 caratteri.');
}

if ($title === '') {
    $title = 'Lista attività - ' . $date->format('d/m/Y');
}

// Validazione attività
if (!is_array($items) || count($items) === 0) {
    die('Aggiungi almeno un’attività alla lista.');
}

if (count($items) > 100) {
    die('Puoi inserire al massimo 100 attività per lista.');
}

// Recupera tecnico
$technicianName = $currentTechnician['name'] ?? null;

if (!$technicianName) {
    die('Tecnico non valido. Seleziona nuovamente il tecnico.');
}

// Tipi consentiti
$allowedTasks = [
    'Consegna',
    'Assistenza',
    'Configurazione',
    'Consegna Macchina'
];

// Valida tutti i dati prima di iniziare il salvataggio
$validatedItems = [];

foreach ($items as $item) {

    if (!is_array($item)) {
        die('Formato attività non valido.');
    }

    $clientId = filter_var(
        $item['client_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $printerRaw = $item['printer_id'] ?? '';
    $printerId = null;

    if ($printerRaw !== '' && $printerRaw !== null) {

        $printerId = filter_var(
            $printerRaw,
            FILTER_VALIDATE_INT
        );

        if (!$printerId || $printerId <= 0) {
            die('Stampante non valida.');
        }
    }

    $taskDescription = trim($item['task_description'] ?? '');

    if (!$clientId || $clientId <= 0) {
        die('Seleziona un cliente per ogni attività.');
    }

    if (!in_array($taskDescription, $allowedTasks, true)) {
        die('Seleziona un tipo di attività valido per ogni attività.');
    }

    $validatedItems[] = [
        'client_id' => $clientId,
        'printer_id' => $printerId,
        'task_description' => $taskDescription
    ];
}

// Verifica che il tecnico sia ancora attivo
$stmt = $pdo->prepare("
    SELECT id, name
    FROM technicians
    WHERE id = ?
    AND active = 1
");

$stmt->execute([$technicianId]);
$technician = $stmt->fetch();

if (!$technician) {
    die('Tecnico non valido. Seleziona nuovamente il tecnico.');
}

try {

    $pdo->beginTransaction();

    // 1. Crea la lista
    $stmt = $pdo->prepare("
        INSERT INTO agenda_lists (
            title,
            list_date,
            technician_id,
            technician_name,
            notes
        )
        VALUES (?, ?, ?, ?, NULL)
    ");

    $stmt->execute([
        $title,
        $listDate,
        $technicianId,
        $technician['name']
    ]);

    $listId = (int)$pdo->lastInsertId();

    // 2. Prepara query per clienti
    $clientStmt = $pdo->prepare("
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

    // 3. Prepara query per stampanti
    $printerStmt = $pdo->prepare("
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

    // 4. Prepara inserimento attività
    $insertItemStmt = $pdo->prepare("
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

    // 5. Salva tutte le attività
    $sortOrder = 1;

    foreach ($validatedItems as $item) {

        // Recupera cliente
        $clientStmt->execute([$item['client_id']]);
        $client = $clientStmt->fetch();

        if (!$client) {
            throw new RuntimeException(
                'Uno dei clienti selezionati non esiste più.'
            );
        }

        // Recupera stampante, se selezionata
        $printer = null;

        if ($item['printer_id'] !== null) {

            $printerStmt->execute([
                $item['printer_id'],
                $item['client_id']
            ]);

            $printer = $printerStmt->fetch();

            if (!$printer) {
                throw new RuntimeException(
                    'Una delle stampanti non appartiene al cliente selezionato.'
                );
            }
        }

        // Inserisce attività
        $insertItemStmt->execute([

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

            $item['task_description'],

            $sortOrder

        ]);

        $sortOrder++;
    }

    // Tutto salvato correttamente
    $pdo->commit();

    // Evita il reinvio del modulo
    unset($_SESSION['csrf_agenda']);

    // Vai alla scheda della nuova agenda
    header('Location: view.php?id=' . $listId . '&created=1');
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    die(
        'Errore durante il salvataggio dell’agenda. ' .
        'Nessun dato è stato salvato. Controlla i dati e riprova.'
    );
}
