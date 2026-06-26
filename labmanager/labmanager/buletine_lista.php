<?php
require_once 'auth.php';
necesar_login();
require_once 'db_connect.php';

$rol = $_SESSION['u']['rol'] ?? '';

$stmt = $cn->prepare("
    SELECT c.id, c.nr_comanda, c.status, cl.societatea,
           c.data_receptionare, c.data_eliberare, c.total
    FROM comenzi c
    JOIN clienti cl ON cl.id = c.id_client
    ORDER BY c.id DESC
");
$stmt->execute();
$q = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buletine de Analiză - LabManager</title>
</head>
<body>
<?php require 'navbar.php'; ?>

<div class="container-fluid px-4 py-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">Buletine de Analiză</h4>
            <p class="text-muted small mb-0">Lista rapoartelor de încercare emise</p>
        </div>
        <a href="index.php" class="btn btn-sm btn-outline-secondary">Înapoi</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Nr. Buletin</th>
                            <th>Client</th>
                            <th>Data recepției</th>
                            <th>Data eliberării</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th class="text-end pe-3">Acțiuni</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($q && $q->num_rows > 0):
                        $nr = 1;
                        while ($b = $q->fetch_assoc()): ?>
                        <tr>
                            <td class="ps-3 text-muted small"><?= $nr++ ?></td>
                            <td><strong>#<?= htmlspecialchars($b['nr_comanda']) ?></strong></td>
                            <td><?= htmlspecialchars($b['societatea']) ?></td>
                            <td class="small">
                                <?= ($b['data_receptionare'] && $b['data_receptionare'] != '0000-00-00')
                                    ? date('d.m.Y', strtotime($b['data_receptionare'])) : '-' ?>
                            </td>
                            <td class="small fw-bold">
                                <?php if ($b['data_eliberare'] && $b['data_eliberare'] != '0000-00-00'): ?>
                                    <span class="text-success"><?= date('d.m.Y', strtotime($b['data_eliberare'])) ?></span>
                                <?php else: ?>
                                    <span class="text-warning">În lucru</span>
                                <?php endif; ?>
                            </td>
                            <td class="small"><?= number_format($b['total'], 2) ?> RON</td>
                            <td>
                                <?php if ($b['status'] === 'finalizată'): ?>
                                    <span class="badge bg-success">Finalizat</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">În lucru</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-3">
                                <a href="buletine.php?id=<?= (int)$b['id'] ?>"
                                   class="btn btn-sm btn-outline-primary py-0 px-2 me-1">Vezi</a>
                                <?php if (in_array($rol, ['sef_laborator', 'administrator'])): ?>
                                    <a href="buletine.php?id=<?= (int)$b['id'] ?>"
                                       class="btn btn-sm btn-outline-success py-0 px-2">Completează</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">Nu există buletine înregistrate.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>
