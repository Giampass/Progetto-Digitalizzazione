
<?php
require_once '../../config/database.php';
require_once '../../includes/technician.php';

$technicianId = requireTechnician();

if (empty($_SESSION['csrf_agenda'])) {
    $_SESSION['csrf_agenda'] = bin2hex(random_bytes(32));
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

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$taskTypes = [
    'Consegna',
    'Assistenza',
    'Configurazione',
    'Consegna Macchina'
];
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Nuova agenda | SELCOCOPY</title>

    <link rel="stylesheet" href="../../assets/css/style.css">

    <style>
        .agenda-create-container {
            max-width: 1050px;
        }

        .agenda-create-container .form-group {
            margin-bottom: 14px;
        }

        .agenda-create-container label {
            display: block;
            margin-bottom: 5px;
            font-size: 13px;
            font-weight: 600;
        }

        .agenda-create-container input,
        .agenda-create-container select {
            width: 100%;
            height: 38px;
            padding: 7px 10px;
            font-size: 13px;
            box-sizing: border-box;
        }

        .agenda-general-data {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 28px;
        }

        .agenda-activity-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 16px;
        }

        .agenda-activity-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 18px;
        }

        .agenda-activity-header h3 {
            margin: 0;
            font-size: 16px;
        }

        .agenda-activity-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0 18px;
        }

        .agenda-client-data {
            background: #f8fafc;
            border: 1px solid #e5eaf0;
            border-radius: 8px;
            padding: 14px;
            margin: 8px 0 18px;
        }

        .agenda-client-data h4 {
            margin: 0 0 12px;
            font-size: 13px;
        }

        .agenda-client-data input {
            background: #f1f3f5;
            color: #555;
        }

        .agenda-task-options {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 9px;
            margin-top: 8px;
        }

        .agenda-task-option {
            position: relative;
        }

        .agenda-task-option input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .agenda-task-option label {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 45px;
            padding: 8px;
            border: 1px solid #dbe2ea;
            border-radius: 7px;
            background: #fff;
            cursor: pointer;
            text-align: center;
            font-size: 12px;
            transition: .2s;
        }

        .agenda-task-option label:hover {
            background: #f8fafc;
            border-color: #64748b;
        }

        .agenda-task-option input:checked + label {
            background: #172033;
            color: #fff;
            border-color: #172033;
        }

        .agenda-task-option input:focus-visible + label {
            outline: 2px solid #2563eb;
            outline-offset: 3px;
        }

        .agenda-add-button {
            width: 100%;
            padding: 13px;
            border: 2px dashed #cbd5e1;
            border-radius: 8px;
            background: #f8fafc;
            color: #334155;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            margin-bottom: 25px;
        }

        .agenda-add-button:hover {
            background: #f1f5f9;
            border-color: #64748b;
        }

        .agenda-remove-button {
            border: none;
            background: #fee2e2;
            color: #991b1b;
            padding: 7px 11px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
        }

        .agenda-remove-button:hover {
            background: #fecaca;
        }

        .agenda-create-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-top: 20px;
        }

        .agenda-create-actions button {
            min-width: 180px;
        }

        .agenda-section-title {
            margin-bottom: 15px;
        }

        .agenda-section-title h2 {
            margin-bottom: 5px;
        }

        .agenda-section-title p {
            color: #64748b;
            font-size: 13px;
        }

        @media(max-width: 700px) {
            .agenda-general-data,
            .agenda-activity-grid {
                grid-template-columns: 1fr;
            }

            .agenda-task-options {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .agenda-create-actions {
                flex-direction: column;
            }

            .agenda-create-actions > * {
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
                <h1>Nuova agenda</h1>
                <p>Crea una giornata di lavoro e aggiungi le attività.</p>
            </div>

            <div class="date"><?= date('d/m/Y') ?></div>
        </header>

        <section class="content">

            <div class="form-container agenda-create-container">

                <form action="save.php" method="POST" id="agendaForm">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION['csrf_agenda']) ?>"
                    >

                    <!-- DATI GENERALI -->

                    <div class="agenda-section-title">
                        <h2>Informazioni agenda</h2>
                        <p>Inserisci la data e il nome della giornata di lavoro.</p>
                    </div>

                    <div class="agenda-general-data">

                        <div class="form-group">
                            <label for="list_date">Data attività *</label>

                            <input
                                type="date"
                                id="list_date"
                                name="list_date"
                                value="<?= date('Y-m-d') ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="title">Nome lista (facoltativo)</label>

                            <input
                                type="text"
                                id="title"
                                name="title"
                                maxlength="150"
                                placeholder="Es. Interventi zona Teramo"
                            >
                        </div>

                    </div>

                    <hr>

                    <!-- ATTIVITÀ -->

                    <div class="agenda-section-title">
                        <h2>Attività della giornata</h2>
                        <p>Aggiungi tutti i clienti e i lavori da effettuare.</p>
                    </div>

                    <div id="activitiesContainer"></div>

                    <button
                        type="button"
                        class="agenda-add-button"
                        id="addActivityButton"
                    >
                        + Aggiungi attività
                    </button>

                    <div class="agenda-create-actions">

                        <a href="index.php" class="btn-secondary">
                            Annulla
                        </a>

                        <button type="submit" class="btn-primary">
                            Salva Agenda
                        </button>

                    </div>

                </form>

            </div>

        </section>

    </main>

</div>

<!-- MODELLO ATTIVITÀ -->

<template id="activityTemplate">

    <div class="agenda-activity-card">

        <div class="agenda-activity-header">

            <h3 class="activity-title">Attività</h3>

            <button
                type="button"
                class="agenda-remove-button remove-activity"
            >
                Elimina
            </button>

        </div>

        <div class="agenda-activity-grid">

            <div class="form-group">

                <label>Cliente *</label>

                <select
                    name="items[__INDEX__][client_id]"
                    class="activity-client"
                    required
                >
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

                <label>Stampante</label>

                <select
                    name="items[__INDEX__][printer_id]"
                    class="activity-printer"
                    disabled
                >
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

            </div>

        </div>

        <div class="agenda-client-data">

            <h4>Dati del cliente</h4>

            <div class="agenda-activity-grid">

                <div class="form-group">
                    <label>Indirizzo</label>
                    <input type="text" class="client-address" readonly>
                </div>

                <div class="form-group">
                    <label>Città</label>
                    <input type="text" class="client-city" readonly>
                </div>

                <div class="form-group">
                    <label>Provincia</label>
                    <input type="text" class="client-province" readonly>
                </div>

                <div class="form-group">
                    <label>Telefono</label>
                    <input type="text" class="client-phone" readonly>
                </div>

            </div>

        </div>

        <div class="form-group">

            <label>Descrizione attività *</label>

            <div class="agenda-task-options">

                <?php foreach ($taskTypes as $index => $task): ?>

                    <div class="agenda-task-option">

                        <input
                            type="radio"
                            name="items[__INDEX__][task_description]"
                            id="task___INDEX___<?= $index ?>"
                            value="<?= e($task) ?>"
                            required
                        >

                        <label for="task___INDEX___<?= $index ?>">
                            <?= e($task) ?>
                        </label>

                    </div>

                <?php endforeach; ?>

            </div>

        </div>

    </div>

</template>

<script>

const container = document.getElementById('activitiesContainer');
const template = document.getElementById('activityTemplate');
const addButton = document.getElementById('addActivityButton');

let activityCounter = 0;

function addActivity() {

    const index = activityCounter++;

    const html = template.innerHTML.replaceAll(
        '__INDEX__',
        index
    );

    container.insertAdjacentHTML('beforeend', html);

    updateActivityTitles();

    const cards = container.querySelectorAll('.agenda-activity-card');
    cards[cards.length - 1].scrollIntoView({
        behavior: 'smooth',
        block: 'nearest'
    });
}

function updateActivityTitles() {

    const cards = container.querySelectorAll('.agenda-activity-card');

    cards.forEach((card, index) => {

        card.querySelector('.activity-title').textContent =
            'Attività ' + (index + 1);

        const removeButton = card.querySelector('.remove-activity');

        removeButton.style.display =
            cards.length > 1 ? 'block' : 'none';
    });
}

// Aggiunta attività
addButton.addEventListener('click', addActivity);

// Eliminazione attività
container.addEventListener('click', function(event) {

    if (event.target.classList.contains('remove-activity')) {

        event.target.closest('.agenda-activity-card').remove();

        updateActivityTitles();
    }
});

// Selezione cliente e aggiornamento stampante
container.addEventListener('change', function(event) {

    if (!event.target.classList.contains('activity-client')) {
        return;
    }

    const card = event.target.closest('.agenda-activity-card');

    const clientSelect = event.target;
    const printerSelect = card.querySelector('.activity-printer');

    const selected = clientSelect.options[clientSelect.selectedIndex];

    card.querySelector('.client-address').value =
        selected.dataset.address || '';

    card.querySelector('.client-city').value =
        selected.dataset.city || '';

    card.querySelector('.client-province').value =
        selected.dataset.province || '';

    card.querySelector('.client-phone').value =
        selected.dataset.phone || '';

    const clientId = clientSelect.value;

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

// Crea automaticamente la prima attività
addActivity();

</script>

</body>
</html>
