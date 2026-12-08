<?php
/**
 * Sunucu tarafli (PHP) urun veri dogrulama ve temizleme fonksiyonlari
 */

const IZINLI_KATEGORILER = [
    'Elektronik',
    'Kırtasiye',
    'Ofis',
    'Giyim',
    'Ev & Yaşam',
    'Diğer'
];

const IZINLI_DURUMLAR = [
    'Aktif',
    'Tükendi',
    'Pasif'
];

/**
 * Formdan gelen urun verilerini temizler ve kurallara gore dogrular.
 *
 * @param array $girdi $_POST dizisi
 * @return array{gecerli: bool, veriler: array, hatalar: array<string, string>}
 */
function urun_verisi_dogrula(array $girdi): array
{
    $hatalar = [];

    $ad = trim((string)($girdi['ad'] ?? ''));
    $kategori = trim((string)($girdi['kategori'] ?? ''));
    $fiyat_ham = trim((string)($girdi['fiyat'] ?? ''));
    $stok_ham = trim((string)($girdi['stok'] ?? ''));
    $durum = trim((string)($girdi['durum'] ?? ''));
    $aciklama = trim((string)($girdi['aciklama'] ?? ''));

    // 1. Urun adi kontrolu
    if ($ad === '') {
        $hatalar['ad'] = 'Ürün adı boş bırakılamaz.';
    } elseif (mb_strlen($ad, 'UTF-8') < 2) {
        $hatalar['ad'] = 'Ürün adı en az 2 karakter olmalıdır.';
    } elseif (mb_strlen($ad, 'UTF-8') > 100) {
        $hatalar['ad'] = 'Ürün adı en fazla 100 karakter olabilir.';
    }

    // 2. Kategori kontrolu
    if ($kategori === '') {
        $hatalar['kategori'] = 'Kategori seçimi zorunludur.';
    } elseif (!in_array($kategori, IZINLI_KATEGORILER, true)) {
        $hatalar['kategori'] = 'Geçersiz kategori seçildi. Listeden geçerli bir kategori seçin.';
    }

    // 3. Fiyat kontrolu (virgul kullanildiysa noktaya cevir)
    $fiyat_normalize = str_replace(',', '.', $fiyat_ham);
    $fiyat = null;
    if ($fiyat_ham === '') {
        $hatalar['fiyat'] = 'Birim fiyat boş bırakılamaz.';
    } elseif (!is_numeric($fiyat_normalize)) {
        $hatalar['fiyat'] = 'Birim fiyat geçerli bir sayı olmalıdır (ör. 249.90).';
    } else {
        $fiyat = round((float)$fiyat_normalize, 2);
        if ($fiyat < 0) {
            $hatalar['fiyat'] = 'Birim fiyat negatif olamaz.';
        } elseif ($fiyat > 10000000) {
            $hatalar['fiyat'] = 'Birim fiyat 10.000.000 TL üzerinde olamaz.';
        }
    }

    // 4. Stok adedi kontrolu (tam sayi ve >= 0)
    $stok = null;
    if ($stok_ham === '') {
        $hatalar['stok'] = 'Stok adedi boş bırakılamaz.';
    } elseif (filter_var($stok_ham, FILTER_VALIDATE_INT) === false) {
        $hatalar['stok'] = 'Stok adedi geçerli bir tam sayı olmalıdır (ör. 15).';
    } else {
        $stok = (int)$stok_ham;
        if ($stok < 0) {
            $hatalar['stok'] = 'Stok adedi negatif olamaz.';
        } elseif ($stok > 1000000) {
            $hatalar['stok'] = 'Stok adedi 1.000.000 üzerinde olamaz.';
        }
    }

    // 5. Durum kontrolu
    if ($durum === '') {
        $hatalar['durum'] = 'Durum seçimi zorunludur.';
    } elseif (!in_array($durum, IZINLI_DURUMLAR, true)) {
        $hatalar['durum'] = 'Geçersiz durum seçildi.';
    } elseif ($stok !== null && $stok === 0 && $durum === 'Aktif') {
        $hatalar['durum'] = 'Stok adedi 0 iken ürün durumu "Aktif" olamaz; "Tükendi" veya "Pasif" seçin.';
    } elseif ($stok !== null && $stok > 0 && $durum === 'Tükendi') {
        $hatalar['durum'] = 'Stokta ürün varken durum "Tükendi" seçilemez.';
    }

    // 6. Aciklama kontrolu (istege bagli)
    if (mb_strlen($aciklama, 'UTF-8') > 300) {
        $hatalar['aciklama'] = 'Açıklama en fazla 300 karakter olabilir.';
    }

    return [
        'gecerli' => empty($hatalar),
        'veriler' => [
            'ad' => $ad,
            'kategori' => $kategori,
            'fiyat' => $fiyat ?? $fiyat_ham,
            'stok' => $stok ?? $stok_ham,
            'durum' => $durum,
            'aciklama' => $aciklama
        ],
        'hatalar' => $hatalar
    ];
}

/**
 * Para birimini Turkce formatta gosterir (orn: 1.250,50 ₺).
 */
function fiyat_bicimle(float $fiyat): string
{
    return number_format($fiyat, 2, ',', '.') . ' ₺';
}
