<?php
require_once 'auth.php';
necesar_login();
require_once 'db_connect.php';

// Restricție acces — doar sef_laborator și administrator
if (!are_oricare_rol(['sef_laborator', 'administrator'])) {
    header('Location: index.php');
    exit;
}

// Filtre perioadă
$luna_start = $_GET['luna_start'] ?? '2000-01-01';
$luna_end   = $_GET['luna_end']   ?? date('Y-m-d');

// ── EXPORT CSV ──
if (isset($_GET['export_csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="raport_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM pentru Excel

    fputcsv($out, ['Nr. Comanda', 'Client', 'Data Receptie', 'Total (RON)', 'Status'], ';');

    $stmt_csv = $cn->prepare("
        SELECT c.nr_comanda, cl.societatea, c.data_receptionare, c.total, c.status
        FROM comenzi c JOIN clienti cl ON cl.id=c.id_client
        WHERE c.data_receptionare BETWEEN ? AND ?
        ORDER BY c.data_receptionare
    ");
    $stmt_csv->bind_param("ss", $luna_start, $luna_end);
    $stmt_csv->execute();
    $res_csv = $stmt_csv->get_result();
    while ($row = $res_csv->fetch_assoc()) {
        fputcsv($out, [
            $row['nr_comanda'],
            $row['societatea'],
            $row['data_receptionare'],
            number_format($row['total'], 2, ',', '.'),
            $row['status']
        ], ';');
    }
    fclose($out);
    exit;
}

// ── DATE STATISTICI ──

// Total comenzi în perioadă
$stmt1 = $cn->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(total),0) AS venituri FROM comenzi WHERE data_receptionare BETWEEN ? AND ?");
$stmt1->bind_param("ss", $luna_start, $luna_end);
$stmt1->execute();
$stat_general = $stmt1->get_result()->fetch_assoc();

// Comenzi finalizate vs în lucru
$stmt2 = $cn->prepare("SELECT status, COUNT(*) AS cnt FROM comenzi WHERE data_receptionare BETWEEN ? AND ? GROUP BY status");
$stmt2->bind_param("ss", $luna_start, $luna_end);
$stmt2->execute();
$stat_status = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

// Comenzi pe client (top 5)
$stmt3 = $cn->prepare("
    SELECT cl.societatea, COUNT(*) AS comenzi, COALESCE(SUM(c.total),0) AS total
    FROM comenzi c JOIN clienti cl ON cl.id=c.id_client
    WHERE c.data_receptionare BETWEEN ? AND ?
    GROUP BY cl.id, cl.societatea
    ORDER BY total DESC
    LIMIT 5
");
$stmt3->bind_param("ss", $luna_start, $luna_end);
$stmt3->execute();
$stat_clienti = $stmt3->get_result()->fetch_all(MYSQLI_ASSOC);

// Analize cele mai frecvente
$stmt4 = $cn->prepare("
    SELECT a.denumire, COUNT(*) AS frecventa, a.tarif
    FROM probe_analize pa
    JOIN analize a ON a.id=pa.id_analiza
    JOIN probe p ON p.id=pa.id_proba
    JOIN comenzi c ON c.id=p.id_comanda
    WHERE c.data_receptionare BETWEEN ? AND ?
    GROUP BY a.id, a.denumire, a.tarif
    ORDER BY frecventa DESC
    LIMIT 5
");
$stmt4->bind_param("ss", $luna_start, $luna_end);
$stmt4->execute();
$stat_analize = $stmt4->get_result()->fetch_all(MYSQLI_ASSOC);

// Lista comenzi în perioadă
$stmt5 = $cn->prepare("
    SELECT c.nr_comanda, cl.societatea, c.data_receptionare, c.data_eliberare, c.total, c.status
    FROM comenzi c JOIN clienti cl ON cl.id=c.id_client
    WHERE c.data_receptionare BETWEEN ? AND ?
    ORDER BY c.data_receptionare DESC
");
$stmt5->bind_param("ss", $luna_start, $luna_end);
$stmt5->execute();
$lista_comenzi = $stmt5->get_result();
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapoarte - LabManager</title>
    <style>
        @media print {
            .no-print { display: none !important; }
            .navbar   { display: none !important; }
        }
    </style>
</head>
<body>
<?php require 'navbar.php'; ?>

<div class="container-fluid px-4 py-4">
    <div class="d-flex align-items-center justify-content-between mb-4 no-print">
        <div>
            <h4 class="mb-0 fw-bold">Rapoarte & Statistici</h4>
            <p class="text-muted small mb-0">Activitate și venituri laborator</p>
        </div>
        <a href="index.php" class="btn btn-sm btn-outline-secondary">Înapoi</a>
    </div>

    <!-- Filtru perioadă -->
    <div class="card border-0 shadow-sm mb-4 no-print">
        <div class="card-body">
            <form method="get" class="row g-3 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold small">De la data</label>
                    <input type="date" name="luna_start" class="form-control form-control-sm"
                           value="<?= htmlspecialchars($luna_start) ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold small">Până la data</label>
                    <input type="date" name="luna_end" class="form-control form-control-sm"
                           value="<?= htmlspecialchars($luna_end) ?>">
                </div>
                <div class="col-12 col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm">Filtrează</button>
                    <a href="rapoarte.php" class="btn btn-outline-secondary btn-sm">Reset</a>
                    <a href="rapoarte.php?export_csv=1&luna_start=<?= urlencode($luna_start) ?>&luna_end=<?= urlencode($luna_end) ?>"
                       class="btn btn-outline-success btn-sm">Export CSV</a>
                    <button onclick="window.print()" type="button" class="btn btn-outline-secondary btn-sm">Print</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Statistici rapide -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm text-center py-3">
                <div style="font-size:32px;"></div>
                <div class="fs-3 fw-bold"><?= $stat_general['total'] ?></div>
                <div class="text-muted small">Comenzi în perioadă</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm text-center py-3">
                <div style="font-size:32px;"></div>
                <div class="fs-3 fw-bold text-success"><?= number_format($stat_general['venituri'], 2, ',', '.') ?></div>
                <div class="text-muted small">Venituri totale (RON)</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm text-center py-3">
                <div style="font-size:32px;"></div>
                <div class="fs-3 fw-bold text-primary">
                    <?php
                    $finalizate = 0;
                    foreach ($stat_status as $s) if ($s['status'] === 'finalizată') $finalizate = $s['cnt'];
                    echo $finalizate;
                    ?>
                </div>
                <div class="text-muted small">Comenzi finalizate</div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Top clienți -->
        <div class="col-12 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-bold">Top Clienți (după venituri)</h6>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">#</th>
                                <th>Client</th>
                                <th class="text-center">Comenzi</th>
                                <th class="text-end pe-3">Total (RON)</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($stat_clienti as $i => $cl): ?>
                            <tr>
                                <td class="ps-3 text-muted"><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars($cl['societatea']) ?></td>
                                <td class="text-center"><?= $cl['comenzi'] ?></td>
                                <td class="text-end pe-3 fw-bold"><?= number_format($cl['total'], 2, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($stat_clienti)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">Nu există date.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Analize frecvente -->
        <div class="col-12 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-bold">Analize Frecvente</h6>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">#</th>
                                <th>Analiză</th>
                                <th class="text-center">Frecvență</th>
                                <th class="text-end pe-3">Tarif</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($stat_analize as $i => $an): ?>
                            <tr>
                                <td class="ps-3 text-muted"><?= $i + 1 ?></td>
                                <td class="small"><?= htmlspecialchars($an['denumire']) ?></td>
                                <td class="text-center">
                                    <span class="badge bg-primary"><?= $an['frecventa'] ?>×</span>
                                </td>
                                <td class="text-end pe-3"><?= number_format($an['tarif'], 2) ?> RON</td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($stat_analize)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">Nu există date.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Lista comenzi în perioadă -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="mb-0 fw-bold">
                Comenzi în perioada
                <?= date('d.m.Y', strtotime($luna_start)) ?> —
                <?= date('d.m.Y', strtotime($luna_end)) ?>
            </h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Nr. Buletin</th>
                            <th>Client</th>
                            <th>Data recepției</th>
                            <th>Data eliberării</th>
                            <th class="text-end">Total (RON)</th>
                            <th class="text-center pe-3">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php while ($r = $lista_comenzi->fetch_assoc()): ?>
                        <tr>
                            <td class="ps-3"><strong>#<?= htmlspecialchars($r['nr_comanda']) ?></strong></td>
                            <td><?= htmlspecialchars($r['societatea']) ?></td>
                            <td class="small"><?= $r['data_receptionare'] ? date('d.m.Y', strtotime($r['data_receptionare'])) : '-' ?></td>
                            <td class="small">
                                <?= ($r['data_eliberare'] && $r['data_eliberare'] != '0000-00-00')
                                    ? '<span class="text-success">' . date('d.m.Y', strtotime($r['data_eliberare'])) . '</span>'
                                    : '<span class="text-warning">—</span>' ?>
                            </td>
                            <td class="text-end fw-bold"><?= number_format($r['total'], 2, ',', '.') ?></td>
                            <td class="text-center pe-3">
                                <?= $r['status'] === 'finalizată'
                                    ? '<span class="badge bg-success">Finalizată</span>'
                                    : '<span class="badge bg-warning text-dark">În lucru</span>' ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="4" class="text-end fw-bold ps-3">TOTAL PERIOADĂ:</td>
                            <td class="text-end fw-bold text-success fs-6"><?= number_format($stat_general['venituri'], 2, ',', '.') ?> RON</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>
