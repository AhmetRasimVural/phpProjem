<?php
/**
 * Oturum (Session), yetkilendirme, CSRF koruma ve bildirim (flash) yardimcilari
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

/**
 * Kullanicinin giris yapip yapmadigini kontrol eder.
 */
function giris_yapildi_mi(): bool
{
    return isset($_SESSION['kullanici']) && is_array($_SESSION['kullanici'])
        && !empty($_SESSION['kullanici']['kullanici_adi']);
}

/**
 * Korunan sayfalarda ve veri degistiren islemlerde sunucu tarafli oturum kontrolu yapar.
 */
function giris_zorunlu(): void
{
    if (!giris_yapildi_mi()) {
        bildirim_ekle('uyari', 'Bu sayfaya erismek veya islem yapmak icin once giris yapmalisiniz.');
        header('Location: giris.php');
        exit;
    }
}

/**
 * Giris yapan kullanicinin oturumunu baslatir.
 */
function oturum_baslat_kullanici(array $kullanici): void
{
    session_regenerate_id(true);
    $_SESSION['kullanici'] = [
        'id' => $kullanici['id'],
        'kullanici_adi' => $kullanici['kullanici_adi'],
        'ad_soyad' => $kullanici['ad_soyad'] ?? $kullanici['kullanici_adi']
    ];
}

/**
 * Oturumu guvenli sekilde sonlandirir ve cerezi temizler.
 */
function oturum_sonlandir(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $parametreler = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $parametreler['path'],
            $parametreler['domain'],
            $parametreler['secure'],
            $parametreler['httponly']
        );
    }

    session_destroy();
}

/**
 * Oturuma ozel CSRF token uretir veya mevcut olanini dondurur.
 */
function csrf_token_al(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Formdan gelen CSRF token degerini dogrular.
 */
function csrf_token_dogrula(?string $gelen_token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($gelen_token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $gelen_token);
}

/**
 * Bir sonraki sayfa yuklemesinde gosterilecek bildirim mesaji ekler.
 * $tur: 'basarili' | 'hata' | 'uyari' | 'bilgi'
 */
function bildirim_ekle(string $tur, string $mesaj): void
{
    $_SESSION['bildirim'] = [
        'tur' => $tur,
        'mesaj' => $mesaj
    ];
}

/**
 * Varsa tek seferlik bildirimi alir ve oturumdan siler.
 */
function bildirim_al(): ?array
{
    if (!isset($_SESSION['bildirim'])) {
        return null;
    }
    $bildirim = $_SESSION['bildirim'];
    unset($_SESSION['bildirim']);
    return $bildirim;
}

/**
 * HTML ciktilari icin XSS korumali kacis fonksiyonu.
 */
function e(string $metin): string
{
    return htmlspecialchars($metin, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
