<?php
require_once 'auth.php';
necesar_login();
$nav_rol  = $_SESSION['u']['rol'] ?? '';
$nav_nume = $_SESSION['u']['nume'] ?? '';
$current  = basename($_SERVER['PHP_SELF']);
function nav_active($page) {
    global $current;
    return $current === $page ? 'active' : '';
}
?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    .navbar-brand { font-weight: 700; font-size: 18px; letter-spacing: -0.3px; }
    .navbar { box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
    .nav-link { font-size: 14px; font-weight: 500; }
    .nav-link.active { color: #0d6efd !important; }
    .badge-rol {
        font-size: 10px;
        padding: 2px 8px;
        border-radius: 10px;
        background: rgba(255,255,255,0.15);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
</style>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container-fluid px-4">
        <a class="navbar-brand text-white" href="index.php">
            LabManager
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMain">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= nav_active('index.php') ?>" href="index.php">Acasă</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= nav_active('clienti.php') ?>" href="clienti.php">Clienți</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= nav_active('comenzi.php') ?>" href="comenzi.php">Comenzi</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= nav_active('analize.php') ?>" href="analize.php">Analize</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= nav_active('buletine_lista.php') ?>" href="buletine_lista.php">Buletine</a>
                </li>
                <?php if (are_oricare_rol(['sef_laborator', 'administrator'])): ?>
                <li class="nav-item">
                    <a class="nav-link <?= nav_active('rapoarte.php') ?>" href="rapoarte.php">Rapoarte</a>
                </li>
                <?php endif; ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= (in_array($current, ['registru_R01.php','registru_R04.php'])) ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown">Registre</a>
                    <ul class="dropdown-menu dropdown-menu-dark">
                        <li><a class="dropdown-item" href="registru_R01.php">Registru R01</a></li>
                        <li><a class="dropdown-item" href="registru_R04.php">Registru R04</a></li>
                    </ul>
                </li>
                <?php if ($nav_rol === 'administrator'): ?>
                <li class="nav-item">
                    <a class="nav-link <?= nav_active('utilizatori.php') ?>" href="utilizatori.php">Utilizatori</a>
                </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-3">
                <span class="text-white-50 small">
                    <?= htmlspecialchars($nav_nume) ?>
                    <span class="badge-rol ms-1"><?= str_replace('_', ' ', $nav_rol) ?></span>
                </span>
                <a href="logout.php" class="btn btn-sm btn-outline-light">Delogare</a>
            </div>
        </div>
    </div>
</nav>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
