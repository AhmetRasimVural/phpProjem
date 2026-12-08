<?php
/**
 * Urun silme islemi
 * - Yalnizca giris yapmis kullanicilar, POST yontemi ve gecerli CSRF token ile silebilir.
 * - Kayit bulunamazsa veri dosyasini degistirmez ve anlasilir hata mesaji dondurur.
 */

require_once __DIR__ . '/inc/oturum.php';
require_once __DIR__ . '/inc/veri_depo.php';

// Veri degistiren islemde sunucu tarafli oturum kontrolu
giris_zorunlu();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    bildirim_ekle('uyari', 'Silme işlemi yalnızca geçerli form üzerinden yapılabilir.');
    header('Location: index.php');
    exit;
}

$gelen_token = $_POST['csrf_token'] ?? '';
if (!csrf_token_dogrula($gelen_token)) {
    bildirim_ekle('hata', 'Güvenlik doğrulaması (CSRF) başarısız oldu.');
    header('Location: index.php');
    exit;
}

$id = trim((string)($_POST['id'] ?? ''));
if ($id === '') {
    bildirim_ekle('hata', 'Silinecek ürün kimliği geçersiz.');
    header('Location: index.php');
    exit;
}

$okuma = urunleri_oku();
if (!$okuma['basarili']) {
    bildirim_ekle('hata', 'Veri okunamadığı için silme işlemi yapılmadı: ' . $okuma['hata']);
    header('Location: index.php');
    exit;
}

$urunler = $okuma['veriler'];
$bulunan = urun_bul_id_ile($urunler, $id);

if ($bulunan === null) {
    bildirim_ekle('hata', 'Silinmek istenen ürün bulunamadı (ID: ' . $id . ').');
    header('Location: index.php');
    exit;
}

$silinen_ad = $bulunan['urun']['ad'] ?? $id;
array_splice($urunler, $bulunan['indeks'], 1);

$kayit = urunleri_kaydet($urunler);
if ($kayit['basarili']) {
    bildirim_ekle('basarili', '"' . $silinen_ad . '" ürünü başarıyla silindi.');
} else {
    bildirim_ekle('hata', 'Silme işlemi kaydedilemedi: ' . $kayit['hata']);
}

header('Location: index.php');
exit;
