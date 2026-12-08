<?php
/**
 * Kullanici giris sayfasi
 * - Parola dogrulamasi PHP password_verify() ile yapilir.
 * - Basarili giriste PHP session olusturulur (localStorage'da yetki tutulmaz).
 */

require_once __DIR__ . '/inc/oturum.php';
require_once __DIR__ . '/inc/veri_depo.php';

if (giris_yapildi_mi()) {
    header('Location: index.php');
    exit;
}

$kullanici_adi = '';
$hata_mesaji = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $gelen_token = $_POST['csrf_token'] ?? '';
    $kullanici_adi = trim((string)($_POST['kullanici_adi'] ?? ''));
    $parola = (string)($_POST['parola'] ?? '');

    if (!csrf_token_dogrula($gelen_token)) {
        $hata_mesaji = 'Güvenlik doğrulaması (CSRF) başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.';
    } elseif ($kullanici_adi === '' || $parola === '') {
        $hata_mesaji = 'Kullanıcı adı ve parola alanları boş bırakılamaz.';
    } else {
        $sonuc = kullanici_bul($kullanici_adi);

        if (!$sonuc['basarili']) {
            $hata_mesaji = 'Kullanıcı verisi okunamadı: ' . $sonuc['hata'];
        } elseif (
            $sonuc['kullanici'] !== null &&
            isset($sonuc['kullanici']['parola_hash']) &&
            password_verify($parola, $sonuc['kullanici']['parola_hash'])
        ) {
            oturum_baslat_kullanici($sonuc['kullanici']);
            bildirim_ekle('basarili', 'Hoş geldiniz, ' . $sonuc['kullanici']['ad_soyad'] . '!');
            header('Location: index.php');
            exit;
        } else {
            $hata_mesaji = 'Kullanıcı adı veya parola hatalı.';
        }
    }
}

$sayfa_basligi = 'Giriş Yap';
$aktif_sayfa = 'giris';
require __DIR__ . '/inc/ust_bilgi.php';
?>

<section class="giris-kapsayici">
    <div class="kart giris-karti">
        <div class="kart-baslik">
            <h1>Yönetim Paneli Girişi</h1>
            <p class="alt-metin">Ürün ve stok kayıtlarını yönetmek için oturum açın.</p>
        </div>

        <?php if ($hata_mesaji !== ''): ?>
            <div class="uyari uyari-hata" role="alert">
                <span><?= e($hata_mesaji) ?></span>
            </div>
        <?php endif; ?>

        <form action="giris.php" method="post" class="form-duzeni" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token_al()) ?>">

            <div class="form-grup">
                <label for="kullanici_adi">Kullanıcı Adı</label>
                <input
                    type="text"
                    id="kullanici_adi"
                    name="kullanici_adi"
                    value="<?= e($kullanici_adi) ?>"
                    placeholder="Örn: admin"
                    autocomplete="username"
                    required
                    autofocus
                >
            </div>

            <div class="form-grup">
                <label for="parola">Parola</label>
                <input
                    type="password"
                    id="parola"
                    name="parola"
                    placeholder="Parolanızı girin"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" class="dugme dugme-birincil tam-genislik">Giriş Yap</button>
        </form>

        <div class="demo-bilgi">
            <strong>Deneme Hesabı (Proje Sunumu):</strong><br>
            Kullanıcı adı: <code>admin</code> &nbsp;|&nbsp; Parola: <code>Stok2026!</code>
        </div>
    </div>
</section>

<?php require __DIR__ . '/inc/alt_bilgi.php'; ?>
