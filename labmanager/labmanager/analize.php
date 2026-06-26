<?php
require_once 'auth.php';
necesar_login();
require_once 'db_connect.php';

$mesaj  = '';
$eroare = '';
$edit   = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id    = (int)($_POST['id'] ?? 0);
    $den   = trim($_POST['denumire'] ?? '');
    $tarif = (float)($_POST['tarif'] ?? 0);
    $std   = trim($_POST['standard'] ?? '');
    $med   = trim($_POST['mediu_cultura'] ?? '');
    $dep   = $_POST['departament'] ?? 'microbiologie';

    if ($den === '') {
        $eroare = 'Denumirea analizei este obligatorie.';
    } else {
        if ($id > 0) {
            $stmt = $cn->prepare("UPDATE analize SET denumire=?, tarif=?, standard=?, mediu_cultura=?, departament=? WHERE id=?");
            $stmt->bind_param("sdsssi", $den, $tarif, $std, $med, $dep, $id);
        } else {
            $stmt = $cn->prepare("INSERT INTO analize (denumire, tarif, standard, mediu_cultura, departament) VALUES (?,?,?,?,?)");
            $stmt->bind_param("sdsss", $den, $tarif, $std, $med, $dep);
        }
        $stmt->execute();
        header("Location: analize.php?success=1");
        exit;
    }
}

if (isset($_GET['sterge']) && rol('administrator')) {
    $id   = (int)$_GET['sterge'];
    $stmt = $cn->prepare("DELETE FROM analize WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: analize.php?deleted=1");
    exit;
}

if (isset($_GET['editeaza'])) {
    $id    = (int)$_GET['editeaza'];
    $stmt  = $cn->prepare("SELECT * FROM analize WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $edit  = $stmt->get_result()->fetch_assoc();
}

$analize = $cn->query("SELECT * FROM analize ORDER BY departament, denumire");
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analize - LabManager</title>
</head>
<body>
<?php require 'navbar.php'; ?>

<div class="container-fluid px-4 py-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">Catalog Analize</h4>
            <p class="text-muted small mb-0">Nomenclator analize, metode și tarife</p>
        </div>
        <a href="index.php" class="btn btn-sm btn-outline-secondary">Înapoi</a>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">Datele au fost salvate cu succes.</div>
    <?php endif; ?>
    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-warning">🗑 Analiza a fost ștearsă.</div>
    <?php endif; ?>
    <?php if ($eroare): ?>
        <div class="alert alert-danger"><?= $eroare ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Formular -->
        <div class="col-12 col-xl-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-bold"><?= $edit ? 'Modifică analiza' : 'Adaugă analiză nouă' ?></h6>
                </div>
                <div class="card-body">
                    <form method="post">
                        <?php if ($edit): ?>
                            <input type="hidden" name="id" value="<?= $edit['id'] ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Denumire analiză *</label>
                            <input type="text" name="denumire" class="form-control form-control-sm" required
                                   value="<?= htmlspecialchars($edit['denumire'] ?? '') ?>"
                                   placeholder="ex: Salmonella spp.">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Tarif (RON / probă)</label>
                            <input type="number" step="0.01" name="tarif" class="form-control form-control-sm" required
                                   value="<?= $edit['tarif'] ?? '' ?>" placeholder="0.00">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Standard / Metodă</label>
                            <input type="text" name="standard" class="form-control form-control-sm"
                                   value="<?= htmlspecialchars($edit['standard'] ?? '') ?>"
                                   placeholder="ex: SR EN ISO 4833-1">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Mediu cultură / Reactivi</label>
                            <input type="text" name="mediu_cultura" class="form-control form-control-sm"
                                   value="<?= htmlspecialchars($edit['mediu_cultura'] ?? '') ?>"
                                   placeholder="ex: PCA, VRBG">
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold small">Departament</label>
                            <select name="departament" class="form-select form-select-sm">
                                <option value="microbiologie" <?= ($edit['departament'] ?? '') === 'microbiologie' ? 'selected' : '' ?>>Microbiologie</option>
                                <option value="chimie" <?= ($edit['departament'] ?? '') === 'chimie' ? 'selected' : '' ?>>Chimie</option>
                            </select>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <?= $edit ? 'Salvează' : 'Adaugă' ?>
                            </button>
                            <?php if ($edit): ?>
                                <a href="analize.php" class="btn btn-outline-secondary btn-sm">Anulează</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Catalog -->
        <div class="col-12 col-xl-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-bold">Catalog Analize Active</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Denumire</th>
                                    <th>Dept.</th>
                                    <th>Tarif</th>
                                    <th>Standard</th>
                                    <th>Mediu</th>
                                    <th class="text-end pe-3">Acțiuni</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php $dep_curent = ''; while ($r = $analize->fetch_assoc()): ?>
                                <?php if ($r['departament'] !== $dep_curent):
                                    $dep_curent = $r['departament']; ?>
                                <tr class="table-secondary">
                                    <td colspan="6" class="ps-3 fw-bold small text-uppercase" style="font-size:11px; letter-spacing:1px;">
                                        <?= $dep_curent ?>
                                    </td>
                                </tr>
                                <?php endif; ?>
                                <tr>
                                    <td class="ps-3"><strong><?= htmlspecialchars($r['denumire']) ?></strong></td>
                                    <td>
                                        <span class="badge <?= $r['departament'] === 'chimie' ? 'bg-warning text-dark' : 'bg-info text-dark' ?> rounded-pill" style="font-size:10px;">
                                            <?= $r['departament'] ?>
                                        </span>
                                    </td>
                                    <td><strong><?= number_format($r['tarif'], 2) ?></strong> <small class="text-muted">RON</small></td>
                                    <td class="small text-muted"><?= htmlspecialchars($r['standard'] ?: '-') ?></td>
                                    <td class="small text-muted"><?= htmlspecialchars($r['mediu_cultura'] ?: '-') ?></td>
                                    <td class="text-end pe-3">
                                        <a href="analize.php?editeaza=<?= $r['id'] ?>" class="btn btn-outline-success btn-sm py-0 px-2 me-1">Edit</a>
                                        <?php if (rol('administrator')): ?>
                                            <a href="analize.php?sterge=<?= $r['id'] ?>"
                                               onclick="return confirm('Ștergeți definitiv această analiză?')"
                                               class="btn btn-outline-danger btn-sm py-0 px-2">Șterge</a>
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
    </div>
</div>
</body>
</html>
