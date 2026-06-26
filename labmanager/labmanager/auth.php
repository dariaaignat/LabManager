<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Verifică dacă utilizatorul este logat.
 * Dacă nu, îl trimite la login.
 */
function necesar_login() {
    if (empty($_SESSION['u'])) {
        header("Location: login.php");
        exit;
    }
}

/**
 * Returnează true dacă utilizatorul are un rol anume.
 */
function rol($rol_cerut) {
    return (!empty($_SESSION['u']) && $_SESSION['u']['rol'] === $rol_cerut);
}

/**
 * Verifică dacă utilizatorul are ORICARE rol dintr-o listă.
 */
function are_oricare_rol($roluri = []) {
    if (empty($_SESSION['u'])) {
        return false;
    }
    return in_array($_SESSION['u']['rol'], $roluri);
}
