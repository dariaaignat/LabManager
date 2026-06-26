<?php
require_once 'auth.php';
necesar_login();
require_once 'db_connect.php';

$client_id  = isset($_GET['f_client']) ? (int)$_GET['f_client'] : 0;
$data_start = $_GET['f_start'] ?? '';
$data_end   = $_GET['f_end']   ?? '';

$params = [];
$types  = '';
$where  = "WHERE 1=1";

if ($client_id > 0) { $where .= " AND cl.id = ?"; $params[] = $client_id; $types .= 'i'; }
if (!empty($data_start)) { $where .= " AND c.data_receptionare >= ?"; $params[] = $data_start; $types .= 's'; }
if (!empty($data_end))   { $where .= " AND c.data_receptionare <= ?"; $params[] = $data_end;   $types .= 's'; }

$sql = "
    SELECT c.data_receptionare, c.nr_comanda, cl.societatea, cl.delegat,
           p.cod_proba, p.denumire_proba, p.starea_probei, p.cantitate_lot,
           p.data_fabricatie, p.data_expirare, p.nr_esantioane,
           GROUP_CONCAT(a.denumire ORDER BY a.denumire SEPARATOR ', ') AS analize
    FROM probe p
    JOIN comenzi c ON p.id_comanda = c.id
    JOIN clienti cl ON cl.id = c.id_client
    LEFT JOIN probe_analize pa ON pa.id_proba = p.id
    LEFT JOIN analize a ON a.id = pa.id_analiza
    $where
    GROUP BY p.id
    ORDER BY c.data_receptionare DESC, p.cod_proba DESC
";

if (!empty($params)) {
    $stmt = $cn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $q = $stmt->get_result();
} else {
    $q = $cn->query($sql);
}

$clienti_list = $cn->query("SELECT id, societatea FROM clienti ORDER BY societatea ASC");
$total_probe  = $q ? $q->num_rows : 0;
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registru R01 - LabManager</title>
    <style>
        @media print {
            .no-print { display: none !important; }
            .navbar   { display: none !important; }
            body { font-size: 10px; }
            .table th, .table td { padding: 4px 6px !important; }
        }
    </style>
</head>
<body>
<?php require 'navbar.php'; ?>

<div class="container-fluid px-4 py-4">
    <div class="d-flex align-items-center justify-content-between mb-4 no-print">
        <div>
            <h4 class="mb-0 fw-bold">Registru Unic de Primire Probe (R01)</h4>
            <p class="text-muted small mb-0">Evidența recepției probelor | <strong><?= $total_probe ?></strong> înregistrări</p>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-sm btn-outline-secondary">Print / PDF</button>
            <a href="index.php" class="btn btn-sm btn-outline-secondary">Înapoi</a>
        </div>
    </div>

    <!-- Filtre -->
    <div class="card border-0 shadow-sm mb-4 no-print">
        <div class="card-body">
            <form method="get" class="row g-3 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold small">Client</label>
                    <select name="f_client" class="form-select form-select-sm">
                        <option value="">— Toți clienții —</option>
                        <?php while ($cl = $clienti_list->fetch_assoc()): ?>
                            <option value="<?= $cl['id'] ?>" <?= $client_id == $cl['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cl['societatea']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label fw-semibold small">De la data</label>
                    <input type="date" name="f_start" class="form-control form-control-sm" value="<?= htmlspecialchars($data_start) ?>">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label fw-semibold small">Până la data</label>
                    <input type="date" name="f_end" class="form-control form-control-sm" value="<?= htmlspecialchars($data_end) ?>">
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm">Filtrează</button>
                    <a href="registru_R01.php" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="mb-0 fw-bold">Registru R01 — Primire Probe</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0 align-middle" style="font-size:13px;">
                    <thead class="table-dark">
                        <tr>
                            <th class="text-center" style="width:40px;">Nr.</th>
                            <th style="width:90px;">Data primire</th>
                            <th style="width:80px;">Nr. Buletin</th>
                            <th>Client / Delegat</th>
                            <th style="width:100px;">Cod Probă</th>
                            <th>Denumire Probă</th>
                            <th>Cantitate recepționată</th>
                            <th>Analize solicitate</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($q && $q->num_rows > 0):
                        $i = 1;
                        while ($r = $q->fetch_assoc()): ?>
                        <tr>
                            <td class="text-center text-muted"><?= $i++ ?></td>
                            <td class="small"><?= $r['data_receptionare'] ? date('d.m.Y', strtotime($r['data_receptionare'])) : '-' ?></td>
                            <td class="text-center"><strong>#<?= htmlspecialchars($r['nr_comanda']) ?></strong></td>
                            <td>
                                <strong><?= htmlspecialchars($r['societatea']) ?></strong><br>
                                <small class="text-muted"><?= htmlspecialchars($r['delegat'] ?: '-') ?></small>
                            </td>
                            <td><span class="badge bg-secondary font-monospace"><?= htmlspecialchars($r['cod_proba']) ?></span></td>
                            <td>
                                <?= htmlspecialchars($r['denumire_proba']) ?><br>
                                <small class="text-muted">
                                    <?php if ($r['data_fabricatie'] && $r['data_fabricatie'] != '0000-00-00'): ?>Fab: <?= date('d.m.Y', strtotime($r['data_fabricatie'])) ?><?php endif; ?>
                                    <?php if ($r['data_expirare'] && $r['data_expirare'] != '0000-00-00'): ?> | Exp: <?= date('d.m.Y', strtotime($r['data_expirare'])) ?><?php endif; ?>
                                </small>
                            </td>
                            <td class="small"><?= htmlspecialchars($r['cantitate_lot'] ?: $r['starea_probei'] ?: '-') ?></td>
                            <td class="small text-muted"><?= htmlspecialchars($r['analize'] ?: '-') ?></td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">Nu au fost găsite probe conform filtrelor selectate.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white text-muted small py-2">
            Registru R01 — Evidența primirii probelor | © <?= date('Y') ?> Laborator de Analize Alimentare
        </div>
    </div>
</div>
</body>
</html>
