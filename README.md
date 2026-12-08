# StokTakip — Ürün & Stok Yönetim Uygulaması

İnternet Programcılığı II dersi kapsamında geliştirilmiş, **PHP**, **HTML/CSS**, **JavaScript (`localStorage`)** ve **JSON** tabanlı kalıcı veri saklama yapısına sahip, oturum korumalı ürün ve stok yönetim uygulamasıdır.

---

## 1. Projenin Amacı ve Çalışan Özellikler

StokTakip; küçük işletmelerin veya depoların ürün envanterini tek bir panel üzerinden takip etmesini sağlar.

- **Tam CRUD İşlemleri:**
  - **Listeleme (`index.php`):** Ürünleri özet istatistik kartları (toplam çeşit, toplam stok, kritik stok, toplam envanter değeri) ile birlikte listeler.
  - **Ekleme (`urun_ekle.php`):** Her yeni ürüne `urn_...` biçiminde değişmeyen benzersiz kimlik (`id`) atar ve JSON dosyasına kaydeder.
  - **Güncelleme (`urun_duzenle.php`):** Kaydı benzersiz `id` ile bulur ve kopya oluşturmadan yerinde günceller. Aynı ada sahip iki farklı ürün birbirine karışmaz.
  - **Silme (`urun_sil.php`):** Yalnızca seçilen `id` kaydını POST + CSRF doğrulamasıyla siler; diğer kayıtları korur.
- **Kalıcı Veri Saklama (JSON):**
  - Tüm okuma ve yazma işlemleri PHP (`inc/veri_depo.php`) tarafından dosya kilidi (`flock`) ve atomik yazma ile yapılır.
  - Dosya okunamazsa veya JSON bozuksa mevcut veri **boş listeyle ezilmez**, kullanıcıya açık hata mesajı gösterilir.
- **Güvenli Giriş ve Oturum Yönetimi:**
  - Parolalar `password_hash(..., PASSWORD_DEFAULT)` ile hashlenerek `data/kullanicilar.json` dosyasında saklanır ve `password_verify()` ile doğrulanır.
  - Korunan tüm sayfalar ve veri değiştiren işlemler (`index.php`, `urun_ekle.php`, `urun_duzenle.php`, `urun_sil.php`, `cikis.php`) sunucu tarafında PHP `session` ile korunur.
  - Çıkış sonrası oturum ve oturum çerezi tamamen sonlandırılır; korunan alanlara erişim kapanır.
  - `data/.htaccess` ve `data/index.php` ile JSON dosyalarına tarayıcıdan doğrudan erişim engellenir.
- **Sunucu ve İstemci Taraflı Doğrulama & Mesajlar:**
  - HTML5 kontrollerine ek olarak PHP tarafında (`inc/dogrulama.php`) zorunlu alan, veri tipi (sayı/tam sayı), sınır değeri (negatif fiyat/stok engeli), izinli kategori/durum listesi ve iş kuralı (stok `0` iken durum `Aktif` olamaz vb.) kontrolleri yapılır.
  - Başarılı işlem, doğrulama hatası, bulunamayan kayıt, boş liste (`"Henüz kayıt eklenmedi."`) ve boş filtre sonucu (`"Uygun kayıt bulunamadı."`) için anlaşılır mesajlar gösterilir.
- **`localStorage` Tercih Yönetimi (`assets/js/uygulama.js`):**
  - **Tema (`stok_tema`):** Açık / Koyu tema seçimi.
  - **Sıralama (`stok_siralama`):** Seçilen sıralama ölçütü (en yeni, A-Z, fiyat, stok).
  - **Filtreler (`stok_kategori`, `stok_durum`):** Seçili kategori ve durum filtreleri.
  - Sayfa yenilendiğinde veya tarayıcı yeniden açıldığında tercihler otomatik okunup arayüze uygulanır. Parola, hash veya giriş yetkisi kesinlikle `localStorage`'da tutulmaz.

---

## 2. Yerel Çalıştırma (XAMPP / MAMP / PHP Dahili Sunucu)

> **Not:** GitHub Pages yalnızca statik dosyaları çalıştırır, PHP desteklemez. Uygulamayı mutlaka `localhost` üzerinden çalıştırın.

### XAMPP ile Çalıştırma (Windows)
1. Proje klasörünü (`phpProjem`) XAMPP'ın `htdocs` klasörüne kopyalayın:
   `C:\xampp\htdocs\phpProjem`
