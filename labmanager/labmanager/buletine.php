<?php
require_once 'auth.php';
necesar_login();
require_once 'db_connect.php';

$rol    = $_SESSION['u']['rol'] ?? '';
$id_com = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$msg    = '';
$probe  = [];
$rezultate = [];

if ($id_com <= 0) die('Buletin invalid.');

$este_sef = in_array($rol, ['sef_laborator', 'administrator']);

// ── SALVARE REZULTATE ──
if ($este_sef && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rez'])) {
    foreach ($_POST['rez'] as $pa_id => $esantioane) {
        $pa_id = (int)$pa_id;
        if (!is_array($esantioane)) continue;
        foreach ($esantioane as $u => $rezultat) {
            $u       = (int)$u;
            $rezultat = trim($rezultat);

            $stmt_chk = $cn->prepare("SELECT id FROM rezultate_esantioane WHERE id_probe_analize=? AND nr_esantion=?");
            $stmt_chk->bind_param("ii", $pa_id, $u);
            $stmt_chk->execute();
            $exists = $stmt_chk->get_result()->num_rows > 0;

            if ($exists) {
                if ($rezultat === '') {
                    $stmt_upd = $cn->prepare("UPDATE rezultate_esantioane SET rezultat=NULL WHERE id_probe_analize=? AND nr_esantion=?");
                    $stmt_upd->bind_param("ii", $pa_id, $u);
                    $stmt_upd->execute();
                } else {
                    $stmt_upd = $cn->prepare("UPDATE rezultate_esantioane SET rezultat=? WHERE id_probe_analize=? AND nr_esantion=?");
                    $stmt_upd->bind_param("sii", $rezultat, $pa_id, $u);
                    $stmt_upd->execute();
                }
            } elseif ($rezultat !== '') {
                $stmt_ins = $cn->prepare("INSERT INTO rezultate_esantioane (id_probe_analize, nr_esantion, rezultat) VALUES (?,?,?)");
                $stmt_ins->bind_param("iis", $pa_id, $u, $rezultat);
                $stmt_ins->execute();
            }
        }
    }
    $stmt_elb = $cn->prepare("UPDATE comenzi SET data_eliberare=CURDATE() WHERE id=?");
    $stmt_elb->bind_param("i", $id_com);
    $stmt_elb->execute();

    header("Location: buletine.php?id=$id_com&saved=1");
    exit;
}

if (isset($_GET['saved'])) {
    $msg = 'Rezultatele au fost salvate cu succes.';
}

