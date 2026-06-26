<?php
require_once 'auth.php';
necesar_login();
require_once 'db_connect.php';

$mesaj  = '';
$eroare = '';

// Căutare
$cauta   = trim($_GET['cauta'] ?? '');
$condSql = '';
if ($cauta !== '') {
    $stmt_c = $cn->prepare("SELECT * FROM clienti WHERE societatea LIKE ? OR cod_fiscal LIKE ? ORDER BY societatea ASC");
    $like   = "%$cauta%";
    $stmt_c->bind_param("ss", $like, $like);
    $stmt_c->execute();
    $cl = $stmt_c->get_result();
} else {
    $cl = $cn->query("SELECT * FROM clienti ORDER BY societatea ASC");
}

// Adăugare / modificare client
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id  = (int)($_POST['id'] ?? 0);
    $soc = trim($_POST['societatea'] ?? '');
    $cf  = trim($_POST['cod_fiscal'] ?? '');
    $rc  = trim($_POST['nr_reg_com'] ?? '');
    $adr = trim($_POST['adresa'] ?? '');
    $tel = trim($_POST['telefon'] ?? '');
    $del = trim($_POST['delegat'] ?? '');

    if ($soc === '') {
        $eroare = 'Denumirea societății este obligatorie.';
    } else {
        if ($id > 0) {
            $stmt = $cn->prepare("UPDATE clienti SET societatea=?, cod_fiscal=?, nr_reg_com=?, adresa=?, telefon=?, delegat=? WHERE id=?");
            $stmt->bind_param("ssssssi", $soc, $cf, $rc, $adr, $tel, $del, $id);
        } else {
            $stmt = $cn->prepare("INSERT INTO clienti (societatea, cod_fiscal, nr_reg_com, adresa, telefon, delegat) VALUES (?,?,?,?,?,?)");
            $stmt->bind_param("ssssss", $soc, $cf, $rc, $adr, $tel, $del);
        }
        $stmt->execute();
        $mesaj = $id > 0 ? 'Client actualizat cu succes.' : 'Client adăugat cu succes.';
    }
    // Refresh lista după salvare
    $cl = $cn->query("SELECT * FROM clienti ORDER BY societatea ASC");
}

// Ștergere client
if (isset($_GET['sterge'])) {
    $id_sterge = (int)$_GET['sterge'];
    $stmt_del  = $cn->prepare("DELETE FROM clienti WHERE id=?");
    $stmt_del->bind_param("i", $id_sterge);
    $stmt_del->execute();
    header('Location: clienti.php');
    exit;
}

// Preluare client pentru editare
$edit_client = null;
if (isset($_GET['editeaza'])) {
    $id_edit  = (int)$_GET['editeaza'];
    $stmt_e   = $cn->prepare("SELECT * FROM clienti WHERE id=?");
    $stmt_e->bind_param("i", $id_edit);
    $stmt_e->execute();
    $edit_client = $stmt_e->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clienți - LabManager</title>
</head>
<body>
<?php require 'navbar.php'; ?>

<div class="container-fluid px-4 py-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">Clienți laborator</h4>
            <p class="text-muted small mb-0">Gestionarea bazei de date a clienților</p>
        </div>
        <a href="index.php" class="btn btn-sm btn-outline-secondary">Înapoi</a>
    </div>

    <?php if ($mesaj): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($mesaj) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($eroare): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($eroare) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Formular adăugare/editare -->
        <div class="col-12 col-xl-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-bold"><?= $edit_client ? 'Editează client' : 'Adaugă client nou' ?></h6>
                </div>
                <div class="card-body">
                    <form method="post">
                        <?php if ($edit_client): ?>
                            <input type="hidden" name="id" value="<?= (int)$edit_client['id'] ?>">
                        <?php endif; ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Denumire societate *</label>
                            <input type="text" name="societatea" class="form-control form-control-sm" required
                                   value="<?= htmlspecialchars($edit_client['societatea'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Cod fiscal</label>
                            <input type="text" name="cod_fiscal" class="form-control form-control-sm"
                                   value="<?= htmlspecialchars($edit_client['cod_fiscal'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Nr. Reg. Com.</label>
                            <input type="text" name="nr_reg_com" class="form-control form-control-sm"
                                   value="<?= htmlspecialchars($edit_client['nr_reg_com'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Adresă sediu</label>
                            <input type="text" name="adresa" class="form-control form-control-sm"
                                   value="<?= htmlspecialchars($edit_client['adresa'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Telefon</label>
                            <input type="text" name="telefon" class="form-control form-control-sm"
                                   value="<?= htmlspecialchars($edit_client['telefon'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Delegat / Reprezentant</label>
                            <input type="text" name="delegat" class="form-control form-control-sm"
                                   value="<?= htmlspecialchars($edit_client['delegat'] ?? '') ?>">
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <?= $edit_client ? 'Salvează' : 'Adaugă' ?>
                            </button>
                            <?php if ($edit_client): ?>
                                <a href="clienti.php" class="btn btn-outline-secondary btn-sm">Anulează</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Listă clienți -->
        <div class="col-12 col-xl-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                    <h6 class="mb-0 fw-bold">Listă clienți</h6>
                    <form method="get" class="d-flex gap-2">
                        <input type="text" name="cauta" class="form-control form-control-sm"
                               placeholder="Caută după nume sau CIF..."
                               value="<?= htmlspecialchars($cauta) ?>" style="width:220px;">
                        <button type="submit" class="btn btn-sm btn-outline-primary">Caută</button>
                        <?php if ($cauta): ?>
                            <a href="clienti.php" class="btn btn-sm btn-outline-secondary">✕</a>
                        <?php endif; ?>
                    </form>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">#</th>
                                    <th>Societate</th>
                                    <th>Cod fiscal</th>
                                    <th>Telefon</th>
                                    <th>Delegat</th>
                                    <th class="text-end pe-3">Acțiuni</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if ($cl && $cl->num_rows > 0):
                                $nr = 1;
                                while ($row = $cl->fetch_assoc()): ?>
                                <tr>
                                    <td class="ps-3 text-muted small"><?= $nr++ ?></td>
                                    <td><strong><?= htmlspecialchars($row['societatea']) ?></strong></td>
                                    <td class="small"><?= htmlspecialchars($row['cod_fiscal'] ?: '-') ?></td>
                                    <td class="small"><?= htmlspecialchars($row['telefon'] ?: '-') ?></td>
                                    <td class="small"><?= htmlspecialchars($row['delegat'] ?: '-') ?></td>
                                    <td class="text-end pe-3">
                                        <a href="clienti.php?editeaza=<?= (int)$row['id'] ?>"
                                           class="btn btn-xs btn-outline-success btn-sm py-0 px-2 me-1">Edit</a>
                                        <a href="clienti.php?sterge=<?= (int)$row['id'] ?>"
                                           class="btn btn-xs btn-outline-danger btn-sm py-0 px-2"
                                           onclick="return confirm('Ștergi clientul <?= htmlspecialchars(addslashes($row['societatea'])) ?>?')">Șterge</a>
                                    </td>
                                </tr>
                            <?php endwhile; else: ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">Nu s-au găsit clienți.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
