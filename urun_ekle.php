<?php
/**
 * Yeni urun ekleme sayfasi
 * - Sunucu tarafli oturum, CSRF ve veri dogrulamasi yapar.
 * - Yeni urune degismeyen benzersiz ID atar ve JSON dosyasina kaydeder.
 */

require_once __DIR__ . '/inc/oturum.php';
require_once __DIR__ . '/inc/veri_depo.php';
require_once __DIR__ . '/inc/dogrulama.php';

giris_zorunlu();

$form = [
    'ad' => '',
    'kategori' => '',
    'fiyat' => '',
    'stok' => '',
    'durum' => 'Aktif',
    'aciklama' => ''
];
$hatalar = [];
$genel_hata = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $gelen_token = $_POST['csrf_token'] ?? '';
    if (!csrf_token_dogrula($gelen_token)) {
        $genel_hata = 'Güvenlik doğrulaması (CSRF) başarısız oldu. Lütfen formu tekrar gönderin.';
    } else {
        $dogrulama = urun_verisi_dogrula($_POST);
        $form = $dogrulama['veriler'];
        $hatalar = $dogrulama['hatalar'];

        if ($dogrulama['gecerli']) {
            $okuma = urunleri_oku();
            if (!$okuma['basarili']) {
                $genel_hata = 'Kayıt eklenemedi: ' . $okuma['hata'];
            } else {
                $urunler = $okuma['veriler'];
                $simdi = date('Y-m-d H:i:s');

                $yeni_urun = [
                    'id' => yeni_urun_id_uret(),
                    'ad' => $form['ad'],
                    'kategori' => $form['kategori'],
                    'fiyat' => (float)$form['fiyat'],
                    'stok' => (int)$form['stok'],
                    'durum' => $form['durum'],
                    'aciklama' => $form['aciklama'],
                    'olusturma_tarihi' => $simdi,
                    'guncelleme_tarihi' => $simdi
                ];

                $urunler[] = $yeni_urun;
                $kayit = urunleri_kaydet($urunler);

                if ($kayit['basarili']) {
                    bildirim_ekle('basarili', '"' . $yeni_urun['ad'] . '" ürünü başarıyla eklendi.');
                    header('Location: index.php');
                    exit;
                } else {
                    $genel_hata = 'Kayıt kaydedilemedi: ' . $kayit['hata'];
                }
            }
        }
    }
}

$sayfa_basligi = 'Yeni Ürün Ekle';
$aktif_sayfa = 'ekle';
require __DIR__ . '/inc/ust_bilgi.php';
?>

<section class="sayfa-baslik-satiri">
    <div>
        <h1>Yeni Ürün Ekle</h1>
        <p class="alt-metin">Zorunlu alanları doldurarak envantere yeni bir ürün ekleyin.</p>
    </div>
    <a href="index.php" class="dugme dugme-ikincil">← Listeye Dön</a>
</section>

<section class="kart form-kart">
    <?php if ($genel_hata !== ''): ?>
        <div class="uyari uyari-hata" role="alert">
            <span><?= e($genel_hata) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($hatalar)): ?>
        <div class="uyari uyari-hata" role="alert">
            <div>
                <strong>Lütfen aşağıdaki hataları düzeltin:</strong>
                <ul class="hata-listesi">
                    <?php foreach ($hatalar as $mesaj): ?>
                        <li><?= e($mesaj) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <form action="urun_ekle.php" method="post" class="form-duzeni">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token_al()) ?>">

        <div class="form-grup">
            <label for="ad">Ürün Adı <span class="zorunlu">*</span></label>
            <input
                type="text"
                id="ad"
                name="ad"
                value="<?= e((string)$form['ad']) ?>"
                maxlength="100"
                placeholder="Örn: Kablosuz Mekanik Klavye"
                class="<?= isset($hatalar['ad']) ? 'hatali-girdi' : '' ?>"
                required
            >
            <?php if (isset($hatalar['ad'])): ?>
                <small class="alan-hata"><?= e($hatalar['ad']) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-iki-sutun">
            <div class="form-grup">
                <label for="kategori">Kategori <span class="zorunlu">*</span></label>
                <select
                    id="kategori"
                    name="kategori"
                    class="<?= isset($hatalar['kategori']) ? 'hatali-girdi' : '' ?>"
                    required
                >
                    <option value="">Kategori seçin...</option>
                    <?php foreach (IZINLI_KATEGORILER as $kat): ?>
                        <option value="<?= e($kat) ?>" <?= $form['kategori'] === $kat ? 'selected' : '' ?>>
                            <?= e($kat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($hatalar['kategori'])): ?>
                    <small class="alan-hata"><?= e($hatalar['kategori']) ?></small>
                <?php endif; ?>
            </div>

            <div class="form-grup">
                <label for="durum">Durum <span class="zorunlu">*</span></label>
                <select
                    id="durum"
                    name="durum"
                    class="<?= isset($hatalar['durum']) ? 'hatali-girdi' : '' ?>"
                    required
                >
                    <?php foreach (IZINLI_DURUMLAR as $drm): ?>
                        <option value="<?= e($drm) ?>" <?= $form['durum'] === $drm ? 'selected' : '' ?>>
                            <?= e($drm) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($hatalar['durum'])): ?>
                    <small class="alan-hata"><?= e($hatalar['durum']) ?></small>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-iki-sutun">
            <div class="form-grup">
                <label for="fiyat">Birim Fiyat (₺) <span class="zorunlu">*</span></label>
                <input
                    type="number"
                    id="fiyat"
                    name="fiyat"
                    value="<?= e((string)$form['fiyat']) ?>"
                    min="0"
                    max="10000000"
                    step="0.01"
                    placeholder="Örn: 499.90"
                    class="<?= isset($hatalar['fiyat']) ? 'hatali-girdi' : '' ?>"
                    required
                >
                <?php if (isset($hatalar['fiyat'])): ?>
                    <small class="alan-hata"><?= e($hatalar['fiyat']) ?></small>
                <?php endif; ?>
            </div>

            <div class="form-grup">
                <label for="stok">Stok Adedi <span class="zorunlu">*</span></label>
                <input
                    type="number"
                    id="stok"
                    name="stok"
                    value="<?= e((string)$form['stok']) ?>"
                    min="0"
                    max="1000000"
                    step="1"
                    placeholder="Örn: 25"
                    class="<?= isset($hatalar['stok']) ? 'hatali-girdi' : '' ?>"
                    required
                >
                <?php if (isset($hatalar['stok'])): ?>
                    <small class="alan-hata"><?= e($hatalar['stok']) ?></small>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-grup">
            <label for="aciklama">Açıklama (İsteğe Bağlı)</label>
            <textarea
                id="aciklama"
                name="aciklama"
                rows="3"
                maxlength="300"
                placeholder="Ürün hakkında kısa bilgi veya raf notu..."
                class="<?= isset($hatalar['aciklama']) ? 'hatali-girdi' : '' ?>"
            ><?= e((string)$form['aciklama']) ?></textarea>
            <?php if (isset($hatalar['aciklama'])): ?>
                <small class="alan-hata"><?= e($hatalar['aciklama']) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-islemler">
            <button type="submit" class="dugme dugme-birincil">Ürünü Kaydet</button>
            <a href="index.php" class="dugme dugme-ikincil">Vazgeç</a>
        </div>
    </form>
</section>

<?php require __DIR__ . '/inc/alt_bilgi.php'; ?>
