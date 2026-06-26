<?php
require_once 'auth.php';
necesar_login();
require_once 'db_connect.php';

$id_comanda = isset($_GET['id_comanda']) ? (int)$_GET['id_comanda'] : 0;
$rol_curent = $_SESSION['u']['rol'] ?? '';

// Preluare date comandă
$stmt_com = $cn->prepare("SELECT c.*, cl.societatea FROM comenzi c JOIN clienti cl ON cl.id = c.id_client WHERE c.id=?");
$stmt_com->bind_param("i", $id_comanda);
$stmt_com->execute();
$com = $stmt_com->get_result()->fetch_assoc();
if (!$com) die("Eroare: Comanda inexistentă.");

$comanda_editabila = ($com['status'] === 'în lucru');

// Functie recalcul total
function recalculeaza_total($cn, $id_comanda) {
    $stmt = $cn->prepare("
        SELECT COALESCE(SUM(a.tarif * p.nr_esantioane), 0) AS subtotal
        FROM probe p
        JOIN probe_analize pa ON pa.id_proba = p.id
        JOIN analize a ON a.id = pa.id_analiza
        WHERE p.id_comanda = ?
    ");
    $stmt->bind_param("i", $id_comanda);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $total = round($row['subtotal'] * 1.21, 2);
    $upd = $cn->prepare("UPDATE comenzi SET total=? WHERE id=?");
    $upd->bind_param("di", $total, $id_comanda);
    $upd->execute();
}

// Stergere proba — doar daca comanda e in lucru
if (isset($_GET['del_proba']) && $comanda_editabila) {
    $id_proba = (int)$_GET['del_proba'];
    $stmt_del = $cn->prepare("DELETE FROM probe WHERE id=? AND id_comanda=?");
    $stmt_del->bind_param("ii", $id_proba, $id_comanda);
    $stmt_del->execute();
    recalculeaza_total($cn, $id_comanda);
    header("Location: probe.php?id_comanda=$id_comanda");
    exit;
}

// Salvare proba noua
if (isset($_POST['add_proba']) && $comanda_editabila) {
    $cp = trim($_POST['cod_p'] ?? '');
    $dn = trim($_POST['den_p'] ?? '');
    $es = (int)($_POST['esantioane'] ?? 1);
    $lf = $_POST['lot_f'] ?? '';
    $le = $_POST['lot_e'] ?? '';
    $ct = trim($_POST['cantitate'] ?? '');
    $st = trim($_POST['starea_probei'] ?? '');

    $stmt_ins = $cn->prepare("INSERT INTO probe (id_comanda, cod_proba, denumire_proba, nr_esantioane, data_fabricatie, data_expirare, cantitate_lot, starea_probei) VALUES (?,?,?,?,?,?,?,?)");
    $stmt_ins->bind_param("issiSSss", $id_comanda, $cp, $dn, $es, $lf, $le, $ct, $st);
    $stmt_ins->execute();
    $last_id = $cn->insert_id;

    if (!empty($_POST['analize'])) {
        $stmt_pa = $cn->prepare("INSERT INTO probe_analize (id_proba, id_analiza) VALUES (?,?)");
        foreach ($_POST['analize'] as $aid) {
            $aid_int = (int)$aid;
            $stmt_pa->bind_param("ii", $last_id, $aid_int);
            $stmt_pa->execute();
        }
    }
    recalculeaza_total($cn, $id_comanda);
    header("Location: probe.php?id_comanda=$id_comanda&saved=1");
    exit;
}

// Editare proba — UPDATE
if (isset($_POST['edit_proba']) && $comanda_editabila) {
    $id_p = (int)($_POST['edit_id'] ?? 0);
    $dn   = trim($_POST['den_p'] ?? '');
    $es   = (int)($_POST['esantioane'] ?? 1);
    $lf   = $_POST['lot_f'] ?? '';
    $le   = $_POST['lot_e'] ?? '';
    $ct   = trim($_POST['cantitate'] ?? '');
    $st   = trim($_POST['starea_probei'] ?? '');

    $stmt_upd = $cn->prepare("UPDATE probe SET denumire_proba=?, nr_esantioane=?, data_fabricatie=?, data_expirare=?, cantitate_lot=?, starea_probei=? WHERE id=? AND id_comanda=?");
    $stmt_upd->bind_param("siSSssii", $dn, $es, $lf, $le, $ct, $st, $id_p, $id_comanda);
    $stmt_upd->execute();

    // Stergem analizele vechi si le salvam pe cele noi
    $stmt_del_pa = $cn->prepare("DELETE FROM probe_analize WHERE id_proba=?");
    $stmt_del_pa->bind_param("i", $id_p);
    $stmt_del_pa->execute();

    if (!empty($_POST['analize'])) {
        $stmt_pa = $cn->prepare("INSERT INTO probe_analize (id_proba, id_analiza) VALUES (?,?)");
        foreach ($_POST['analize'] as $aid) {
            $aid_int = (int)$aid;
            $stmt_pa->bind_param("ii", $id_p, $aid_int);
            $stmt_pa->execute();
        }
    }
    recalculeaza_total($cn, $id_comanda);
    header("Location: probe.php?id_comanda=$id_comanda&updated=1");
    exit;
}

// Proba pentru editare
$edit_proba   = null;
$edit_analize = [];
if (isset($_GET['edit_proba']) && $comanda_editabila) {
    $id_ep = (int)$_GET['edit_proba'];
    $stmt_ep = $cn->prepare("SELECT * FROM probe WHERE id=? AND id_comanda=?");
    $stmt_ep->bind_param("ii", $id_ep, $id_comanda);
    $stmt_ep->execute();
    $edit_proba = $stmt_ep->get_result()->fetch_assoc();

    $stmt_ea = $cn->prepare("SELECT id_analiza FROM probe_analize WHERE id_proba=?");
    $stmt_ea->bind_param("i", $id_ep);
    $stmt_ea->execute();
    $res_ea = $stmt_ea->get_result();
    while ($row_ea = $res_ea->fetch_assoc()) {
        $edit_analize[] = $row_ea['id_analiza'];
    }
}

// Nr probe pentru cod automat
$nr_p          = $cn->query("SELECT COUNT(*) AS total FROM probe WHERE id_comanda=$id_comanda")->fetch_assoc();
$urmatorul_cod = $com['nr_comanda'] . "-" . str_pad($nr_p['total'] + 1, 2, "0", STR_PAD_LEFT);
$analize_list  = $cn->query("SELECT * FROM analize ORDER BY departament, denumire");
$res_probe     = $cn->query("SELECT * FROM probe WHERE id_comanda=$id_comanda ORDER BY id");
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Probe - Comanda #<?= $com['nr_comanda'] ?> - LabManager</title>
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
            <h4 class="mb-0 fw-bold">Receptie Probe</h4>
            <p class="text-muted small mb-0">
                Comanda <strong>#<?= htmlspecialchars($com['nr_comanda']) ?></strong> —
                <?= htmlspecialchars($com['societatea']) ?> |
                Data: <?= date('d.m.Y', strtotime($com['data_receptionare'])) ?>
                <?php if (!$comanda_editabila): ?>
                    <span class="badge bg-success ms-2">Finalizata — doar vizualizare</span>
                <?php endif; ?>
            </p>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-sm btn-outline-secondary no-print">Print</button>
            <a href="comenzi.php" class="btn btn-sm btn-outline-secondary no-print">Inapoi</a>
        </div>
    </div>

    <?php if (isset($_GET['saved'])): ?>
        <div class="alert alert-success no-print">Proba a fost adaugata cu succes.</div>
    <?php elseif (isset($_GET['updated'])): ?>
        <div class="alert alert-success no-print">Proba a fost actualizata cu succes.</div>
    <?php endif; ?>

    <?php if ($comanda_editabila): ?>
    <!-- Formular adaugare / editare proba -->
    <div class="card border-0 shadow-sm mb-4 no-print">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="mb-0 fw-bold">
                <?= $edit_proba ? 'Editeaza proba: ' . htmlspecialchars($edit_proba['cod_proba']) : 'Adaugare proba noua' ?>
            </h6>
        </div>
        <div class="card-body">
            <form method="post">
                <?php if ($edit_proba): ?>
                    <input type="hidden" name="edit_id" value="<?= (int)$edit_proba['id'] ?>">
                <?php endif; ?>
                <div class="row g-3">
                    <?php if (!$edit_proba): ?>
                    <div class="col-12 col-md-4 col-lg-2">
                        <label class="form-label fw-semibold small">Cod proba</label>
                        <input type="text" name="cod_p" class="form-control form-control-sm"
                               value="<?= htmlspecialchars($urmatorul_cod) ?>" readonly
                               style="background:#f8f9fa; color:#6c757d;">
                    </div>
                    <?php endif; ?>
                    <div class="col-12 col-md-4 col-lg-3">
                        <label class="form-label fw-semibold small">Denumire produs *</label>
                        <input type="text" name="den_p" class="form-control form-control-sm" required
                               value="<?= htmlspecialchars($edit_proba['denumire_proba'] ?? '') ?>"
                               placeholder="ex: Branza de vaci">
                    </div>
                    <div class="col-12 col-md-4 col-lg-1">
                        <label class="form-label fw-semibold small">Esantioane</label>
                        <input type="number" name="esantioane" class="form-control form-control-sm"
                               value="<?= $edit_proba['nr_esantioane'] ?? 1 ?>" min="1">
                    </div>
                    <div class="col-12 col-md-4 col-lg-2">
                        <label class="form-label fw-semibold small">Data fabricatie</label>
                        <input type="date" name="lot_f" class="form-control form-control-sm"
                               value="<?= $edit_proba['data_fabricatie'] ?? date('Y-m-d') ?>">
                    </div>
                    <div class="col-12 col-md-4 col-lg-2">
                        <label class="form-label fw-semibold small">Data expirare</label>
                        <input type="date" name="lot_e" class="form-control form-control-sm"
                               value="<?= $edit_proba['data_expirare'] ?? '' ?>">
                    </div>
                    <div class="col-12 col-md-4 col-lg-2">
                        <label class="form-label fw-semibold small">Cantitate</label>
                        <input type="text" name="cantitate" class="form-control form-control-sm"
                               value="<?= htmlspecialchars($edit_proba['cantitate_lot'] ?? '') ?>"
                               placeholder="ex: 5 x 250g">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold small">Starea probei la receptie</label>
                        <input type="text" name="starea_probei" class="form-control form-control-sm"
                               value="<?= htmlspecialchars($edit_proba['starea_probei'] ?? '') ?>"
                               placeholder="ex: integra, refrigerata">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold small">Analize solicitate (CTRL+Click pentru mai multe)</label>
                        <select name="analize[]" multiple class="form-select form-select-sm" style="height:130px;">
                            <?php
                            $analize_list->data_seek(0);
                            $dep = "";
                            while ($a = $analize_list->fetch_assoc()):
                                if ($dep !== $a['departament']) {
                                    if ($dep !== "") echo "</optgroup>";
                                    $dep = $a['departament'];
                                    echo "<optgroup label='" . strtoupper($dep) . "'>";
                                }
                                $sel = in_array($a['id'], $edit_analize) ? 'selected' : '';
                            ?>
                            <option value="<?= $a['id'] ?>" <?= $sel ?>>
                                <?= htmlspecialchars($a['denumire']) ?> (<?= number_format($a['tarif'],2) ?> RON)
                            </option>
                            <?php endwhile; if ($dep) echo "</optgroup>"; ?>
                        </select>
                    </div>
                </div>
                <div class="mt-3 d-flex gap-2">
                    <?php if ($edit_proba): ?>
                        <button type="submit" name="edit_proba" class="btn btn-warning btn-sm">Salveaza modificarile</button>
                        <a href="probe.php?id_comanda=<?= $id_comanda ?>" class="btn btn-outline-secondary btn-sm">Anuleaza</a>
                    <?php else: ?>
                        <button type="submit" name="add_proba" class="btn btn-primary btn-sm">Salveaza proba</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Tabel probe -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom py-3">
            <h6 class="mb-0 fw-bold">Probe receptionate — Comanda #<?= htmlspecialchars($com['nr_comanda']) ?></h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Cod</th>
                            <th>Produs</th>
                            <th>Cantitate</th>
                            <th>Analize</th>
                            <th class="text-end">Total (RON)</th>
                            <?php if ($comanda_editabila): ?>
                            <th class="text-end pe-3 no-print">Optiuni</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                    <?php
                    $subtotal = 0;
                    while ($p = $res_probe->fetch_assoc()):
                        $val_p = 0;
                        $res_a = $cn->query("SELECT a.tarif, a.denumire FROM probe_analize pa JOIN analize a ON a.id=pa.id_analiza WHERE pa.id_proba=".$p['id']);
                        $analize_names = [];
                        while ($an = $res_a->fetch_assoc()) {
                            $analize_names[] = $an['denumire'];
                            $val_p += $an['tarif'] * $p['nr_esantioane'];
                        }
                        $subtotal += $val_p;
                    ?>
                        <tr>
                            <td class="ps-3"><strong><?= htmlspecialchars($p['cod_proba']) ?></strong></td>
                            <td>
                                <strong><?= htmlspecialchars($p['denumire_proba']) ?></strong><br>
                                <small class="text-muted">
                                    Fab: <?= $p['data_fabricatie'] ?: '-' ?> |
                                    Exp: <?= $p['data_expirare'] ?: '-' ?> |
                                    <?= $p['nr_esantioane'] ?> es.
                                </small>
                            </td>
                            <td class="small"><?= htmlspecialchars($p['cantitate_lot'] ?: '-') ?></td>
                            <td class="small">
                                <?php foreach ($analize_names as $an_name): ?>
                                    <div>• <?= htmlspecialchars($an_name) ?></div>
                                <?php endforeach; ?>
                            </td>
                            <td class="text-end"><strong><?= number_format($val_p, 2) ?></strong></td>
                            <?php if ($comanda_editabila): ?>
                            <td class="text-end pe-3 no-print">
                                <a href="probe.php?id_comanda=<?= $id_comanda ?>&edit_proba=<?= $p['id'] ?>"
                                   class="btn btn-sm btn-outline-warning py-0 px-2 me-1">Edit</a>
                                <a href="probe.php?id_comanda=<?= $id_comanda ?>&del_proba=<?= $p['id'] ?>"
                                   onclick="return confirm('Stergi proba <?= htmlspecialchars(addslashes($p['cod_proba'])) ?>?')"
                                   class="btn btn-sm btn-outline-danger py-0 px-2">Sterge</a>
                            </td>
                            <?php endif; ?>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="<?= $comanda_editabila ? 5 : 4 ?>" class="text-end fw-bold ps-3">Subtotal fara TVA:</td>
                            <td class="text-end fw-bold"><?= number_format($subtotal, 2) ?> RON</td>
                            <?php if ($comanda_editabila): ?><td class="no-print"></td><?php endif; ?>
                        </tr>
                        <tr>
                            <td colspan="<?= $comanda_editabila ? 5 : 4 ?>" class="text-end fw-bold ps-3">TOTAL + TVA (21%):</td>
                            <td class="text-end fw-bold" style="font-size:15px;">
                                <?= number_format($subtotal * 1.21, 2) ?> RON
                            </td>
                            <?php if ($comanda_editabila): ?><td class="no-print"></td><?php endif; ?>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>
