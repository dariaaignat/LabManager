<?php
require_once 'auth.php';
necesar_login();
require_once 'db_connect.php';

// Filtre
$data_start = $_GET['f_start'] ?? '';
$data_end   = $_GET['f_end']   ?? '';

$where  = "WHERE 1=1";
$params = [];
$types  = '';

if (!empty($data_start)) { $where .= " AND c.data_receptionare >= ?"; $params[] = $data_start; $types .= 's'; }
if (!empty($data_end))   { $where .= " AND c.data_receptionare <= ?"; $params[] = $data_end;   $types .= 's'; }

$sql = "
    SELECT c.nr_comanda, c.data_receptionare,
           p.cod_proba, p.denumire_proba,
           a.denumire AS analiza, a.standard,
           GROUP_CONCAT(
               CONCAT('U', re.nr_esantion, ': ', COALESCE(re.rezultat, '—'))
               ORDER BY re.nr_esantion
               SEPARATOR ' | '
           ) AS rezultate
    FROM comenzi c
    JOIN probe p ON p.id_comanda = c.id
    JOIN probe_analize pa ON pa.id_proba = p.id
    JOIN analize a ON a.id = pa.id_analiza
    LEFT JOIN rezultate_esantioane re ON re.id_probe_analize = pa.id
    $where
    GROUP BY pa.id
    ORDER BY c.id DESC, p.id ASC, a.denumire ASC
";

if (!empty($params)) {
    $stmt = $cn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $q = $stmt->get_result();
} else {
    $q = $cn->query($sql);
}

$total = $q ? $q->num_rows : 0;
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registru R04 - LabManager</title>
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
            <h4 class="mb-0 fw-bold">Registru Microbiologic (R04)</h4>
            <p class="text-muted small mb-0">Evidența rezultatelor analizelor | <strong><?= $total ?></strong> înregistrări</p>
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
                    <label class="form-label fw-semibold small">De la data</label>
                    <input type="date" name="f_start" class="form-control form-control-sm" value="<?= htmlspecialchars($data_start) ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold small">Până la data</label>
                    <input type="date" name="f_end" class="form-control form-control-sm" value="<?= htmlspecialchars($data_end) ?>">
                </div>
                <div class="col-12 col-md-4 d-flex gap-2 align-items-end">
                    <button type="submit" class="btn btn-primary btn-sm">Filtrează</button>
                    <a href="registru_R04.php" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel R04 -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="mb-0 fw-bold">Registru R04 — Rezultate Analize Microbiologice</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0 align-middle" style="font-size:13px;">
                    <thead class="table-dark">
                        <tr>
                            <th class="text-center" style="width:40px;">Nr.</th>
                            <th style="width:80px;">Nr. Buletin</th>
                            <th style="width:90px;">Data primire</th>
                            <th style="width:100px;">Cod Probă</th>
                            <th>Denumire Probă</th>
                            <th>Analiză</th>
                            <th style="width:160px;">Standard</th>
                            <th>Rezultate eșantioane</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($q && $q->num_rows > 0):
                        $i = 1;
                        while ($r = $q->fetch_assoc()): ?>
                        <tr>
                            <td class="text-center text-muted"><?= $i++ ?></td>
                            <td class="text-center"><strong>#<?= htmlspecialchars($r['nr_comanda']) ?></strong></td>
                            <td class="small"><?= $r['data_receptionare'] ? date('d.m.Y', strtotime($r['data_receptionare'])) : '-' ?></td>
                            <td><span class="badge bg-secondary font-monospace"><?= htmlspecialchars($r['cod_proba']) ?></span></td>
                            <td><strong><?= htmlspecialchars($r['denumire_proba']) ?></strong></td>
                            <td><?= htmlspecialchars($r['analiza']) ?></td>
                            <td><small class="text-muted"><?= htmlspecialchars($r['standard'] ?: '-') ?></small></td>
                            <td>
                                <?php if ($r['rezultate']): ?>
                                    <small><?= htmlspecialchars($r['rezultate']) ?></small>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">În lucru</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">Nu există înregistrări în registru.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white text-muted small py-2">
            Registru R04 — Evidența rezultatelor microbiologice | © <?= date('Y') ?> Laborator de Analize Alimentare
        </div>
    </div>
</div>
</body>
</html>
