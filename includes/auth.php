<?php
// Put require_login('student') or require_login('lecturer') at the top of protected pages.
session_start();

function require_login($role) {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== $role) {
        header('Location: ../index.php');
        exit;
    }
}
