<?php
require_once 'auth.php';
necesar_login();
require_once 'db_connect.php';

if (!rol('administrator')) {
    die("<div class='container mt-5'><div class='alert alert-danger'><h5>Acces interzis!</h5><p>Doar administratorul poate gestiona utilizatori.</p><a href='index.php' class='btn btn-secondary btn-sm'>Înapoi</a></div></div>");
}

// Adăugare / modificare utilizator
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int)($_POST['id'] ?? 0);
    $nume   = trim($_POST['nume'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $rol_u  = trim($_POST['rol'] ?? 'operator');
    $activ  = isset($_POST['activ']) ? 1 : 0;
    $parola = trim($_POST['parola'] ?? '');
    $hash   = $parola ? hash('sha256', $parola) : null;

    if ($id > 0) {
        if ($parola) {
            $q = $cn->prepare("UPDATE utilizatori SET nume=?, email=?, parola=?, rol=?, activ=? WHERE id=?");
            $q->bind_param("ssssii", $nume, $email, $hash, $rol_u, $activ, $id);
        } else {
            $q = $cn->prepare("UPDATE utilizatori SET nume=?, email=?, rol=?, activ=? WHERE id=?");
            $q->bind_param("sssii", $nume, $email, $rol_u, $activ, $id);
        }
    } else {
        if (!$parola) $hash = hash('sha256', '1234');
        $q = $cn->prepare("INSERT INTO utilizatori (nume, email, parola, rol, activ) VALUES (?,?,?,?,?)");
        $q->bind_param("ssssi", $nume, $email, $hash, $rol_u, $activ);
    }
    $q->execute();
    header('Location: utilizatori.php?msg=salvat');
    exit;
}

// Ștergere
if (isset($_GET['sterge'])) {
    $id = (int)$_GET['sterge'];
    if ($id != $_SESSION['u']['id']) {
        $stmt = $cn->prepare("DELETE FROM utilizatori WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }
    header('Location: utilizatori.php');
    exit;
}

// Editare
$edit = null;
if (isset($_GET['editeaza'])) {
    $id   = (int)$_GET['editeaza'];
    $stmt = $cn->prepare("SELECT * FROM utilizatori WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();
}

$utilizatori = $cn->query("SELECT * FROM utilizatori ORDER BY rol, nume");
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilizatori - LabManager</title>
</head>
<body>
<?php require 'navbar.php'; ?>

<div class="container-fluid px-4 py-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="mb-0 fw-bold">Utilizatori & Acces</h4>
            <p class="text-muted small mb-0">Gestionarea conturilor personalului laboratorului</p>
        </div>
        <a href="index.php" class="btn btn-sm btn-outline-secondary">Înapoi</a>
    </div>

    <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            Utilizatorul a fost salvat cu succes.
            <button class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Formular -->
        <div class="col-12 col-xl-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-bold">
                        <?= $edit ? 'Editează utilizator' : 'Adaugă utilizator nou' ?>
                    </h6>
                </div>
                <div class="card-body">
                    <form method="post">
                        <?php if ($edit): ?>
                            <input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Nume complet *</label>
                            <input type="text" name="nume" class="form-control form-control-sm" required
                                   value="<?= htmlspecialchars($edit['nume'] ?? '') ?>"
                                   placeholder="ex: Ion Popescu">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Email (Login) *</label>
                            <input type="email" name="email" class="form-control form-control-sm" required
                                   value="<?= htmlspecialchars($edit['email'] ?? '') ?>"
                                   placeholder="email@laborator.ro">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">
                                Parolă <?= $edit ? '<span class="text-muted">(gol = neschimbat)</span>' : '' ?>
                            </label>
                            <input type="password" name="parola" class="form-control form-control-sm"
                                   placeholder="<?= $edit ? '••••••••' : 'Implicit: 1234' ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Rol acces *</label>
                            <select name="rol" class="form-select form-select-sm" required>
                                <option value="administrator"  <?= ($edit['rol'] ?? '') === 'administrator'  ? 'selected' : '' ?>>Administrator</option>
                                <option value="sef_laborator"  <?= ($edit['rol'] ?? '') === 'sef_laborator'  ? 'selected' : '' ?>>Șef Laborator</option>
                                <option value="operator"       <?= ($edit['rol'] ?? '') === 'operator'       ? 'selected' : '' ?>>Operator</option>
                            </select>
                        </div>
                        <div class="mb-4 form-check">
                            <input type="checkbox" name="activ" id="activ" class="form-check-input"
                                   <?= ($edit['activ'] ?? 1) ? 'checked' : '' ?>>
                            <label for="activ" class="form-check-label small fw-semibold">Utilizator activ</label>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <?= $edit ? 'Salvează' : 'Creează' ?>
                            </button>
                            <?php if ($edit): ?>
                                <a href="utilizatori.php" class="btn btn-outline-secondary btn-sm">Anulează</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Tabel utilizatori -->
        <div class="col-12 col-xl-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="mb-0 fw-bold">Utilizatori înregistrați</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Nume</th>
                                    <th>Email</th>
                                    <th>Rol</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-end pe-3">Acțiuni</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php while ($u = $utilizatori->fetch_assoc()): ?>
                                <tr <?= !$u['activ'] ? 'class="table-secondary"' : '' ?>>
                                    <td class="ps-3">
                                        <strong><?= htmlspecialchars($u['nume']) ?></strong>
                                        <?= ($u['id'] == $_SESSION['u']['id']) ? ' <span class="badge bg-secondary" style="font-size:9px;">Tu</span>' : '' ?>
                                    </td>
                                    <td class="small"><?= htmlspecialchars($u['email']) ?></td>
                                    <td>
                                        <?php
                                        $rol_colors = [
                                            'administrator' => 'danger',
                                            'sef_laborator' => 'primary',
                                            'operator'      => 'secondary'
                                        ];
                                        $rc = $rol_colors[$u['rol']] ?? 'secondary';
                                        ?>
                                        <span class="badge bg-<?= $rc ?>" style="font-size:10px;">
                                            <?= strtoupper(str_replace('_', ' ', $u['rol'])) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?= $u['activ']
                                            ? '<span class="text-success fw-bold small">Activ</span>'
                                            : '<span class="text-danger small">Inactiv</span>' ?>
                                    </td>
                                    <td class="text-end pe-3">
                                        <a href="utilizatori.php?editeaza=<?= $u['id'] ?>"
                                           class="btn btn-sm btn-outline-success py-0 px-2 me-1">Edit</a>
                                        <?php if ($u['id'] != $_SESSION['u']['id']): ?>
                                            <a href="utilizatori.php?sterge=<?= $u['id'] ?>"
                                               onclick="return confirm('Ștergi utilizatorul <?= htmlspecialchars(addslashes($u['nume'])) ?>?')"
                                               class="btn btn-sm btn-outline-danger py-0 px-2">Șterge</a>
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
