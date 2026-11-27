
<?php

require_once '../../config/database.php';
require_once '../../includes/technician.php';

// Solo permitir solicitudes POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Verificar técnico seleccionado
requireTechnician();

// Verificar CSRF
$csrfToken = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_agenda']) ||
    !hash_equals($_SESSION['csrf_agenda'], $csrfToken)
) {
    die('Richiesta non valida. Aggiorna la pagina e riprova.');
}

// Recuperar datos del formulario
$itemId = (int)($_POST['item_id'] ?? 0);
$clientId = (int)($_POST['client_id'] ?? 0);
$printerId = (int)($_POST['printer_id'] ?? 0);

$taskDescription = trim($_POST['task_description'] ?? '');

// Tipos de actividad permitidos
$allowedTasks = [
    'Consegna',
    'Assistenza',
    'Configurazione',
    'Consegna Macchina'
];

// Validaciones básicas
if ($itemId <= 0) {
    die('Attività non valida.');
}

if ($clientId <= 0) {
    die('Seleziona un cliente.');
}

if (!in_array($taskDescription, $allowedTasks, true)) {
    die('Tipo di attività non valido.');
}

try {

    // Recuperar actividad y lista correspondiente
    $stmt = $pdo->prepare("
        SELECT
            ai.*,
            al.id AS list_id,
            al.status AS list_status
        FROM agenda_items ai
        INNER JOIN agenda_lists al
            ON ai.agenda_list_id = al.id
        WHERE ai.id = ?
        LIMIT 1
    ");

    $stmt->execute([$itemId]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$item) {
        die('Attività non trovata.');
    }

    $listId = (int)$item['list_id'];

    // No permitir modificar actividades de listas canceladas
    if ($item['list_status'] === 'cancelled') {
        die('Non è possibile modificare un’attività di una lista annullata.');
    }

    // Recuperar información del cliente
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
        LIMIT 1
    ");

    $stmt->execute([$clientId]);
    $client = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$client) {
        die('Cliente non trovato.');
    }

    // Recuperar información de la impresora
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
            LIMIT 1
        ");

        $stmt->execute([$printerId, $clientId]);
        $printer = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$printer) {
            die('La stampante selezionata non appartiene al cliente scelto.');
        }
    }

    // Preparar datos de la impresora
    $printerBrand = $printer['brand'] ?? null;
    $printerModel = $printer['model'] ?? null;
    $printerSerial = $printer['serial_number'] ?? null;

    // Actualizar actividad
    $stmt = $pdo->prepare("
        UPDATE agenda_items
        SET
            client_id = :client_id,
            printer_id = :printer_id,
            client_name = :client_name,
            client_address = :client_address,
            client_city = :client_city,
            client_province = :client_province,
            client_phone = :client_phone,
            printer_brand = :printer_brand,
            printer_model = :printer_model,
            printer_serial = :printer_serial,
            task_description = :task_description,
            updated_at = NOW()
        WHERE id = :item_id
    ");

    $stmt->execute([
        ':client_id' => $clientId,
        ':printer_id' => $printerId > 0 ? $printerId : null,
        ':client_name' => $client['company_name'],
        ':client_address' => $client['address'],
        ':client_city' => $client['city'],
        ':client_province' => $client['province'],
        ':client_phone' => $client['phone'],
        ':printer_brand' => $printerBrand,
        ':printer_model' => $printerModel,
        ':printer_serial' => $printerSerial,
        ':task_description' => $taskDescription,
        ':item_id' => $itemId
    ]);

    // Registrar modificación en Storico
    $description = "Attività modificata: {$client['company_name']} - {$taskDescription}";

    if ($printer) {
        $description .= " - {$printerBrand} {$printerModel}";
    }

    logActivity(
        $pdo,
        'UPDATE',
        'agenda_item',
        $itemId,
        $description
    );

    // Redirigir a la lista de actividades
    header("Location: view.php?id={$listId}&updated=1");
    exit;

} catch (PDOException $e) {

    error_log('Errore aggiornamento attività: ' . $e->getMessage());

    die('Si è verificato un errore durante la modifica dell’attività.');
}
