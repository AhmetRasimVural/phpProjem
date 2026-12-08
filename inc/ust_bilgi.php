<?php
/**
 * Ortak sayfa ust kismi (HTML head, tema on-yukleme ve ust gezinme cubugu)
 */
$sayfa_basligi = $sayfa_basligi ?? 'StokTakip';
$aktif_sayfa = $aktif_sayfa ?? '';
$girisli = giris_yapildi_mi();
$aktif_kullanici = $_SESSION['kullanici'] ?? null;
$bildirim = bildirim_al();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($sayfa_basligi) ?> — StokTakip</title>
    <script>
        // Sayfa cizilmeden once localStorage'daki tema tercihini uygula (titreme onleme)
        (function () {
            try {
                var kayitliTema = localStorage.getItem('stok_tema');
                if (kayitliTema === 'koyu') {
                    document.documentElement.setAttribute('data-tema', 'koyu');
                }
            } catch (err) {}
        })();
    </script>
    <link rel="stylesheet" href="assets/css/stil.css">
</head>
<body>
    <header class="ust-cubuk">
        <div class="kapsayici ust-cubuk-ic">
            <a href="<?= $girisli ? 'index.php' : 'giris.php' ?>" class="marka">
                <span class="marka-ikon" aria-hidden="true">📦</span>
                <span>StokTakip</span>
            </a>

            <nav class="ust-menu" aria-label="Ana gezinme">
                <?php if ($girisli): ?>
                    <a href="index.php" class="menu-link <?= $aktif_sayfa === 'liste' ? 'aktif' : '' ?>">Ürünler</a>
                    <a href="urun_ekle.php" class="menu-link <?= $aktif_sayfa === 'ekle' ? 'aktif' : '' ?>">+ Yeni Ürün</a>
                <?php endif; ?>

                <button type="button" id="temaDegistirBtn" class="dugme dugme-ikincil dugme-kucuk" aria-label="Temayı değiştir">
                    🌙 Koyu Tema
                </button>

                <?php if ($girisli && $aktif_kullanici): ?>
                    <span class="kullanici-etiket" title="Aktif kullanıcı">
                        👤 <?= e($aktif_kullanici['ad_soyad']) ?>
                    </span>
                    <form action="cikis.php" method="post" class="satir-ici-form">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token_al()) ?>">
                        <button type="submit" class="dugme dugme-tehlike-cerceve dugme-kucuk">Çıkış</button>
                    </form>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="kapsayici ana-icerik">
        <?php if ($bildirim): ?>
            <div class="uyari uyari-<?= e($bildirim['tur']) ?>" role="alert">
                <span><?= e($bildirim['mesaj']) ?></span>
                <button type="button" class="uyari-kapat" aria-label="Mesajı kapat">&times;</button>
            </div>
        <?php endif; ?>
