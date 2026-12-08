/**
 * StokTakip — Tarayici tarafi islemler ve localStorage tercih yonetimi
 *
 * localStorage'da YALNIZCA arayuz tercihleri saklanir:
 *  - stok_tema     : 'acik' | 'koyu'
 *  - stok_siralama : 'yeni' | 'ad_az' | 'ad_za' | 'fiyat_artan' | 'fiyat_azalan' | 'stok_artan' | 'stok_azalan'
 *  - stok_kategori : secili kategori filtresi ('tumu' veya kategori adi)
 *  - stok_durum    : secili durum filtresi ('tumu' veya durum adi)
 *
 * Parola, parola hashi veya oturum yetkisi ASLA localStorage'da tutulmaz.
 */

(function () {
    'use strict';

    var TEMA_ANAHTAR = 'stok_tema';
    var SIRALAMA_ANAHTAR = 'stok_siralama';
    var KATEGORI_ANAHTAR = 'stok_kategori';
    var DURUM_ANAHTAR = 'stok_durum';

    function depoOku(anahtar, varsayilan) {
        try {
            var deger = localStorage.getItem(anahtar);
            return deger !== null ? deger : varsayilan;
        } catch (hata) {
            return varsayilan;
        }
    }

    function depoYaz(anahtar, deger) {
        try {
            localStorage.setItem(anahtar, deger);
        } catch (hata) {
            // Ozel pencere vb. kisitlarda sessizce devam et
        }
    }

    /* ----------------------------------------------------------------------
       1. Tema Tercihi (Acik / Koyu)
       ---------------------------------------------------------------------- */
    var temaDugmesi = document.getElementById('temaDegistirBtn');

    function temaUygula(tema) {
        var koyuMu = tema === 'koyu';
        if (koyuMu) {
            document.documentElement.setAttribute('data-tema', 'koyu');
        } else {
            document.documentElement.removeAttribute('data-tema');
        }

        if (temaDugmesi) {
            temaDugmesi.textContent = koyuMu ? '☀️ Açık Tema' : '🌙 Koyu Tema';
            temaDugmesi.setAttribute('aria-pressed', koyuMu ? 'true' : 'false');
        }
    }

    temaUygula(depoOku(TEMA_ANAHTAR, 'acik'));

    if (temaDugmesi) {
        temaDugmesi.addEventListener('click', function () {
            var mevcut = document.documentElement.getAttribute('data-tema') === 'koyu' ? 'koyu' : 'acik';
            var yeniTema = mevcut === 'koyu' ? 'acik' : 'koyu';
            depoYaz(TEMA_ANAHTAR, yeniTema);
            temaUygula(yeniTema);
        });
    }

    /* ----------------------------------------------------------------------
       2. Bildirim kapatma dugmeleri
       ---------------------------------------------------------------------- */
    var kapatDugmeleri = document.querySelectorAll('.uyari-kapat');
    kapatDugmeleri.forEach(function (dugme) {
        dugme.addEventListener('click', function () {
            var kutu = dugme.closest('.uyari');
            if (kutu) {
                kutu.remove();
            }
        });
    });

    /* ----------------------------------------------------------------------
       3. Silme onayi
       ---------------------------------------------------------------------- */
    var silmeFormlari = document.querySelectorAll('.silme-formu');
    silmeFormlari.forEach(function (form) {
        form.addEventListener('submit', function (olay) {
            var urunAdi = form.getAttribute('data-urun-ad') || 'bu ürün';
            var onay = window.confirm('"' + urunAdi + '" kaydını kalıcı olarak silmek istediğinize emin misiniz?');
            if (!onay) {
                olay.preventDefault();
            }
        });
    });

    /* ----------------------------------------------------------------------
       4. Liste Filtreleme & Siralama (localStorage'dan yukle ve kaydet)
       ---------------------------------------------------------------------- */
    var tabloGovde = document.getElementById('urunTabloGovde');
    var tablo = document.getElementById('urunTablosu');
    var aramaKutusu = document.getElementById('aramaKutusu');
    var kategoriFiltre = document.getElementById('kategoriFiltre');
    var durumFiltre = document.getElementById('durumFiltre');
    var siralamaSecim = document.getElementById('siralamaSecim');
    var filtreSifirlaBtn = document.getElementById('filtreSifirlaBtn');
    var gosterilenSayisi = document.getElementById('gosterilenSayisi');
    var filtreBosDurum = document.getElementById('filtreBosDurum');

    if (tabloGovde && kategoriFiltre && durumFiltre && siralamaSecim) {
        // Secenek gercekten select icinde varsa uygula
        function guvenliSecimUygula(selectEl, deger) {
            var mevcut = Array.from(selectEl.options).some(function (opt) {
                return opt.value === deger;
            });
            if (mevcut) {
                selectEl.value = deger;
            }
        }

        // Sayfa acilisinda localStorage'daki tercihleri geri yukle
        guvenliSecimUygula(kategoriFiltre, depoOku(KATEGORI_ANAHTAR, 'tumu'));
        guvenliSecimUygula(durumFiltre, depoOku(DURUM_ANAHTAR, 'tumu'));
        guvenliSecimUygula(siralamaSecim, depoOku(SIRALAMA_ANAHTAR, 'yeni'));

        function listeyiGuncelle() {
            var satirlar = Array.from(tabloGovde.querySelectorAll('tr'));
            var aranan = aramaKutusu ? aramaKutusu.value.trim().toLocaleLowerCase('tr-TR') : '';
            var seciliKategori = kategoriFiltre.value;
            var seciliDurum = durumFiltre.value;
            var siralama = siralamaSecim.value;

            // Siralama uygula
            satirlar.sort(function (a, b) {
                var adA = a.dataset.ad || '';
                var adB = b.dataset.ad || '';
                var fiyatA = parseFloat(a.dataset.fiyat || '0');
                var fiyatB = parseFloat(b.dataset.fiyat || '0');
                var stokA = parseInt(a.dataset.stok || '0', 10);
                var stokB = parseInt(b.dataset.stok || '0', 10);
                var tarihA = a.dataset.tarih || '';
                var tarihB = b.dataset.tarih || '';

                switch (siralama) {
                    case 'ad_az':
                        return adA.localeCompare(adB, 'tr');
                    case 'ad_za':
                        return adB.localeCompare(adA, 'tr');
                    case 'fiyat_artan':
                        return fiyatA - fiyatB;
                    case 'fiyat_azalan':
                        return fiyatB - fiyatA;
                    case 'stok_artan':
                        return stokA - stokB;
                    case 'stok_azalan':
                        return stokB - stokA;
                    case 'yeni':
                    default:
                        return tarihB.localeCompare(tarihA);
                }
            });

            var gorunen = 0;
            satirlar.forEach(function (satir) {
                tabloGovde.appendChild(satir);

                var id = (satir.dataset.id || '').toLocaleLowerCase('tr-TR');
                var ad = satir.dataset.ad || '';
                var aciklama = satir.dataset.aciklama || '';
                var kategori = satir.dataset.kategori || '';
                var durum = satir.dataset.durum || '';

                var aramaUygun = aranan === '' ||
                    ad.indexOf(aranan) !== -1 ||
                    aciklama.indexOf(aranan) !== -1 ||
                    id.indexOf(aranan) !== -1;
                var kategoriUygun = seciliKategori === 'tumu' || kategori === seciliKategori;
                var durumUygun = seciliDurum === 'tumu' || durum === seciliDurum;

                if (aramaUygun && kategoriUygun && durumUygun) {
                    satir.classList.remove('gizli');
                    gorunen++;
                } else {
                    satir.classList.add('gizli');
                }
            });

            if (gosterilenSayisi) {
                gosterilenSayisi.textContent = 'Toplam ' + satirlar.length + ' kayıttan ' + gorunen + ' tanesi gösteriliyor.';
            }

            if (filtreBosDurum && tablo) {
                if (gorunen === 0) {
                    tablo.classList.add('gizli');
                    filtreBosDurum.classList.remove('gizli');
                } else {
                    tablo.classList.remove('gizli');
                    filtreBosDurum.classList.add('gizli');
                }
            }
        }

        if (aramaKutusu) {
            aramaKutusu.addEventListener('input', listeyiGuncelle);
        }

        kategoriFiltre.addEventListener('change', function () {
            depoYaz(KATEGORI_ANAHTAR, kategoriFiltre.value);
            listeyiGuncelle();
        });

        durumFiltre.addEventListener('change', function () {
            depoYaz(DURUM_ANAHTAR, durumFiltre.value);
            listeyiGuncelle();
        });

        siralamaSecim.addEventListener('change', function () {
            depoYaz(SIRALAMA_ANAHTAR, siralamaSecim.value);
            listeyiGuncelle();
        });

        if (filtreSifirlaBtn) {
            filtreSifirlaBtn.addEventListener('click', function () {
                if (aramaKutusu) {
                    aramaKutusu.value = '';
                }
                kategoriFiltre.value = 'tumu';
                durumFiltre.value = 'tumu';
                siralamaSecim.value = 'yeni';

                depoYaz(KATEGORI_ANAHTAR, 'tumu');
                depoYaz(DURUM_ANAHTAR, 'tumu');
                depoYaz(SIRALAMA_ANAHTAR, 'yeni');
                listeyiGuncelle();
            });
        }

        // Ilk yuklemede localStorage tercihlerini tabloya uygula
        listeyiGuncelle();
    }
})();