// ── DATE COMANDĂ ──
$stmt_c = $cn->prepare("
    SELECT c.nr_comanda, c.data_receptionare, c.data_eliberare,
           cl.societatea, cl.cod_fiscal, cl.adresa, cl.delegat
    FROM comenzi c JOIN clienti cl ON cl.id=c.id_client
    WHERE c.id=?
");
$stmt_c->bind_param("i", $id_com);
$stmt_c->execute();
$comanda = $stmt_c->get_result()->fetch_assoc();
if (!$comanda) die('Comanda nu există.');

// ── PROBE + ANALIZE ──
$stmt_p = $cn->prepare("
    SELECT p.id AS id_proba, p.cod_proba, p.denumire_proba, p.nr_esantioane,
           a.denumire, a.standard, pa.id AS pa_id
    FROM probe p
    JOIN probe_analize pa ON pa.id_proba=p.id
    JOIN analize a ON a.id=pa.id_analiza
    WHERE p.id_comanda=?
    ORDER BY p.id, a.denumire
");
$stmt_p->bind_param("i", $id_com);
$stmt_p->execute();
$res = $stmt_p->get_result();
$pa_ids = [];

while ($row = $res->fetch_assoc()) {
    $id_p   = (int)$row['id_proba'];
    $pa_ids[] = (int)$row['pa_id'];
    if (!isset($probe[$id_p])) {
        $probe[$id_p] = [
            'cod'      => $row['cod_proba'],
            'denumire' => $row['denumire_proba'],
            'nr'       => (int)$row['nr_esantioane'],
            'analize'  => []
        ];
    }
    $probe[$id_p]['analize'][] = $row;
}

// ── REZULTATE ──
if (!empty($pa_ids)) {
    $ids = implode(',', array_map('intval', $pa_ids));
    $rez = $cn->query("SELECT id_probe_analize, nr_esantion, rezultat FROM rezultate_esantioane WHERE id_probe_analize IN ($ids)");
    while ($row = $rez->fetch_assoc()) {
        $rezultate[$row['id_probe_analize']][$row['nr_esantion']] = $row['rezultat'];
    }
}
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buletin #<?= htmlspecialchars($comanda['nr_comanda']) ?> - LabManager</title>
    <style>
        @media print {
            .no-print { display: none !important; }
            .navbar   { display: none !important; }
            body { font-size: 11px; }
            .print-header { display: block !important; }
            .card { border: 1px solid #ddd !important; box-shadow: none !important; }
        }
        .print-header { display: none; }
        @media screen {
            .print-header { display: none; }
        }
    </style>
</head>
<body>
<?php require 'navbar.php'; ?>

<div class="container-fluid px-4 py-4">

    <!-- Header ecran -->
    <div class="d-flex align-items-center justify-content-between mb-4 no-print">
        <div>
            <h4 class="mb-0 fw-bold">Buletin de Analiză #<?= htmlspecialchars($comanda['nr_comanda']) ?></h4>
            <p class="text-muted small mb-0"><?= htmlspecialchars($comanda['societatea']) ?></p>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-sm btn-outline-secondary">Tipărește</button>
            <a href="buletine_lista.php" class="btn btn-sm btn-outline-secondary">Înapoi</a>
        </div>
    </div>

    <!-- Header print -->
    <div class="print-header border-bottom mb-3 pb-3">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <h5 class="mb-0 fw-bold">LABORATOR DE ANALIZE ALIMENTARE</h5>
                <small class="text-muted">Sistem de Management al Calității</small>
            </div>
            <div class="text-end">
                <h5 class="mb-0">BULETIN DE ANALIZĂ</h5>
                <strong>Nr. <?= htmlspecialchars($comanda['nr_comanda']) ?></strong>
            </div>
        </div>
    </div>

    <?php if ($msg): ?>
        <div class="alert alert-success no-print"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <!-- Date comandă -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="fw-bold" style="width:140px;">Client:</td><td><?= htmlspecialchars($comanda['societatea']) ?></td></tr>
                        <tr><td class="fw-bold">Cod fiscal:</td><td><?= htmlspecialchars($comanda['cod_fiscal'] ?: '-') ?></td></tr>
                        <tr><td class="fw-bold">Adresă:</td><td><?= htmlspecialchars($comanda['adresa'] ?: '-') ?></td></tr>
                        <tr><td class="fw-bold">Delegat:</td><td><?= htmlspecialchars($comanda['delegat'] ?: '-') ?></td></tr>
                    </table>
                </div>
                <div class="col-12 col-md-6">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="fw-bold" style="width:160px;">Nr. Raport:</td><td><strong>#<?= htmlspecialchars($comanda['nr_comanda']) ?></strong></td></tr>
                        <tr><td class="fw-bold">Data recepției:</td><td><?= $comanda['data_receptionare'] ? date('d.m.Y', strtotime($comanda['data_receptionare'])) : '-' ?></td></tr>
                        <tr><td class="fw-bold">Data eliberării:</td>
                            <td>
                                <?php if ($comanda['data_eliberare'] && $comanda['data_eliberare'] != '0000-00-00'): ?>
                                    <strong class="text-success"><?= date('d.m.Y', strtotime($comanda['data_eliberare'])) ?></strong>
                                <?php else: ?>
                                    <span class="text-warning">Nefinalizat</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Rezultate -->
    <?php if (!empty($probe)): ?>
    <?php if ($este_sef): ?><form method="post"><?php endif; ?>

    <?php foreach ($probe as $p): ?>
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-light py-2">
                <h6 class="mb-0 fw-bold">
                    Probă: <?= htmlspecialchars($p['cod']) ?> — <?= htmlspecialchars($p['denumire']) ?>
                    <span class="text-muted fw-normal small">(<?= $p['nr'] ?> eșantioane)</span>
                </h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3" style="width:80px;">Eșantion</th>
                                <?php foreach ($p['analize'] as $a): ?>
                                    <th>
                                        <?= htmlspecialchars($a['denumire']) ?><br>
                                        <small class="text-muted fw-normal"><?= htmlspecialchars($a['standard']) ?></small>
                                    </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                        <?php for ($u = 1; $u <= $p['nr']; $u++): ?>
                            <tr>
                                <td class="ps-3 fw-bold text-center">U<?= $u ?></td>
                                <?php foreach ($p['analize'] as $a):
                                    $pa  = (int)$a['pa_id'];
                                    $val = $rezultate[$pa][$u] ?? '';
                                ?>
                                    <td>
                                        <?php if ($este_sef): ?>
                                            <input type="text" class="form-control form-control-sm border-0"
                                                   name="rez[<?= $pa ?>][<?= $u ?>]"
                                                   value="<?= htmlspecialchars($val) ?>">
                                        <?php else: ?>
                                            <?= htmlspecialchars($val !== '' ? $val : '—') ?>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endfor; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <?php if ($este_sef): ?>
        <div class="no-print mb-4">
            <button type="submit" class="btn btn-success w-100 py-3 fw-bold">
                Salvează rezultatele și finalizează data eliberării
            </button>
        </div>
        </form>
    <?php endif; ?>

    <?php endif; ?>

    <!-- Footer buletin -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-2">
            <small class="text-muted">
                Conform Regulament (CE) nr. 2073/2005 privind criteriile microbiologice pentru produsele alimentare.<br>
                Eliberat de: Șef laborator — <?= htmlspecialchars($_SESSION['u']['nume'] ?? '___________') ?>
                &nbsp;&nbsp;|&nbsp;&nbsp; Data tipăririi: <?= date('d.m.Y') ?>
            </small>
        </div>
    </div>
</div>
</body>
</html>
