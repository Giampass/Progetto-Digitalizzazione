
<?php
require_once '../../config/database.php';
require_once '../../includes/technician.php';

$listId = (int)($_GET['list_id'] ?? 0);

if ($listId <= 0) {
    die('Lista attività non valida.');
}

$stmt = $pdo->prepare("
    SELECT *
    FROM agenda_lists
    WHERE id = ?
");
$stmt->execute([$listId]);
$agendaList = $stmt->fetch();

if (!$agendaList) {
    die('Lista attività non trovata.');
}

// Clienti
$stmt = $pdo->query("
    SELECT id, company_name, address, city, province, phone
    FROM clients
    ORDER BY company_name ASC
");
$clients = $stmt->fetchAll();

// Stampanti
$stmt = $pdo->query("
    SELECT id, client_id, brand, model, serial_number
    FROM printers
    ORDER BY brand, model
");
$printers = $stmt->fetchAll();

// Token CSRF
if (empty($_SESSION['csrf_agenda'])) {
    $_SESSION['csrf_agenda'] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Aggiungi attività | SELCOCOPY</title>

    <link rel="stylesheet" href="../../assets/css/style.css">

    <style>
        .agenda-quick-form {
            max-width: 1000px;
        }

        .agenda-quick-form .form-group {
            margin-bottom: 14px;
        }

        .agenda-quick-form label {
            display: block;
            margin-bottom: 5px;
            font-size: 13px;
            font-weight: 600;
        }

        .agenda-quick-form input,
        .agenda-quick-form select {
            width: 100%;
            height: 38px;
            padding: 7px 10px;
            font-size: 13px;
            box-sizing: border-box;
        }

        .agenda-quick-form input[readonly] {
            background: #f5f6f8;
            color: #555;
        }

        .agenda-quick-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0 18px;
        }

        .agenda-client-data {
            margin: 18px 0;
            padding: 16px;
            background: #f8f9fb;
            border: 1px solid #e7e9ee;
            border-radius: 8px;
        }

        .agenda-client-data h3 {
            margin: 0 0 13px;
            font-size: 15px;
        }

        .agenda-quick-form small {
            display: block;
            margin-top: 5px;
            color: #777;
            font-size: 11px;
        }

        .task-options {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            margin-top: 8px;
        }

        .task-option {
            position: relative;
        }

        .task-option input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .task-option label {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 48px;
            padding: 8px;
            border: 1px solid #dbe2ea;
            border-radius: 8px;
            background: #fff;
            cursor: pointer;
            text-align: center;
            transition: .2s;
            font-size: 12px;
        }

        .task-option label:hover {
            border-color: #64748b;
            background: #f8fafc;
        }

        .task-option input:checked + label {
            background: #172033;
            color: white;
            border-color: #172033;
        }

        .task-option input:focus-visible + label {
            outline: 2px solid #2563eb;
            outline-offset: 3px;
        }

        .agenda-form-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 22px;
        }

        .agenda-save-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        @media (max-width: 750px) {
            .task-options {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 500px) {
            .agenda-quick-grid {
                grid-template-columns: 1fr;
            }

            .agenda-form-actions,
            .agenda-save-buttons {
                width: 100%;
            }

            .agenda-save-buttons {
                flex-direction: column;
            }

            .agenda-save-buttons button,
            .agenda-form-actions > a {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>

<body>

<div class="app-container">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="main-content">

        <header class="topbar">
            <div>
                <h1>Aggiungi attività</h1>
                <p><?= e($agendaList['title'] ?: 'Lista #' . $agendaList['id']) ?></p>
            </div>

            <div class="date"><?= date('d/m/Y') ?></div>
        </header>

        <section class="content">

            <?php if (isset($_GET['success'])): ?>
                <div class="alert-success">
                    Attività salvata correttamente! Puoi aggiungerne un'altra.
                </div>
            <?php endif; ?>

            <div class="form-container agenda-quick-form">

                <div class="section-header">
                    <div>
                        <h2>Nuova visita</h2>
                        <p>Seleziona cliente, stampante e tipo di attività.</p>
                    </div>
                </div>

                <form action="save-item.php" method="POST">

                    <input type="hidden"
                           name="agenda_list_id"
                           value="<?= (int)$agendaList['id'] ?>">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e($_SESSION['csrf_agenda']) ?>">

                    <div class="agenda-quick-grid">

                        <div class="form-group">
                            <label for="client_id">Cliente *</label>

                            <select name="client_id" id="client_id" required>
                                <option value="">Seleziona un cliente</option>

                                <?php foreach ($clients as $client): ?>
                                    <option
                                        value="<?= (int)$client['id'] ?>"
                                        data-address="<?= e($client['address']) ?>"
                                        data-city="<?= e($client['city']) ?>"
                                        data-province="<?= e($client['province']) ?>"
                                        data-phone="<?= e($client['phone']) ?>"
                                    >
                                        <?= e($client['company_name']) ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </div>

                        <div class="form-group">
                            <label for="printer_id">Stampante</label>

                            <select name="printer_id" id="printer_id" disabled>
                                <option value="">Nessuna stampante selezionata</option>

                                <?php foreach ($printers as $printer): ?>
                                    <option
                                        value="<?= (int)$printer['id'] ?>"
                                        data-client="<?= (int)$printer['client_id'] ?>"
                                    >
                                        <?= e($printer['brand'] . ' ' .
                                            $printer['model'] . ' - ' .
                                            ($printer['serial_number'] ?: 'S/N non disponibile')) ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>

                            <small>Seleziona prima un cliente.</small>
                        </div>

                    </div>

                    <div class="agenda-client-data">

                        <h3>Dati del cliente</h3>

                        <div class="agenda-quick-grid">

                            <div class="form-group">
                                <label for="client_address">Indirizzo</label>
                                <input type="text" id="client_address" readonly>
                            </div>

                            <div class="form-group">
                                <label for="client_city">Città</label>
                                <input type="text" id="client_city" readonly>
                            </div>

                            <div class="form-group">
                                <label for="client_province">Provincia</label>
                                <input type="text" id="client_province" readonly>
                            </div>

                            <div class="form-group">
                                <label for="client_phone">Telefono</label>
                                <input type="text" id="client_phone" readonly>
                            </div>

                        </div>

                    </div>

                    <div class="form-group">

                        <label>Descrizione attività *</label>

                        <div class="task-options">

                            <?php
                            $taskTypes = [
                                'Consegna',
                                'Assistenza',
                                'Configurazione',
                                'Consegna Macchina'
                            ];
                            ?>

                            <?php foreach ($taskTypes as $index => $task): ?>

                                <div class="task-option">

                                    <input
                                        type="radio"
                                        name="task_description"
                                        id="task_<?= $index ?>"
                                        value="<?= e($task) ?>"
                                        required
                                    >

                                    <label for="task_<?= $index ?>">
                                        <?= e($task) ?>
                                    </label>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    </div>

                    <div class="agenda-form-actions">

                        <a href="view.php?id=<?= (int)$agendaList['id'] ?>"
                           class="btn btn-secondary">
                            Torna alla lista
                        </a>

                        <div class="agenda-save-buttons">

                            <button
                                type="submit"
                                name="save_action"
                                value="add_another"
                                class="btn btn-primary"
                            >
                                + Salva e aggiungi un'altra
                            </button>

                            <button
                                type="submit"
                                name="save_action"
                                value="back_to_list"
                                class="btn btn-secondary"
                            >
                                Salva e torna alla lista
                            </button>

                        </div>

                    </div>

                </form>

            </div>

        </section>

    </main>

</div>

<script>
const clientSelect = document.getElementById('client_id');
const printerSelect = document.getElementById('printer_id');

clientSelect.addEventListener('change', function () {

    const selected = this.options[this.selectedIndex];

    document.getElementById('client_address').value =
        selected.dataset.address || '';

    document.getElementById('client_city').value =
        selected.dataset.city || '';

    document.getElementById('client_province').value =
        selected.dataset.province || '';

    document.getElementById('client_phone').value =
        selected.dataset.phone || '';

    const clientId = this.value;

    printerSelect.value = '';
    printerSelect.disabled = !clientId;

    Array.from(printerSelect.options).forEach(option => {

        if (option.value === '') {
            option.hidden = false;
            return;
        }

        option.hidden = option.dataset.client !== clientId;
    });
});
</script>

</body>
</html>
