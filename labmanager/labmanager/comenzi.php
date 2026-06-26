<?php
require_once 'auth.php';
necesar_login();
require_once 'db_connect.php';

$rol_curent = $_SESSION['u']['rol'] ?? '';
$este_sef   = in_array($rol_curent, ['sef_laborator', 'administrator']);

// ── VALIDARE COMANDĂ (doar sef_laborator / administrator) ──
if (isset($_GET['valideaza']) && $este_sef) {
    $id   = (int)$_GET['valideaza'];
    $stmt = $cn->prepare("UPDATE comenzi SET status='finalizată' WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: comenzi.php?msg=validat");
    exit;
}

// ── SALVARE COMANDĂ ──
if (isset($_POST['save_com'])) {
    $nr   = trim($_POST['nr_comanda'] ?? '');
    $cl   = (int)($_POST['id_client'] ?? 0);
    $dt   = $_POST['data_receptionare'] ?? date('Y-m-d');
    $dg   = trim($_POST['delegat'] ?? '');
    $rep  = trim($_POST['reprezentant'] ?? '');
    $prod = trim($_POST['produs_analizat'] ?? '');
    $id   = (int)($_POST['com_id'] ?? 0);

    if ($id > 0) {
        $stmt = $cn->prepare("UPDATE comenzi SET nr_comanda=?, id_client=?, data_receptionare=?, delegat=?, reprezentant=?, produs_analizat=? WHERE id=?");
        $stmt->bind_param("sissssi", $nr, $cl, $dt, $dg, $rep, $prod, $id);
    } else {
        $stmt = $cn->prepare("INSERT INTO comenzi (nr_comanda, id_client, data_receptionare, delegat, reprezentant, produs_analizat, status) VALUES (?,?,?,?,?,?,'în lucru')");
        $stmt->bind_param("sissss", $nr, $cl, $dt, $dg, $rep, $prod);
    }
    $stmt->execute();
    header("Location: comenzi.php?msg=salvat");
    exit;
}

// ── ȘTERGERE COMANDĂ (doar administrator) ──
if (isset($_GET['del']) && $rol_curent === 'administrator') {
    $id   = (int)$_GET['del'];
    $stmt = $cn->prepare("DELETE FROM comenzi WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: comenzi.php");
    exit;
}

// ── EDITARE ──
$edit_com = null;
if (isset($_GET['edit'])) {
    $eid  = (int)$_GET['edit'];
    $stmt = $cn->prepare("SELECT * FROM comenzi WHERE id=?");
    $stmt->bind_param("i", $eid);
    $stmt->execute();
    $edit_com = $stmt->get_result()->fetch_assoc();
}