2. **XAMPP Control Panel** üzerinden **Apache** servisini başlatın (varsayılan port: `80`).
3. Tarayıcıdan şu adresi açın:
   `http://localhost/phpProjem/`

### MAMP ile Çalıştırma (macOS / Windows)
1. Proje klasörünü MAMP'ın `htdocs` dizinine kopyalayın (macOS: `/Applications/MAMP/htdocs/phpProjem`).
2. MAMP üzerinden Apache sunucusunu başlatın (varsayılan port: `8888`).
3. Tarayıcıdan açın:
   `http://localhost:8888/phpProjem/`

### PHP Dahili Sunucusu ile Hızlı Test
Proje klasörünün içinde terminal açıp şu komutu çalıştırabilirsiniz:
```bash
php -S localhost:8000
```
Ardından tarayıcıda `http://localhost:8000` adresine gidin.

---

## 3. Veri Dosyalarının Konumu ve Güvenlik

| Dosya | Açıklama |
| --- | --- |
| `data/urunler.json` | Tüm ürün kayıtlarını saklar (sentetik başlangıç verisi içerir). |
| `data/kullanicilar.json` | Deneme kullanıcısını ve `password_hash` ile üretilmiş parola hashini saklar. |
| `data/.htaccess` | Apache (XAMPP/MAMP) üzerinde `data/` klasörüne doğrudan HTTP erişimini `403 Forbidden` ile engeller. |
| `data/index.php` | Klasör listelemeye karşı ek `403` koruması sağlar. |

---

## 4. Deneme Hesabı (Yalnızca Bu Projeye Özel)

| Alan | Değer |
| --- | --- |
| Kullanıcı Adı | `admin` |
| Parola | `Stok2026!` |

---

## 5. `localStorage` Tercihleri ve Bilinen Sınırlamalar

### `localStorage`'da Saklanan Anahtarlar
- `stok_tema`: `acik` veya `koyu`
- `stok_siralama`: `yeni`, `ad_az`, `ad_za`, `fiyat_artan`, `fiyat_azalan`, `stok_artan`, `stok_azalan`
- `stok_kategori`: Seçili kategori filtresi (`tumu` veya kategori adı)
- `stok_durum`: Seçili durum filtresi (`tumu` veya durum adı)

### Bilinen Sınırlamalar
- Uygulama ders yönergesine uygun olarak tek bir hazır deneme hesabıyla çalışır; ayrı bir yeni üyelik kayıt ekranı bulunmamaktadır.
- `data/.htaccess` koruması Apache (XAMPP/MAMP) üzerinde etkilidir; `php -S` dahili geliştirme sunucusu `.htaccess` kurallarını işlemez. Sunumda XAMPP/MAMP kullanılması önerilir.

---

## 6. Proje Dosya Yapısı

```text
phpProjem/
├── index.php               # Ürün listesi, özet istatistikler, arama/filtre/sıralama
├── giris.php               # Kullanıcı girişi (password_verify + PHP session)
├── cikis.php               # Güvenli çıkış (POST + CSRF)
├── urun_ekle.php           # Yeni ürün ekleme ve PHP doğrulama
├── urun_duzenle.php        # Benzersiz ID ile ürün güncelleme
├── urun_sil.php            # Benzersiz ID ile ürün silme (POST + CSRF)
├── inc/
│   ├── oturum.php          # Session, giriş zorunluluğu, CSRF ve flash bildirimler
│   ├── veri_depo.php       # Güvenli JSON okuma/yazma (bozuk JSON korumalı)
│   ├── dogrulama.php       # PHP sunucu taraflı doğrulama kuralları
│   ├── ust_bilgi.php       # Ortak üst menü ve tema ön yükleme
│   └── alt_bilgi.php       # Ortak alt bilgi ve JS bağlantısı
├── data/
│   ├── .htaccess           # JSON dosyalarına doğrudan web erişimini engeller
│   ├── index.php           # 403 dizin koruması
│   ├── kullanicilar.json   # Hashlenmiş kullanıcı kaydı
│   └── urunler.json        # Sentetik ürün kayıtları
├── assets/
│   ├── css/stil.css        # Açık/Koyu tema destekli duyarlı tasarım
│   └── js/uygulama.js      # localStorage tercihleri, filtreleme, sıralama ve silme onayı
├── .gitignore
└── README.md
```
