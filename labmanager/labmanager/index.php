<?php
require_once 'auth.php';
necesar_login();
require_once 'db_connect.php';

$user = $_SESSION['u'];
$nume = $user['nume'];
$rol  = $user['rol'];

// Statistici rapide
$stat_comenzi_total  = $cn->query("SELECT COUNT(*) AS total FROM comenzi")->fetch_assoc()['total'];
$stat_comenzi_lucru  = $cn->query("SELECT COUNT(*) AS total FROM comenzi WHERE status='în lucru'")->fetch_assoc()['total'];
$stat_comenzi_azi    = $cn->query("SELECT COUNT(*) AS total FROM comenzi WHERE data_receptionare = CURDATE()")->fetch_assoc()['total'];
$stat_clienti        = $cn->query("SELECT COUNT(*) AS total FROM clienti")->fetch_assoc()['total'];
$stat_probe          = $cn->query("SELECT COUNT(*) AS total FROM probe")->fetch_assoc()['total'];
$stat_venituri       = $cn->query("SELECT COALESCE(SUM(total),0) AS total FROM comenzi")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - LabManager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f0f4f8; font-family: 'Segoe UI', sans-serif; }
        .page-header {
            background: #fff;
            border-bottom: 1px solid #e2e8f0;
            padding: 20px 0;
            margin-bottom: 30px;
        }
        .page-header h1 { font-size: 22px; font-weight: 700; color: #1a2535; margin: 0; }
        .page-header p  { font-size: 13px; color: #6c757d; margin: 4px 0 0; }

        .stat-card {
            background: #fff;
            border-radius: 10px;
            padding: 22px 24px;
            border: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 16px;
            height: 100%;
        }
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }
        .stat-card .stat-label { font-size: 12px; color: #6c757d; text-transform: uppercase; letter-spacing: 0.5px; margin: 0; }
        .stat-card .stat-value { font-size: 26px; font-weight: 700; color: #1a2535; margin: 2px 0 0; line-height: 1; }

        .module-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 28px 24px;
            text-decoration: none;
            color: inherit;
            display: block;
            transition: transform 0.18s, box-shadow 0.18s, border-color 0.18s;
            height: 100%;
        }
        .module-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.08);
            border-color: #0d6efd;
            color: inherit;
        }
        .module-card .mod-icon { font-size: 28px; margin-bottom: 12px; }
        .module-card h3 { font-size: 16px; font-weight: 700; color: #1a2535; margin: 0 0 8px; }
        .module-card p  { font-size: 13px; color: #6c757d; margin: 0 0 16px; line-height: 1.5; }
        .module-card .mod-link { font-size: 12px; font-weight: 700; color: #0d6efd; text-transform: uppercase; letter-spacing: 0.5px; }

        .border-top-blue  { border-top: 3px solid #0d6efd; }
        .border-top-green { border-top: 3px solid #198754; }
        .border-top-red   { border-top: 3px solid #dc3545; }
        .border-top-teal  { border-top: 3px solid #0dcaf0; }
        .border-top-amber { border-top: 3px solid #ffc107; }
    </style>
</head>
<body>

<?php require 'navbar.php'; ?>

<div class="page-header">
    <div class="container-fluid px-4">
        <h1>Bun venit, <?= htmlspecialchars($nume) ?>!</h1>
        <p>Sistem de Gestiune Laborator — <?= date('d F Y') ?> | Rol: <strong><?= strtoupper(str_replace('_',' ',$rol)) ?></strong></p>
    </div>
</div>

<div class="container-fluid px-4">

    <!-- Statistici rapide -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
            <div class="stat-card">
                <div class="stat-icon" style="background:#e8f0fe;"></div>
                <div>
                    <p class="stat-label">Total comenzi</p>
                    <p class="stat-value"><?= $stat_comenzi_total ?></p>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="stat-card">
                <div class="stat-icon" style="background:#fff3cd;"></div>
                <div>
                    <p class="stat-label">În lucru</p>
                    <p class="stat-value" style="color:#e67e22;"><?= $stat_comenzi_lucru ?></p>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="stat-card">
                <div class="stat-icon" style="background:#d1fae5;"></div>
                <div>
                    <p class="stat-label">Azi</p>
                    <p class="stat-value" style="color:#198754;"><?= $stat_comenzi_azi ?></p>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="stat-card">
                <div class="stat-icon" style="background:#fce7f3;"></div>
                <div>
                    <p class="stat-label">Clienți</p>
                    <p class="stat-value"><?= $stat_clienti ?></p>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="stat-card">
                <div class="stat-icon" style="background:#ede9fe;"></div>
                <div>
                    <p class="stat-label">Probe</p>
                    <p class="stat-value"><?= $stat_probe ?></p>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="stat-card">
                <div class="stat-icon" style="background:#dcfce7;"></div>
                <div>
                    <p class="stat-label">Venituri</p>
                    <p class="stat-value" style="font-size:18px;"><?= number_format($stat_venituri, 0, ',', '.') ?> <small style="font-size:12px;">RON</small></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Module principale -->
    <div class="row g-3">
        <div class="col-12 col-md-6 col-xl-4">
            <a href="clienti.php" class="module-card border-top-blue">
                <div class="mod-icon"></div>
                <h3>Management Clienți</h3>
                <p>Administrarea bazei de date a clienților, adrese și reprezentanți.</p>
                <span class="mod-link">Deschide →rarr;</span>
            </a>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <a href="comenzi.php" class="module-card border-top-teal">
                <div class="mod-icon"></div>
                <h3>Comenzi & Recepție</h3>
                <p>Înregistrarea comenzilor noi și monitorizarea fluxului de lucru.</p>
                <span class="mod-link">Deschide →rarr;</span>
            </a>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <a href="analize.php" class="module-card border-top-green">
                <div class="mod-icon"></div>
                <h3>Catalog Analize</h3>
                <p>Configurarea nomenclatorului de analize, metode și tarife.</p>
                <span class="mod-link">Deschide →rarr;</span>
            </a>
        </div>
        <div class="col-12 col-md-6 col-xl-4">
            <a href="buletine_lista.php" class="module-card border-top-amber">
                <div class="mod-icon"></div>
                <h3>Buletine de Analiză</h3>
                <p>Completarea rezultatelor și eliberarea buletinelor finale.</p>
                <span class="mod-link">Deschide →rarr;</span>
            </a>
        </div>
        <?php if (are_oricare_rol(['sef_laborator', 'administrator'])): ?>
        <div class="col-12 col-md-6 col-xl-4">
            <a href="rapoarte.php" class="module-card border-top-green">
                <div class="mod-icon"></div>
                <h3>Rapoarte</h3>
                <p>Statistici comenzi, venituri și activitate laborator pe perioade.</p>
                <span class="mod-link">Deschide →rarr;</span>
            </a>
        </div>
        <?php endif; ?>
        <?php if ($rol === 'administrator'): ?>
        <div class="col-12 col-md-6 col-xl-4">
            <a href="utilizatori.php" class="module-card border-top-red">
                <div class="mod-icon"></div>
                <h3>Utilizatori & Acces</h3>
                <p>Gestionarea conturilor și drepturilor de acces ale personalului.</p>
                <span class="mod-link">Administrare →rarr;</span>
            </a>
        </div>
        <?php endif; ?>
    </div>

    <footer class="text-center mt-5 mb-3 text-muted" style="font-size:12px;">
        LABMANAGER V2.0 &copy; <?= date('Y') ?> — Modul Gestiune Calitate
    </footer>
</div>

</body>
</html>
