# FitPanel – Spor Salonu Üye Takip Paneli

Küçük spor salonları için geliştirilmiş, üyeleri kaydedip üyelik bitiş tarihlerini takip eden bir yönetim paneli.

> İzmir Ekonomi Üniversitesi · İnternet Programcılığı II · Dönem Projesi
> **Sefer Ege Kaya** · 20242452020

![Ana Sayfa](ekran-goruntuleri/ana-sayfa.png)

---

## Problem

Küçük salonlar üyelerini genelde defterde ya da Excel'de tutuyor. Kimin üyeliğinin bittiğini görmek için kayıtları tek tek kontrol etmek gerekiyor, ödeme yapmayan üyeler gözden kaçıyor.

FitPanel bütün üyeleri tek yerde topluyor; üyeliği **biten** veya **bitmek üzere olan** üyeleri otomatik olarak renkli gösteriyor.

## Özellikler

- **Admin girişi** – Panele sadece giriş yapan yönetici erişebilir (PHP `session`). Giriş yapılmadan hiçbir sayfa açılmaz.
- **Şifre değiştirme** – Admin şifresi panelden değiştirilebilir; şifre `password_hash` ile şifrelenip saklanır.
- **Üye ekleme** – Ad, telefon, başlangıç tarihi ve paket (1 / 3 / 6 / 12 ay) girilir; bitiş tarihi otomatik hesaplanır. İstenirse bitiş tarihi elle seçilir, paket **Özel Tarih** olur.
- **Üye listesi** – Durumlar renkli gösterilir: 🟢 Aktif · 🟠 Bitmek Üzere (7 gün) · 🔴 Süresi Doldu
- **Arama ve filtreleme** – İsimle arama, duruma göre filtreleme.
- **Sıralama** – Tablo başlıklarına tıklayarak ada, pakete, tarihlere, kalan güne veya duruma göre sıralama.
- **Düzenleme ve uzatma** – Üye bilgilerini güncelleme, üyeliği +1 / +3 / +6 / +12 ay uzatma.
- **Excel'e aktarma** – Üye listesini Excel dosyası (.xls) olarak indirme, başlıklar kalın ve renkli.
- **Form kontrolleri** – Ad alanına sadece harf, telefon alanına `0555 555 55 55` biçiminde numara girilebilir. Kontroller hem tarayıcıda (JavaScript) hem sunucuda (PHP) yapılır.
- **Mesajlar** – Boş alan, hatalı bilgi, bulunamayan üye ve boş liste durumlarında anlaşılır mesaj gösterilir. Listede görünen / toplam üye sayısı yazar.
- **Koyu / açık tema**, telefon ekranına uyumlu tasarım.

## Kullanılan Teknolojiler

| Teknoloji | Kullanım |
|---|---|
| **PHP** | Sayfalar, form işlemleri, giriş kontrolü, tarih hesaplamaları |
| **JSON dosyaları** | Veritabanı yerine üye ve admin kayıtları (`data/` klasörü) |
| **JavaScript + localStorage** | Tarayıcıya özel tercihler (aşağıda) |
| **HTML + CSS** | Arayüz |

### Veriler nerede tutuluyor?

**Sunucuda – JSON dosyaları (PHP ile okunur / yazılır):**
- `data/uyeler.json` → tüm üye kayıtları
- `data/admin.json` → admin kullanıcı adı ve şifrelenmiş şifre (`password_hash`)

**Tarayıcıda – localStorage (JavaScript ile):**
- Seçilen durum filtresi
- Tablo sıralaması (hangi sütun, artan / azalan)
- Koyu / açık tema tercihi
- Üye eklerken son seçilen paket
- "Kullanıcı adımı hatırla" seçeneği

localStorage'dan okunan değer bozuk veya geçersizse varsayılan değer kullanılır (örn. filtre → Tümü). Şifre veya üye bilgisi localStorage'a **yazılmaz**.

## Güvenlik