// ── DATE FORMULARE ──
$clienti = $cn->query("SELECT id, societatea FROM clienti ORDER BY societatea ASC");
$comenzi = $cn->query("
    SELECT c.*, cl.societatea
    FROM comenzi c
    JOIN clienti cl ON cl.id = c.id_client
    ORDER BY c.id DESC
");

$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comenzi - LabManager</title>
</head>
<body>
<?php require 'navbar.php'; ?>

<div class="container-fluid px-4 py-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">Comenzi & Recepție</h4>
            <p class="text-muted small mb-0">Înregistrarea și gestionarea comenzilor de analiză</p>
        </div>
        <a href="index.php" class="btn btn-sm btn-outline-secondary">Înapoi</a>
    </div>

    <?php if ($msg === 'salvat'): ?>
        <div class="alert alert-success alert-dismissible fade show">Comanda a fost salvată cu succes. <button class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php elseif ($msg === 'validat'): ?>
        <div class="alert alert-success alert-dismissible fade show">Comanda a fost validată și finalizată. <button class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <!-- Formular înregistrare -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="mb-0 fw-bold"><?= $edit_com ? 'Editează comanda' : 'Înregistrare comandă nouă' ?></h6>
        </div>
        <div class="card-body">
            <form method="post">
                <input type="hidden" name="com_id" value="<?= $edit_com['id'] ?? 0 ?>">
                <div class="row g-3">
                    <div class="col-12 col-md-6 col-lg-2">
                        <label class="form-label fw-semibold small">Nr. Comandă / Buletin *</label>
                        <input type="text" name="nr_comanda" class="form-control form-control-sm" required
                               value="<?= htmlspecialchars($edit_com['nr_comanda'] ?? '') ?>"
                               placeholder="ex: 45">
                    </div>
                    <div class="col-12 col-md-6 col-lg-3">
                        <label class="form-label fw-semibold small">Client *</label>
                        <select name="id_client" class="form-select form-select-sm" required>
                            <option value="">-- Selectează client --</option>
                            <?php while ($c = $clienti->fetch_assoc()): ?>
                                <option value="<?= $c['id'] ?>"
                                    <?= ($edit_com['id_client'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['societatea']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-lg-2">
                        <label class="form-label fw-semibold small">Data recepției</label>
                        <input type="date" name="data_receptionare" class="form-control form-control-sm"
                               value="<?= $edit_com['data_receptionare'] ?? date('Y-m-d') ?>">
                    </div>
                    <div class="col-12 col-md-6 col-lg-2">
                        <label class="form-label fw-semibold small">Delegat client</label>
                        <input type="text" name="delegat" class="form-control form-control-sm"
                               value="<?= htmlspecialchars($edit_com['delegat'] ?? '') ?>"
                               placeholder="Nume delegat">
                    </div>
                    <div class="col-12 col-md-6 col-lg-3">
                        <label class="form-label fw-semibold small">Produs analizat</label>
                        <input type="text" name="produs_analizat" class="form-control form-control-sm"
                               value="<?= htmlspecialchars($edit_com['produs_analizat'] ?? '') ?>"
                               placeholder="ex: Brânză de vaci">
                    </div>
                </div>
                <div class="mt-3 d-flex gap-2">
                    <button type="submit" name="save_com" class="btn btn-primary btn-sm">
                        <?= $edit_com ? 'Actualizează' : 'Salvează comanda' ?>
                    </button>
                    <?php if ($edit_com): ?>
                        <a href="comenzi.php" class="btn btn-outline-secondary btn-sm">Anulează</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel comenzi -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="mb-0 fw-bold">Lista comenzilor</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Nr. Buletin</th>
                            <th>Client</th>
                            <th>Produs</th>
                            <th>Data recepției</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th class="text-end pe-3">Acțiuni</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $i = 1; while ($r = $comenzi->fetch_assoc()): ?>
                        <tr>
                            <td class="ps-3 text-muted small"><?= $i++ ?></td>
                            <td><strong>#<?= htmlspecialchars($r['nr_comanda']) ?></strong></td>
                            <td><?= htmlspecialchars($r['societatea']) ?></td>
                            <td class="small text-muted"><?= htmlspecialchars($r['produs_analizat'] ?: '-') ?></td>
                            <td class="small"><?= $r['data_receptionare'] ? date('d.m.Y', strtotime($r['data_receptionare'])) : '-' ?></td>
                            <td class="small"><strong><?= number_format($r['total'], 2) ?></strong> RON</td>
                            <td>
                                <?php if ($r['status'] === 'finalizată'): ?>
                                    <span class="badge bg-success">Finalizată</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">În lucru</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-3">
                                <a href="probe.php?id_comanda=<?= $r['id'] ?>"
                                   class="btn btn-sm btn-outline-primary py-0 px-2 me-1">Probe</a>
                                <a href="comenzi.php?edit=<?= $r['id'] ?>"
                                   class="btn btn-sm btn-outline-secondary py-0 px-2 me-1">Edit</a>

                                <?php if ($este_sef && $r['status'] !== 'finalizată'): ?>
                                    <a href="comenzi.php?valideaza=<?= $r['id'] ?>"
                                       class="btn btn-sm btn-outline-success py-0 px-2 me-1"
                                       onclick="return confirm('Validezi și finalizezi comanda #<?= $r['nr_comanda'] ?>?')">
                                       Validează
                                    </a>
                                <?php endif; ?>

                                <?php if ($rol_curent === 'administrator'): ?>
                                    <a href="comenzi.php?del=<?= $r['id'] ?>"
                                       class="btn btn-sm btn-outline-danger py-0 px-2"
                                       onclick="return confirm('Ștergi comanda #<?= $r['nr_comanda'] ?>?')">Șterge</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>
