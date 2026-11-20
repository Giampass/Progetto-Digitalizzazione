
<?php
require_once '../../config/database.php';
require_once '../../includes/technician.php';

// Recupera l'ID della lista
$listId = (int)($_GET['id'] ?? 0);

if ($listId <= 0) {
    die('Lista attività non valida.');
}

// Recupera la lista
$stmt = $pdo->prepare("
    SELECT
        a.*,
        t.name AS current_technician
    FROM agenda_lists a
    LEFT JOIN technicians t
        ON a.technician_id = t.id
    WHERE a.id = ?
");
$stmt->execute([$listId]);

$agendaList = $stmt->fetch();

if (!$agendaList) {
    die('Lista attività non trovata.');
}

// Recupera le attività della lista
$stmt = $pdo->prepare("
    SELECT *
    FROM agenda_items
    WHERE agenda_list_id = ?
    ORDER BY sort_order ASC, id ASC
");
$stmt->execute([$listId]);

$items = $stmt->fetchAll();

// Statistiche
$totalItems = count($items);
$completedItems = 0;
$pendingItems = 0;

foreach ($items as $item) {
    if ($item['status'] === 'completed') {
        $completedItems++;
    } else {
        $pendingItems++;
    }
}

// Funzioni
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function agendaStatusLabel($status) {
    $labels = [
        'planned' => 'Pianificata',
        'completed' => 'Completata',
        'cancelled' => 'Annullata'
    ];

    return $labels[$status] ?? $status;
}

function taskStatusLabel($status) {
    $labels = [
        'pending' => 'Da effettuare',
        'completed' => 'Completata'
    ];

    return $labels[$status] ?? $status;
}

$technician = $agendaList['current_technician']
    ?: $agendaList['technician_name']
    ?: 'Non disponibile';

?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dettaglio lista | SELCOCOPY</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

<div class="app-container">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="main-content">

        <header class="topbar">

            <div>
                <h1>
                    <?= e($agendaList['title'] ?: 'Lista attività #' . $agendaList['id']) ?>
                </h1>

                <p>Dettaglio delle attività programmate</p>
            </div>

            <div class="date">
                <?= date('d/m/Y') ?>
            </div>

        </header>

        <section class="content">

            <?php if (isset($_GET['deleted'])): ?>
                <div class="alert-success">
                    Attività eliminata correttamente!
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['updated'])): ?>
                <div class="alert-success">
                    Attività modificata correttamente!
                </div>
            <?php endif; ?>

            <!-- Informazioni lista -->

            <div class="agenda-detail-header">

                <div class="agenda-detail-info">

                    <div class="agenda-detail-field">
                        <span>Data attività</span>

                        <strong>
                            <?= date('d/m/Y', strtotime($agendaList['list_date'])) ?>
                        </strong>
                    </div>

                    <div class="agenda-detail-field">
                        <span>Tecnico</span>

                        <strong>
                            <?= e($technician) ?>
                        </strong>
                    </div>

                    <div class="agenda-detail-field">
                        <span>Stato lista</span>

                        <strong>
                            <span class="agenda-status status-<?= e($agendaList['status']) ?>">
                                <?= e(agendaStatusLabel($agendaList['status'])) ?>
                            </span>
                        </strong>
                    </div>

                </div>

                <div class="agenda-detail-actions">

                    <a href="index.php" class="btn btn-secondary">
                        ← Torna alle liste
                    </a>

                    <a href="add-item.php?list_id=<?= (int)$agendaList['id'] ?>"
                       class="btn btn-primary">
                        + Aggiungi attività
                    </a>

                </div>

            </div>

            <!-- Statistiche -->

            <div class="agenda-statistics">

                <div class="agenda-stat-card">
                    <span class="agenda-stat-number">
                        <?= $totalItems ?>
                    </span>

                    <span class="agenda-stat-label">
                        Totale attività
                    </span>
                </div>

                <div class="agenda-stat-card">
                    <span class="agenda-stat-number">
                        <?= $pendingItems ?>
                    </span>

                    <span class="agenda-stat-label">
                        Da effettuare
                    </span>
                </div>

                <div class="agenda-stat-card">
                    <span class="agenda-stat-number">
                        <?= $completedItems ?>
                    </span>

                    <span class="agenda-stat-label">
                        Completate
                    </span>
                </div>

            </div>

            <!-- Lista attività -->

            <div class="section-header">

                <div>
                    <h2>Attività programmate</h2>

                    <p>
                        <?= $totalItems ?>
                        attività presenti nella lista
                    </p>
                </div>

            </div>

            <?php if (!empty($items)): ?>

                <div class="agenda-items-container">

                    <?php foreach ($items as $index => $item): ?>

                        <article class="agenda-item-card">

                            <div class="agenda-item-number">
                                <?= $index + 1 ?>
                            </div>

                            <div class="agenda-item-content">

                                <div class="agenda-item-top">

                                    <div>

                                        <h3>
                                            <?= e($item['client_name']) ?>
                                        </h3>

                                        <?php if (!empty($item['printer_brand']) || !empty($item['printer_model'])): ?>

                                            <p class="agenda-item-printer">
                                                🖨️
                                                <?= e($item['printer_brand']) ?>
                                                <?= e($item['printer_model']) ?>

                                                <?php if (!empty($item['printer_serial'])): ?>
                                                    <span>
                                                        (S/N: <?= e($item['printer_serial']) ?>)
                                                    </span>
                                                <?php endif; ?>

                                            </p>

                                        <?php else: ?>

                                            <p class="agenda-item-printer">
                                                Nessuna stampante associata
                                            </p>

                                        <?php endif; ?>

                                    </div>

                                    <span class="task-status status-task-<?= e($item['status']) ?>">
                                        <?= e(taskStatusLabel($item['status'])) ?>
                                    </span>

                                </div>

                                <div class="agenda-item-details">

                                    <?php if (!empty($item['client_address'])): ?>

                                        <div>
                                            <span>📍</span>

                                            <?= e($item['client_address']) ?>

                                            <?php if (!empty($item['client_city'])): ?>
                                                , <?= e($item['client_city']) ?>
                                            <?php endif; ?>

                                            <?php if (!empty($item['client_province'])): ?>
                                                (<?= e($item['client_province']) ?>)
                                            <?php endif; ?>
                                        </div>

                                    <?php endif; ?>

                                    <?php if (!empty($item['client_phone'])): ?>

                                        <div>
                                            <span>📞</span>
                                            <?= e($item['client_phone']) ?>
                                        </div>

                                    <?php endif; ?>

                                </div>

                                <div class="agenda-task-description">
                                    
                                    <strong>Intervento da effettuare</strong>
                                    
                                    <p>
                                        <?= nl2br(e($item['task_description'])) ?>
                                    </p>
                                </div>


                                <div class="agenda-item-actions">


                                    <?php if ($item['status'] === 'pending'): ?>

                                        <form action="complete-item.php" method="POST">

                                            <input type="hidden" name="id"
                                                value="<?= (int)$item['id'] ?>">

                                            <input type="hidden" name="list_id"
                                                value="<?= (int)$agendaList['id'] ?>">

                                            <button type="submit" class="btn btn-success">
                                                ✓ Completa attività
                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <form action="reopen-item.php" method="POST">

                                            <input type="hidden" name="id"
                                                value="<?= (int)$item['id'] ?>">

                                            <input type="hidden" name="list_id"
                                                value="<?= (int)$agendaList['id'] ?>">

                                            <button type="submit" class="btn btn-warning">
                                                ↺ Riapri attività
                                            </button>

                                        </form>

                                    <?php endif; ?>
                                   
                                    <a href="edit-item.php?id=<?= (int)$item['id'] ?>"
                                       class="btn btn-secondary">
                                        Modifica
                                    </a>

                                    <form action="delete-item.php" method="POST"
                                          onsubmit="return confirm('Sei sicuro di voler eliminare questa attività?');">

                                        <input type="hidden" name="id"
                                               value="<?= (int)$item['id'] ?>">
                                                                    
                                        <input type="hidden" name="list_id"
                                               value="<?= (int)$agendaList['id'] ?>">
                                                                    
                                        <button type="submit" class="btn btn-danger">
                                            Elimina
                                        </button>
                                                                    
                                    </form>
                                                                    
                                </div>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="empty-state">

                    <div class="empty-state-content">

                        <span class="empty-state-icon">📋</span>

                        <strong>Nessuna attività presente</strong>

                        <p>
                            Questa lista non contiene ancora attività.
                            Aggiungi la prima visita utilizzando il pulsante qui sopra.
                        </p>

                    </div>

                </div>

            <?php endif; ?>

        </section>

    </main>

</div>

</body>
</html>
