<?php
/**
 * Mevcut urunu duzenleme sayfasi
 * - Kaydi degismeyen benzersiz ID ile bulur ve yerinde gunceller (kopya kayit olusturmaz).
 * - Kayit bulunamazsa veri degistirmeden anlasilir hata mesaji gosterir.
 */

require_once __DIR__ . '/inc/oturum.php';
require_once __DIR__ . '/inc/veri_depo.php';
require_once __DIR__ . '/inc/dogrulama.php';

giris_zorunlu();

$id = trim((string)($_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['id'] ?? '') : ($_GET['id'] ?? '')));

if ($id === '') {
    bildirim_ekle('hata', 'Düzenlenecek ürün kimliği belirtilmedi.');
    header('Location: index.php');
    exit;
}

$okuma = urunleri_oku();
if (!$okuma['basarili']) {
    bildirim_ekle('hata', 'Veri okunamadığı için düzenleme yapılamadı: ' . $okuma['hata']);
    header('Location: index.php');
    exit;
}

$urunler = $okuma['veriler'];
$bulunan = urun_bul_id_ile($urunler, $id);

if ($bulunan === null) {
    bildirim_ekle('hata', 'Düzenlenmek istenen ürün bulunamadı (ID: ' . $id . ').');
    header('Location: index.php');
    exit;
}

$mevcut_urun = $bulunan['urun'];
$form = [
    'ad' => $mevcut_urun['ad'] ?? '',
    'kategori' => $mevcut_urun['kategori'] ?? '',
    'fiyat' => $mevcut_urun['fiyat'] ?? '',
    'stok' => $mevcut_urun['stok'] ?? '',
    'durum' => $mevcut_urun['durum'] ?? 'Aktif',
    'aciklama' => $mevcut_urun['aciklama'] ?? ''
];
$hatalar = [];
$genel_hata = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $gelen_token = $_POST['csrf_token'] ?? '';
    if (!csrf_token_dogrula($gelen_token)) {
        $genel_hata = 'Güvenlik doğrulaması (CSRF) başarısız oldu. Lütfen tekrar deneyin.';
    } else {
        $dogrulama = urun_verisi_dogrula($_POST);
        $form = $dogrulama['veriler'];
        $hatalar = $dogrulama['hatalar'];

        if ($dogrulama['gecerli']) {
            // Degismeyen ID ve olusturma tarihi korunur, kayit yerinde guncellenir
            $urunler[$bulunan['indeks']] = [
                'id' => $mevcut_urun['id'],
                'ad' => $form['ad'],
                'kategori' => $form['kategori'],
                'fiyat' => (float)$form['fiyat'],
                'stok' => (int)$form['stok'],
                'durum' => $form['durum'],
                'aciklama' => $form['aciklama'],
                'olusturma_tarihi' => $mevcut_urun['olusturma_tarihi'] ?? date('Y-m-d H:i:s'),
                'guncelleme_tarihi' => date('Y-m-d H:i:s')
            ];

            $kayit = urunleri_kaydet($urunler);
            if ($kayit['basarili']) {
                bildirim_ekle('basarili', '"' . $form['ad'] . '" ürünü başarıyla güncellendi.');
                header('Location: index.php');
                exit;
            } else {
                $genel_hata = 'Güncelleme kaydedilemedi: ' . $kayit['hata'];
            }
        }
    }
}

$sayfa_basligi = 'Ürünü Düzenle';
$aktif_sayfa = 'duzenle';
require __DIR__ . '/inc/ust_bilgi.php';
?>

<section class="sayfa-baslik-satiri">
    <div>
        <h1>Ürünü Düzenle</h1>
        <p class="alt-metin">
            Kayıt Kimliği: <code><?= e($mevcut_urun['id']) ?></code>
        </p>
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

    <form action="urun_duzenle.php?id=<?= urlencode($mevcut_urun['id']) ?>" method="post" class="form-duzeni">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token_al()) ?>">
        <input type="hidden" name="id" value="<?= e($mevcut_urun['id']) ?>">

        <div class="form-grup">
            <label for="ad">Ürün Adı <span class="zorunlu">*</span></label>
            <input
                type="text"
                id="ad"
                name="ad"
                value="<?= e((string)$form['ad']) ?>"
                maxlength="100"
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
                class="<?= isset($hatalar['aciklama']) ? 'hatali-girdi' : '' ?>"
            ><?= e((string)$form['aciklama']) ?></textarea>
            <?php if (isset($hatalar['aciklama'])): ?>
                <small class="alan-hata"><?= e($hatalar['aciklama']) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-islemler">
            <button type="submit" class="dugme dugme-birincil">Değişiklikleri Kaydet</button>
            <a href="index.php" class="dugme dugme-ikincil">Vazgeç</a>
        </div>
    </form>
</section>

<?php require __DIR__ . '/inc/alt_bilgi.php'; ?>
