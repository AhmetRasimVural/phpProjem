<?php
/**
 * JSON veri katmani (data/urunler.json ve data/kullanicilar.json)
 *
 * - Tum okuma/yazma islemleri PHP tarafinda yapilir.
 * - Dosya okunamazsa veya JSON bozuksa mevcut veri bos listeyle EZILMEZ.
 * - Yazma islemi gecici dosya + atomik yeniden adlandirma ve dosya kilidi ile yapilir.
 */

define('VERI_DIZINI', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data');
define('URUNLER_DOSYASI', VERI_DIZINI . DIRECTORY_SEPARATOR . 'urunler.json');
define('KULLANICILAR_DOSYASI', VERI_DIZINI . DIRECTORY_SEPARATOR . 'kullanicilar.json');

/**
 * Verilen JSON dosyasini guvenli sekilde okur.
 *
 * @param string $dosya_yolu Okunacak JSON dosyasinin tam yolu
 * @return array{basarili: bool, veriler: array, hata: ?string}
 */
function json_dosyasi_oku(string $dosya_yolu): array
{
    if (!file_exists($dosya_yolu)) {
        return [
            'basarili' => false,
            'veriler' => [],
            'hata' => 'Veri dosyasi bulunamadi: ' . basename($dosya_yolu)
        ];
    }

    if (!is_readable($dosya_yolu)) {
        return [
            'basarili' => false,
            'veriler' => [],
            'hata' => 'Veri dosyasi okunamiyor (izin hatasi): ' . basename($dosya_yolu)
        ];
    }

    $dosya = @fopen($dosya_yolu, 'rb');
    if ($dosya === false) {
        return [
            'basarili' => false,
            'veriler' => [],
            'hata' => 'Veri dosyasi acilamadi: ' . basename($dosya_yolu)
        ];
    }

    $icerik = '';
    if (flock($dosya, LOCK_SH)) {
        $icerik = stream_get_contents($dosya);
        flock($dosya, LOCK_UN);
    } else {
        fclose($dosya);
        return [
            'basarili' => false,
            'veriler' => [],
            'hata' => 'Veri dosyasi kilitlenemedi: ' . basename($dosya_yolu)
        ];
    }
    fclose($dosya);

    if ($icerik === false) {
        return [
            'basarili' => false,
            'veriler' => [],
            'hata' => 'Veri dosyasi icerigi okunamadi.'
        ];
    }

    $cozulmus = json_decode($icerik, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($cozulmus)) {
        return [
            'basarili' => false,
            'veriler' => [],
            'hata' => 'Veri dosyasi bozuk (gecersiz JSON): ' . basename($dosya_yolu)
                . '. Mevcut veri guvenlik amaciyla ezilmedi.'
        ];
    }

    return [
        'basarili' => true,
        'veriler' => $cozulmus,
        'hata' => null
    ];
}

/**
 * Verilen diziyi JSON dosyasina guvenli (atomik) sekilde yazar.
 *
 * @param string $dosya_yolu Yazilacak JSON dosyasinin tam yolu
 * @param array  $veriler    Kaydedilecek kayit listesi
 * @return array{basarili: bool, hata: ?string}
 */
function json_dosyasi_yaz(string $dosya_yolu, array $veriler): array
{
    $json_metni = json_encode(
        array_values($veriler),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    if ($json_metni === false) {
        return [
            'basarili' => false,
            'hata' => 'Veriler JSON formatina donusturulemedi.'
        ];
    }

    $gecici_dosya = $dosya_yolu . '.tmp';
    $yazilan = @file_put_contents($gecici_dosya, $json_metni . PHP_EOL, LOCK_EX);

    if ($yazilan === false) {
        return [
            'basarili' => false,
            'hata' => 'Veri dosyasina yazilamadi. Klasor yazma izinlerini kontrol edin.'
        ];
    }

    if (!@rename($gecici_dosya, $dosya_yolu)) {
        // Windows'ta hedef dosya aciksa rename basarisiz olabilir; dogrudan yazmayi dene
        @unlink($gecici_dosya);
        $yedek_yazim = @file_put_contents($dosya_yolu, $json_metni . PHP_EOL, LOCK_EX);
        if ($yedek_yazim === false) {
            return [
                'basarili' => false,
                'hata' => 'Veri dosyasi guncellenemedi.'
            ];
        }
    }

    return [
        'basarili' => true,
        'hata' => null
    ];
}

/**
 * Tum urunleri okur.
 */
function urunleri_oku(): array
{
    return json_dosyasi_oku(URUNLER_DOSYASI);
}

/**
 * Urun listesini kaydeder.
 */
function urunleri_kaydet(array $urunler): array
{
    return json_dosyasi_yaz(URUNLER_DOSYASI, $urunler);
}

/**
 * Verilen benzersiz ID'ye sahip urunu ve dizideki indeksini bulur.
 */
function urun_bul_id_ile(array $urunler, string $id): ?array
{
    foreach ($urunler as $indeks => $urun) {
        if (isset($urun['id']) && (string)$urun['id'] === $id) {
            return [
                'indeks' => $indeks,
                'urun' => $urun
            ];
        }
    }
    return null;
}

/**
 * Yeni bir kayit icin degismeyen benzersiz kimlik uretir.
 * Liste sirasi asla kimlik olarak kullanilmaz.
 */
function yeni_urun_id_uret(): string
{
    return 'urn_' . bin2hex(random_bytes(6));
}

/**
 * Kullanici listesini okur.
 */
function kullanicilari_oku(): array
{
    return json_dosyasi_oku(KULLANICILAR_DOSYASI);
}

/**
 * Kullanici adina gore kullanici kaydini dondurur.
 */
function kullanici_bul(string $kullanici_adi): array
{
    $sonuc = kullanicilari_oku();
    if (!$sonuc['basarili']) {
        return [
            'basarili' => false,
            'kullanici' => null,
            'hata' => $sonuc['hata']
        ];
    }

    foreach ($sonuc['veriler'] as $kullanici) {
        if (
            isset($kullanici['kullanici_adi']) &&
            strtolower($kullanici['kullanici_adi']) === strtolower($kullanici_adi)
        ) {
            return [
                'basarili' => true,
                'kullanici' => $kullanici,
                'hata' => null
            ];
        }
    }

    return [
        'basarili' => true,
        'kullanici' => null,
        'hata' => null
    ];
}
