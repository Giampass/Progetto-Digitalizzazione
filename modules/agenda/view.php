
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

$technician = $agendaList['current_technician']
    ?: $agendaList['technician_name']
    ?: 'Non disponibile';

?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dettaglio lista | SelcoCOPY</title>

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

            <?php if (isset($_GET['list_updated'])): ?>
                <div class="alert-success">
                    Lista modificata correttamente!
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['cancelled'])): ?>
                <div class="alert-success">
                    Lista annullata correttamente!
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['reactivated'])): ?>
                <div class="alert-success">
                    Lista riattivata correttamente!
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

                    <a href="edit-list.php?id=<?= (int)$agendaList['id'] ?>"
                       class="btn btn-secondary">
                        Modifica lista
                    </a>

                    <a href="pdf.php?id=<?= (int)$agendaList['id'] ?>"
                       target="_blank"
                       class="btn btn-primary">
                        Genera PDF
                    </a>

                    <a href="add-item.php?list_id=<?= (int)$agendaList['id'] ?>"
                       class="btn btn-primary">
                        + Aggiungi attività
                    </a>

                    <?php if ($agendaList['status'] === 'cancelled'): ?>

                        <form action="reactivate-list.php"
                              method="POST"
                              onsubmit="return confirm('Vuoi riattivare questa lista?');">

                            <input type="hidden"
                                   name="id"
                                   value="<?= (int)$agendaList['id'] ?>">

                            <button type="submit" class="btn btn-success">
                                Riattiva lista
                            </button>

                        </form>

                    <?php else: ?>

                        <form action="cancel-list.php"
                              method="POST"
                              onsubmit="return confirm('Sei sicuro di voler annullare questa lista?');">

                            <input type="hidden"
                                   name="id"
                                   value="<?= (int)$agendaList['id'] ?>">

                            <button type="submit" class="btn btn-warning">
                                Annulla lista
                            </button>

                        </form>

                    <?php endif; ?>

                    <form action="delete-list.php"
                          method="POST"
                          onsubmit="return confirm('ATTENZIONE: la lista e tutte le attività associate verranno eliminate definitivamente. Continuare?');">

                        <input type="hidden"
                               name="id"
                               value="<?= (int)$agendaList['id'] ?>">

                        <button type="submit" class="btn btn-danger">
                            Elimina lista
                        </button>

                    </form>

                </div>

            </div>

            <!-- Lista attività -->

            <div class="section-header">

                <div>
                    <h2>Attività programmate</h2>

                    <p>
                        <?= count($items) ?>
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

                                            </p>

                                        <?php else: ?>

                                            <p class="agenda-item-printer">
                                                Nessuna stampante associata
                                            </p>

                                        <?php endif; ?>

                                    </div>

                                </div>

                                <div class="agenda-item-details">

                                    <?php if (!empty($item['client_address']) || !empty($item['client_city'])): ?>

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
