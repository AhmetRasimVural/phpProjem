<?php
/**
 * Ana sayfa: Urun listeleme, ozet istatistikler, arama/filtre/siralama ve silme erisimi
 */

require_once __DIR__ . '/inc/oturum.php';
require_once __DIR__ . '/inc/veri_depo.php';
require_once __DIR__ . '/inc/dogrulama.php';

// Sunucu tarafli oturum kontrolu
giris_zorunlu();

$okuma = urunleri_oku();
$veri_hatasi = $okuma['basarili'] ? null : $okuma['hata'];
$urunler = $okuma['basarili'] ? $okuma['veriler'] : [];

// Ozet istatistikleri hesapla
$toplam_urun = count($urunler);
$toplam_stok = 0;
$dusuk_stok_sayisi = 0;
$toplam_deger = 0.0;

foreach ($urunler as $urun) {
    $stok = (int)($urun['stok'] ?? 0);
    $fiyat = (float)($urun['fiyat'] ?? 0);
    $toplam_stok += $stok;
    $toplam_deger += ($stok * $fiyat);
    if ($stok <= 5) {
        $dusuk_stok_sayisi++;
    }
}

$sayfa_basligi = 'Ürün Listesi';
$aktif_sayfa = 'liste';
require __DIR__ . '/inc/ust_bilgi.php';
?>

<section class="sayfa-baslik-satiri">
    <div>
        <h1>Ürün &amp; Stok Yönetimi</h1>
        <p class="alt-metin">Kayıtlı ürünleri görüntüleyin, filtreleyin, düzenleyin veya yeni ürün ekleyin.</p>
    </div>
    <a href="urun_ekle.php" class="dugme dugme-birincil">+ Yeni Ürün Ekle</a>
</section>

<?php if ($veri_hatasi !== null): ?>
    <div class="uyari uyari-hata" role="alert">
        <span><strong>Veri Okuma Hatası:</strong> <?= e($veri_hatasi) ?></span>
    </div>
<?php endif; ?>

<section class="istatistik-izgara" aria-label="Özet istatistikler">
    <div class="istatistik-kart">
        <span class="istatistik-etiket">Toplam Ürün Çeşidi</span>
        <strong class="istatistik-deger"><?= $toplam_urun ?></strong>
    </div>
    <div class="istatistik-kart">
        <span class="istatistik-etiket">Toplam Stok Adedi</span>
        <strong class="istatistik-deger"><?= number_format($toplam_stok, 0, ',', '.') ?></strong>
    </div>
    <div class="istatistik-kart">
        <span class="istatistik-etiket">Kritik / Düşük Stok (&le; 5)</span>
        <strong class="istatistik-deger <?= $dusuk_stok_sayisi > 0 ? 'vurgu-uyari' : '' ?>"><?= $dusuk_stok_sayisi ?></strong>
    </div>
    <div class="istatistik-kart">
        <span class="istatistik-etiket">Toplam Envanter Değeri</span>
        <strong class="istatistik-deger"><?= e(fiyat_bicimle($toplam_deger)) ?></strong>
    </div>
</section>

