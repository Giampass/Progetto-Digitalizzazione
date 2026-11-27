
<?php
require_once '../../config/database.php';
require_once '../../includes/technician.php';

$listId = (int)($_GET['id'] ?? 0);

if ($listId <= 0) {
    die('Lista attività non valida.');
}

// Recupera la lista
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

// Recupera i tecnici attivi e mantiene visibile anche il tecnico attualmente assegnato
$stmt = $pdo->prepare("
    SELECT id, name
    FROM technicians
    WHERE active = 1 OR id = ?
    ORDER BY name ASC
");
$stmt->execute([$agendaList['technician_id']]);
$technicians = $stmt->fetchAll();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifica lista | SELCOCOPY</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>
<div class="app-container">

    <?php include '../../includes/sidebar.php'; ?>

    <main class="main-content">

        <header class="topbar">
            <div>
                <h1>Modifica lista attività</h1>
                <p><?= e($agendaList['title'] ?: 'Lista #' . $listId) ?></p>
            </div>
            <div class="date"><?= date('d/m/Y') ?></div>
        </header>

        <section class="content">

            <div class="section-header">
                <div>
                    <h2>Dati della lista</h2>
                    <p>Modifica le informazioni generali.</p>
                </div>
            </div>

            <div class="form-container">

                <form action="update-list.php" method="POST">

                    <input type="hidden" name="id"
                           value="<?= $listId ?>">

                    <div class="form-group">
                        <label for="title">Nome lista</label>
                        <input
                            type="text"
                            name="title"
                            id="title"
                            maxlength="150"
                            value="<?= e($agendaList['title']) ?>"
                            placeholder="Es. Interventi zona Teramo"
                        >
                    </div>

                    <div class="form-group">
                        <label for="list_date">Data attività *</label>
                        <input
                            type="date"
                            name="list_date"
                            id="list_date"
                            value="<?= e($agendaList['list_date']) ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="technician_id">Tecnico *</label>

                        <select name="technician_id" id="technician_id" required>
                            <option value="">Seleziona un tecnico</option>

                            <?php foreach ($technicians as $technician): ?>
                                <option
                                    value="<?= (int)$technician['id'] ?>"
                                    <?= (int)$technician['id'] === (int)$agendaList['technician_id'] ? 'selected' : '' ?>
                                >
                                    <?= e($technician['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-actions">

                        <a href="view.php?id=<?= $listId ?>"
                           class="btn btn-secondary">
                            Annulla
                        </a>

                        <button type="submit" class="btn btn-primary">
                            Salva modifiche
                        </button>

                    </div>

                </form>

            </div>

        </section>

    </main>
</div>
</body>
</html>
