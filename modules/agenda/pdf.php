
<?php

require_once '../../config/database.php';
require_once '../../includes/technician.php';
require_once '../../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Verifica ID lista
$listId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$listId) {
    die('Lista attività non valida.');
}

// Recupera la lista
$stmt = $pdo->prepare("
    SELECT *
    FROM agenda_lists
    WHERE id = ?
");
$stmt->execute([$listId]);

$agendaList = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$agendaList) {
    die('Lista attività non trovata.');
}

// Recupera tutte le attività
$stmt = $pdo->prepare("
    SELECT *
    FROM agenda_items
    WHERE agenda_list_id = ?
    ORDER BY sort_order ASC, id ASC
");

$stmt->execute([$listId]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Funzione sicurezza HTML
function pdfEscape($value): string {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Formatta data
$date = date(
    'd/m/Y',
    strtotime($agendaList['list_date'])
);

// Configurazione Dompdf
$options = new Options();
$options->set('isRemoteEnabled', false);
$options->set('defaultFont', 'DejaVu Sans');

$dompdf = new Dompdf($options);

// Inizio documento HTML
$html = '
<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="UTF-8">

<style>

@page {
    margin: 35px 40px;
}

body {
    font-family: DejaVu Sans, sans-serif;
    font-size: 11px;
    color: #172033;
}

.header {
    text-align: center;
    border-bottom: 3px solid #172033;
    padding-bottom: 15px;
    margin-bottom: 20px;
}

.company {
    font-size: 25px;
    font-weight: bold;
    letter-spacing: 1px;
}

.company span {
    color: #c70c0c;
}

.subtitle {
    font-size: 10px;
    color: #64748b;
    margin-top: 5px;
}

.document-title {
    font-size: 19px;
    font-weight: bold;
    margin-top: 18px;
}

.agenda-info {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 22px;
}

.agenda-info td {
    padding: 10px;
    border: 1px solid #dbe2ea;
    background: #f8fafc;
}

.label {
    color: #64748b;
    font-size: 9px;
    text-transform: uppercase;
    margin-bottom: 5px;
}

.value {
    font-size: 12px;
    font-weight: bold;
}

.visit {
    border: 1px solid #dbe2ea;
    margin-bottom: 18px;
    page-break-inside: avoid;
}

.visit-header {
    background: #172033;
    color: white;
    padding: 10px;
    font-size: 13px;
    font-weight: bold;
}

.visit-content {
    padding: 12px;
}

.section-title {
    font-size: 10px;
    font-weight: bold;
    color: #64748b;
    margin-bottom: 6px;
    text-transform: uppercase;
}

.client-name {
    font-size: 14px;
    font-weight: bold;
    margin-bottom: 7px;
}

.data {
    margin-bottom: 5px;
    line-height: 1.5;
}

.printer {
    background: #f1f5f9;
    padding: 9px;
    margin-top: 10px;
    margin-bottom: 10px;
}

.task {
    padding: 10px;
    border-left: 3px solid #c70c0c;
    background: #f8fafc;
    line-height: 1.6;
}

.status {
    margin-top: 14px;
    padding-top: 10px;
    border-top: 1px solid #dbe2ea;
}

.checkbox {
    font-size: 12px;
    font-weight: bold;
}

.footer {
    margin-top: 20px;
    border-top: 1px solid #dbe2ea;
    padding-top: 8px;
    text-align: center;
    font-size: 9px;
    color: #64748b;
}

.empty {
    padding: 20px;
    text-align: center;
    background: #f8fafc;
}

</style>
</head>

<body>

<div class="header">

    <div class="company">
        SELCO<span>COPY</span> s.r.l.
    </div>

    <div class="subtitle">
        ASSISTENZE E VENDITA MACCHINE PER UFFICIO
    </div>

    <div class="document-title">
        ORDINE DI LAVORO
    </div>

</div>

<table class="agenda-info">
<tr>
    <td width="50%">
        <div class="label">Nome agenda</div>
        <div class="value">'
            . pdfEscape($agendaList['title'] ?: 'Agenda interventi') .
        '</div>
    </td>

    <td width="50%">
        <div class="label">Data programmata</div>
        <div class="value">' . $date . '</div>
    </td>
</tr>

<tr>
    <td colspan="2">
        <div class="label">Tecnico assegnato</div>
        <div class="value">'
            . pdfEscape($agendaList['technician_name'] ?: 'Non assegnato') .
        '</div>
    </td>
</tr>
</table>
';

// Elenco attività
if (count($items) > 0) {

    foreach ($items as $index => $item) {

        $number = $index + 1;

        $addressParts = array_filter([
            $item['client_address'],
            $item['client_city'],
            $item['client_province']
        ], function ($value) {
            return trim((string)$value) !== '';
        });

        $address = implode(', ', $addressParts);

        $printerName = trim(
            ($item['printer_brand'] ?? '') . ' ' .
            ($item['printer_model'] ?? '')
        );

        $html .= '
        <div class="visit">

            <div class="visit-header">
                INTERVENTO N. ' . $number . '
            </div>

            <div class="visit-content">

                <div class="section-title">
                    Cliente
                </div>

                <div class="client-name">'
                    . pdfEscape($item['client_name']) .
                '</div>

                <div class="data">
                    <strong>Indirizzo:</strong> '
                    . pdfEscape($address ?: 'Non disponibile') .
                '</div>

                <div class="data">
                    <strong>Telefono:</strong> '
                    . pdfEscape($item['client_phone'] ?: 'Non disponibile') .
                '</div>

                <div class="printer">

                    <div class="section-title">
                        Stampante
                    </div>

                    <strong>'
                        . pdfEscape($printerName ?: 'Nessuna stampante associata') .
                    '</strong>

                    <br>

                    <span>
                        Seriale: '
                        . pdfEscape($item['printer_serial'] ?: 'Non disponibile') .
                    '</span>

                </div>

                <div class="section-title">
                    Intervento da effettuare
                </div>

                <div class="task">'
                    . nl2br(pdfEscape($item['task_description'])) .
                '</div>

                <div class="status">
                    <span class="checkbox">'
                        . ($item['status'] === 'completed'
                            ? '[X] INTERVENTO COMPLETATO'
                            : '[ ] INTERVENTO DA EFFETTUARE') .
                    '</span>
                </div>

            </div>

        </div>';
    }

} else {

    $html .= '
    <div class="empty">
        Nessuna attività presente in questa agenda.
    </div>';
}

// Firme
$html .= '

<div class="footer">
    SELCOCOPY s.r.l. - Ordine di lavoro - ' . $date . '
</div>

</body>
</html>
';

// Generazione PDF
$dompdf->loadHtml($html, 'UTF-8');

$dompdf->setPaper('A4', 'portrait');

$dompdf->render();

// Visualizza PDF nel browser
$filename = 'Agenda_' . $listId . '_' .
    date('Ymd', strtotime($agendaList['list_date'])) . '.pdf';

$dompdf->stream($filename, [
    'Attachment' => false
]);

exit;