<section class="kart">
    <div class="filtre-cubugu">
        <div class="filtre-grup filtre-arama">
            <label for="aramaKutusu">Ara</label>
            <input type="search" id="aramaKutusu" placeholder="Ürün adı, açıklama veya ID ile ara...">
        </div>

        <div class="filtre-grup">
            <label for="kategoriFiltre">Kategori</label>
            <select id="kategoriFiltre">
                <option value="tumu">Tüm Kategoriler</option>
                <?php foreach (IZINLI_KATEGORILER as $kat): ?>
                    <option value="<?= e($kat) ?>"><?= e($kat) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filtre-grup">
            <label for="durumFiltre">Durum</label>
            <select id="durumFiltre">
                <option value="tumu">Tüm Durumlar</option>
                <?php foreach (IZINLI_DURUMLAR as $drm): ?>
                    <option value="<?= e($drm) ?>"><?= e($drm) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filtre-grup">
            <label for="siralamaSecim">Sıralama</label>
            <select id="siralamaSecim">
                <option value="yeni">En Yeni Eklenen</option>
                <option value="ad_az">Ad (A → Z)</option>
                <option value="ad_za">Ad (Z → A)</option>
                <option value="fiyat_artan">Fiyat (Artan)</option>
                <option value="fiyat_azalan">Fiyat (Azalan)</option>
                <option value="stok_artan">Stok (Artan)</option>
                <option value="stok_azalan">Stok (Azalan)</option>
            </select>
        </div>

        <div class="filtre-grup filtre-buton">
            <button type="button" id="filtreSifirlaBtn" class="dugme dugme-ikincil">Sıfırla</button>
        </div>
    </div>

    <div class="tablo-bilgi-satiri">
        <span id="gosterilenSayisi" class="alt-metin">
            Toplam <?= $toplam_urun ?> kayıt listeleniyor.
        </span>
        <span class="alt-metin tercih-ipucu">
            Tema, kategori ve sıralama tercihleri tarayıcıda (<code>localStorage</code>) saklanır.
        </span>
    </div>

    <?php if ($veri_hatasi === null && $toplam_urun === 0): ?>
        <div class="bos-durum">
            <p class="bos-durum-baslik">Henüz kayıt eklenmedi.</p>
            <p class="alt-metin">Başlamak için ilk ürününüzü ekleyebilirsiniz.</p>
            <a href="urun_ekle.php" class="dugme dugme-birincil">+ İlk Ürünü Ekle</a>
        </div>
    <?php elseif ($toplam_urun > 0): ?>
        <div class="tablo-kapsayici">
            <table class="veri-tablosu" id="urunTablosu">
                <thead>
                    <tr>
                        <th>Ürün</th>
                        <th>Kategori</th>
                        <th class="saga-hizali">Birim Fiyat</th>
                        <th class="saga-hizali">Stok</th>
                        <th>Durum</th>
                        <th class="islemler-sutun">İşlemler</th>
                    </tr>
                </thead>
                <tbody id="urunTabloGovde">
                    <?php foreach ($urunler as $urun): ?>
                        <?php
                        $id = (string)($urun['id'] ?? '');
                        $ad = (string)($urun['ad'] ?? '');
                        $kategori = (string)($urun['kategori'] ?? '');
                        $fiyat = (float)($urun['fiyat'] ?? 0);
                        $stok = (int)($urun['stok'] ?? 0);
                        $durum = (string)($urun['durum'] ?? 'Aktif');
                        $aciklama = (string)($urun['aciklama'] ?? '');
                        $tarih = (string)($urun['olusturma_tarihi'] ?? '');

                        $durum_sinif = 'rozet-aktif';
                        if ($durum === 'Tükendi') {
                            $durum_sinif = 'rozet-tukendi';
                        } elseif ($durum === 'Pasif') {
                            $durum_sinif = 'rozet-pasif';
                        }
                        ?>
                        <tr
                            data-id="<?= e($id) ?>"
                            data-ad="<?= e(mb_strtolower($ad, 'UTF-8')) ?>"
                            data-aciklama="<?= e(mb_strtolower($aciklama, 'UTF-8')) ?>"
                            data-kategori="<?= e($kategori) ?>"
                            data-fiyat="<?= e((string)$fiyat) ?>"
                            data-stok="<?= e((string)$stok) ?>"
                            data-durum="<?= e($durum) ?>"
                            data-tarih="<?= e($tarih) ?>"
                        >
                            <td>
                                <div class="urun-ad-hucre">
                                    <strong><?= e($ad) ?></strong>
                                    <code class="id-etiket" title="Değişmeyen kayıt kimliği"><?= e($id) ?></code>
                                </div>
                                <?php if ($aciklama !== ''): ?>
                                    <div class="urun-aciklama"><?= e($aciklama) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><span class="kategori-etiket"><?= e($kategori) ?></span></td>
                            <td class="saga-hizali fiyat-hucre"><?= e(fiyat_bicimle($fiyat)) ?></td>
                            <td class="saga-hizali">
                                <span class="<?= $stok <= 5 ? 'stok-kritik' : 'stok-normal' ?>">
                                    <?= $stok ?> adet
                                </span>
                            </td>
                            <td>
                                <span class="rozet <?= $durum_sinif ?>"><?= e($durum) ?></span>
                            </td>
                            <td class="islemler-hucre">
                                <a href="urun_duzenle.php?id=<?= urlencode($id) ?>" class="dugme dugme-ikincil dugme-kucuk">
                                    Düzenle
                                </a>
                                <form action="urun_sil.php" method="post" class="satir-ici-form silme-formu" data-urun-ad="<?= e($ad) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token_al()) ?>">
                                    <input type="hidden" name="id" value="<?= e($id) ?>">
                                    <button type="submit" class="dugme dugme-tehlike dugme-kucuk">Sil</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div id="filtreBosDurum" class="bos-durum gizli">
            <p class="bos-durum-baslik">Uygun kayıt bulunamadı.</p>
            <p class="alt-metin">Arama veya filtre ölçütlerinizi değiştirip tekrar deneyebilirsiniz.</p>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/inc/alt_bilgi.php'; ?>
