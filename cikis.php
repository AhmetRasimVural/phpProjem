<?php
/**
 * Guvenli cikis islemi
 * - Yalnizca POST + gecerli CSRF token ile oturumu kapatir.
 */

require_once __DIR__ . '/inc/oturum.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

if (!giris_yapildi_mi()) {
    header('Location: giris.php');
    exit;
}

$gelen_token = $_POST['csrf_token'] ?? '';
if (!csrf_token_dogrula($gelen_token)) {
    bildirim_ekle('hata', 'Güvenlik doğrulaması başarısız olduğu için çıkış yapılamadı.');
    header('Location: index.php');
    exit;
}

oturum_sonlandir();

// Cikis mesajini gostermek icin temiz bir oturum baslat
session_start();
bildirim_ekle('bilgi', 'Oturumunuz güvenli şekilde kapatıldı.');
header('Location: giris.php');
exit;