| Önlem | Nerede |
|---|---|
| Şifre `password_hash()` ile hash'lenip saklanır, girişte `password_verify()` ile kontrol edilir | `giris.php`, `sifre-degistir.php` |
| Girişte oturum kimliği yenilenir (`session_regenerate_id`) | `giris.php` |
| Her sayfa en başta oturumu kontrol eder, giriş yoksa giriş sayfasına yönlendirir | `girisKontrol()` – `ortak.php` |
| Veri değiştiren tüm formlarda CSRF anahtarı kontrol edilir | `csrfKontrol()` – `ortak.php` |
| Çıkış sadece POST ile yapılır; oturum ve oturum çerezi silinir | `cikis.php` |
| Ekrana yazılan tüm kullanıcı verileri `htmlspecialchars` ile temizlenir | `yaz()` – `ortak.php` |
| Form verileri hem tarayıcıda hem sunucuda doğrulanır | `app.js`, ilgili PHP dosyaları |

## Kurulum

1. [XAMPP](https://www.apachefriends.org/) (veya MAMP) kur ve **Apache**'yi başlat. Veritabanı (MySQL) gerekmez.
2. `PHP Proje` klasörünü `C:\xampp\htdocs\` içine kopyala.
3. Tarayıcıda aç: `http://localhost/PHP Proje/`

### Veri dosyaları

Ayrı bir kurulum gerekmez, örnek veriler projeyle birlikte gelir:
- `data/uyeler.json` → örnek üyeler (hepsi uydurma isim ve numaralardır)
- `data/admin.json` → deneme admin hesabı

`data` klasörünün yazılabilir olması gerekir (XAMPP'ta varsayılan olarak öyledir). Tüm üyeleri silmek için `uyeler.json` içine sadece `[]` yazılabilir.

### Deneme Hesabı

Sadece ders için oluşturulmuş sentetik bir hesaptır:

| Kullanıcı Adı | Şifre |
|---|---|
| `admin` | `123` |

Şifre panelde **Şifre Değiştir** sayfasından değiştirilebilir.

## Bilinen Eksikler

- Tek bir admin hesabı var; birden fazla kullanıcı ve yetki seviyesi yok.
- JSON dosyasına aynı anda iki kişi yazarsa son yazan kazanır (dosya kilidi yok).
- Excel dosyası aslında HTML tablo olduğu için Excel açarken "biçim uyuşmuyor" uyarısı verir, **Evet** deyince açılır.
- Sıralama ve filtre tarayıcıda (JavaScript) yapılır; çok fazla üye olursa sayfalama gerekir.

## Dosya Yapısı

```
PHP Proje/
├── giris.php          → Admin giriş sayfası
├── cikis.php          → Oturumu kapatır
├── index.php          → Ana sayfa (özet kartlar, dağılım, bu hafta bitecekler)
├── uyeler.php         → Üye listesi (arama, filtre, sıralama, silme)
├── uye-ekle.php       → Yeni üye formu
├── duzenle.php        → Üye düzenleme ve üyelik uzatma
├── disa-aktar.php     → Listeyi Excel (.xls) olarak indirir
├── sifre-degistir.php → Admin şifresini değiştirme
├── ortak.php          → Ortak fonksiyonlar (JSON okuma/yazma, durum hesaplama, menü)
├── app.js             → localStorage, filtre, sıralama, form kontrolleri
├── style.css          → Tasarım
└── data/
    ├── uyeler.json    → Üye kayıtları
    └── admin.json     → Admin bilgileri
```

## Ekran Görüntüleri

### Giriş
![Giriş](ekran-goruntuleri/giris.png)

### Üye Listesi
Arama, durum filtresi, başlığa tıklayarak sıralama ve Excel'e aktarma.

![Üyeler](ekran-goruntuleri/uyeler.png)

| Üye Ekle | Üye Düzenle |
|---|---|
| ![Üye Ekle](ekran-goruntuleri/uye-ekle.png) | ![Üye Düzenle](ekran-goruntuleri/duzenle.png) |

| Şifre Değiştir |
|---|
| ![Şifre Değiştir](ekran-goruntuleri/sifre-degistir.png) |