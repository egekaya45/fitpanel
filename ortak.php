<?php

date_default_timezone_set("Europe/Istanbul");   // Tarih hesaplari Turkiye saatine gore yapilsin
session_start();                                // Oturumu baslatir, $_SESSION kullanilabilir olur

header("Cache-Control: no-store");

$dosya = __DIR__ . "/data/uyeler.json";

// ---- Guvenlik (CSRF) ----
// Her oturuma ozel rastgele bir anahtar uretilir ve formlara gizli alan olarak eklenir.
// Form gonderilince bu anahtar kontrol edilir; baska siteden gelen sahte istekler reddedilir.
function csrfToken() {
    if (!isset($_SESSION["csrf"])) {                       // Oturumda henuz anahtar yoksa
        $_SESSION["csrf"] = bin2hex(random_bytes(32));     // 32 byte rastgele deger uret, yaziya cevir, oturuma kaydet
    }
    return $_SESSION["csrf"];
}

// Formun icine gizli anahtar alanini yazar
function csrfAlani() {
    echo '<input type="hidden" name="csrf" value="' . csrfToken() . '">';   // Kullanici gormez ama formla birlikte gonderilir
}

// Formdan gelen anahtar oturumdakiyle ayni mi diye kontrol eder.
function csrfGecerli() {
    $gelen = $_POST["csrf"] ?? "";   // Formdan gelen anahtar (yoksa bos metin)
    // Metin mi + oturumda anahtar var mi + ikisi ayni mi? (hash_equals guvenli karsilastirma yapar)
    return is_string($gelen) && isset($_SESSION["csrf"]) && hash_equals($_SESSION["csrf"], $gelen);
}

// Anahtar yanlissa islemi durdurur
function csrfKontrol() {
    if (!csrfGecerli()) {
        http_response_code(403);   // 403 = Yasak (Forbidden)
        exit("İstek doğrulanamadı. Sayfayı yenileyip tekrar dene.");   // Mesaji yazar ve kodun devamini calistirmaz
    }
}

function postAl($ad) {
    $deger = $_POST[$ad] ?? "";
    if (!is_string($deger)) {
        return "";
    }
    return $deger;
}

// Admin giris yapmamissa giris sayfasina gonderir
function girisKontrol() {
    if (!isset($_SESSION["admin"])) {     // Oturumda admin bilgisi yoksa giris yapilmamistir
        header("Location: giris.php");    // Giris sayfasina yonlendir
        exit;                             // Sayfanin geri kalani calismasin
    }
}

// Admin bilgilerini (kullanici adi + sifrelenmis sifre) getirir
function adminOku() {
    // Dosyayi oku, JSON metnini PHP dizisine cevir (true = dizi olarak)
    return json_decode(file_get_contents(__DIR__ . "/data/admin.json"), true);
}

// Admin bilgilerini JSON dosyasina yazar
function adminKaydet($admin) {
    // Diziyi JSON metnine cevir: PRETTY_PRINT = okunakli, UNESCAPED_SLASHES = / bozulmasin, UNESCAPED_UNICODE = Turkce harfler bozulmasin
    $json = json_encode($admin, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    file_put_contents(__DIR__ . "/data/admin.json", $json);   // Dosyaya yaz
}

// JSON dosyasindaki uyeleri dizi olarak getirir
function uyeleriOku() {
    global $dosya;
    if (!file_exists($dosya)) {
        return [];
    }
    $uyeler = json_decode(file_get_contents($dosya), true);
    if (!$uyeler) {
        return [];
    }
    return $uyeler;
}

// Uye dizisini JSON dosyasina yazar
function uyeleriKaydet($uyeler) {
    global $dosya;
    $json = json_encode($uyeler, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    file_put_contents($dosya, $json);
}

// Bitis tarihine kac gun kaldigini bulur (eksi cikarsa suresi dolmustur)
function kalanGun($bitis) {
    $bugun = strtotime(date("Y-m-d"));    // Bugunun gece 00:00'i (saniye cinsinden)
    $fark = strtotime($bitis) - $bugun;   // Bitis ile bugun arasindaki fark (saniye)
    return round($fark / 86400);          // 86400 saniye = 1 gun, gune cevir
}

// Uyenin durumunu bulur: aktif, yakin (7 gun kaldi) veya doldu
function durumBul($bitis) {
    $gun = kalanGun($bitis);
    if ($gun < 0) {          // Bitis gecmis
        return "doldu";
    }
    if ($gun <= 7) {         // 7 gun veya daha az kalmis
        return "yakin";
    }
    return "aktif";          // Daha cok var
}

// Paket 0 ise "Ozel" (elle bitis tarihi secilmis), degilse "3 Ay" gibi
function paketYazi($paket) {
    if ($paket == 0) {
        return "Özel";
    }
    return $paket . " Ay";
}

// Siralama icin durumun sirasi: aktif 1, bitmek uzere 2, suresi doldu 3
function durumSira($durum) {
    if ($durum == "aktif") {
        return 1;
    }
    if ($durum == "yakin") {
        return 2;
    }
    return 3;
}

// Durum kodunu ekranda gorunecek yaziya cevirir: "yakin" -> "Bitmek Uzere"
function durumYazi($durum) {
    if ($durum == "aktif") {
        return "Aktif";
    }
    if ($durum == "yakin") {
        return "Bitmek Üzere";
    }
    return "Süresi Doldu";
}

// 2026-11-25 -> 25.11.2026
function tarihYaz($tarih) {
    return date("d.m.Y", strtotime($tarih));   // Tarihi okuyup gun.ay.yil bicimine cevir
}

// Ad soyad sadece harf ve bosluktan olusmali
function adGecerliMi($ad) {
    // ^ ... $ : bastan sona, [...] : bu karakterlerden biri, + : en az bir tane, u : Turkce harf destegi
    return preg_match("/^[a-zA-ZçğıöşüÇĞİÖŞÜ ]+$/u", $ad);
}

// Telefon 0535 364 28 21 biciminde olmali
function telefonGecerliMi($telefon) {
    // 0 + 3 rakam + bosluk + 3 rakam + bosluk + 2 rakam + bosluk + 2 rakam
    return preg_match("/^0[0-9]{3} [0-9]{3} [0-9]{2} [0-9]{2}$/", $telefon);
}

function tarihGecerliMi($tarih) {
    $parca = explode("-", $tarih);   // "2026-12-07" -> ["2026", "12", "07"]
    if (count($parca) != 3) {        // 3 parca degilse gecersiz
        return false;
    }
    // checkdate(ay, gun, yil): 31 Subat gibi olmayan tarihlerde false doner
    return checkdate((int) $parca[1], (int) $parca[2], (int) $parca[0]);
}

// Ekrana guvenli yazi basmak icin kisa yol
function yaz($metin) {
    echo htmlspecialchars($metin);   // < > " gibi karakterleri zararsiz hale getirir, araya kod sizdirilamaz
}

// "Ahmet Yilmaz" -> "AY" (tablodaki yuvarlak avatar icin)
function basHarf($ad) {
    $parcalar = explode(" ", trim($ad));         // Ismi bosluklardan bol
    $harf = mb_substr($parcalar[0], 0, 1);       // Ilk kelimenin ilk harfi (mb_ = Turkce harflerde de dogru calisir)
    if (count($parcalar) > 1) {                  // Birden fazla kelime varsa
        $harf = $harf . mb_substr(end($parcalar), 0, 1);   // Son kelimenin ilk harfini de ekle
    }
    return mb_strtoupper($harf);                 // Buyuk harfe cevir
}

// Kalan gunu yaziya cevirir: "12 gun", "Bugun", "3 gun gecti"
function kalanYazi($bitis) {
    $gun = kalanGun($bitis);
    if ($gun == 0) {
        return "Bugün bitiyor";
    }
    if ($gun < 0) {
        return abs($gun) . " gün geçti";   // abs = eksi isaretini kaldirir (-3 -> 3)
    }
    return $gun . " gün";
}

// Ikonlar: internet gerektirmeyen SVG cizimleri, ikon("ev") seklinde kullanilir
function ikon($ad) {
    // Her ikonun adi ve SVG cizim kodu
    $ikonlar = [
        "ev"       => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/>',
        "ekle"     => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0"/><path d="M19 8v6M16 11h6"/>',
        "uyeler"   => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0"/><path d="M16 4a4 4 0 0 1 0 8M22 21a7 7 0 0 0-5-6.7"/>',
        "cikis"    => '<path d="M15 4h4v16h-4"/><path d="M10 17l-5-5 5-5M5 12h11"/>',
        "tema"     => '<path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z"/>',
        "onay"     => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        "saat"     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        "uyari"    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16.5v.5"/>',
        "kalem"    => '<path d="M4 20h4L19 9l-4-4L4 16z"/>',
        "cop"      => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        "ara"      => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        "takvim"   => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        "arti"     => '<path d="M12 5v14M5 12h14"/>',
        "kilit"    => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        "indir"    => '<path d="M12 4v11M7 10l5 5 5-5"/><path d="M4 20h16"/>',
    ];
    echo '<svg class="ikon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $ikonlar[$ad] . '</svg>';
}

// Sayfanin ust kismi (head + sol menu)
function ust($baslik, $sayfa) {
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $baslik; ?> | FitPanel</title>
    <link rel="stylesheet" href="style.css?v=10">
</head>
<body>
<div class="duzen">

    <!-- Sol menü -->
    <aside class="yan-menu">
        <a href="index.php" class="logo">FIT<span>PANEL</span></a>

        <nav class="menu-linkler">
            <small>MENÜ</small>
            <a href="index.php" class="<?php if ($sayfa == "anasayfa") echo "secili"; ?>"><?php ikon("ev"); ?> Ana Sayfa</a>
            <a href="uyeler.php" class="<?php if ($sayfa == "uyeler") echo "secili"; ?>"><?php ikon("uyeler"); ?> Üyeler</a>
            <a href="uye-ekle.php" class="<?php if ($sayfa == "ekle") echo "secili"; ?>"><?php ikon("ekle"); ?> Üye Ekle</a>
            <small class="menu-ara-baslik">AYARLAR</small>
            <a href="sifre-degistir.php" class="<?php if ($sayfa == "sifre") echo "secili"; ?>"><?php ikon("kilit"); ?> Şifre Değiştir</a>
        </nav>

        <div class="yan-alt">
            <button id="temaBtn" class="tema-btn"><?php ikon("tema"); ?> Tema Değiştir</button>
            <div class="admin-kart">
                <div class="avatar"><?php echo basHarf($_SESSION["admin"]); ?></div>
                <div class="admin-bilgi">
                    <b><?php yaz($_SESSION["admin"]); ?></b>
                    <small>Yönetici</small>
                </div>
                <!-- Çıkış formla (POST) yapılıyor, link ile değil -->
                <form method="post" action="cikis.php">
                    <?php csrfAlani(); ?>
                    <button class="cikis" title="Çıkış yap"><?php ikon("cikis"); ?></button>
                </form>
            </div>
        </div>
    </aside>

    <main class="icerik">
<?php
}

// Sayfanin alt kismi: ust() fonksiyonunda acilan etiketleri kapatir ve app.js'i dahil eder
function alt() {
?>
    </main>
</div>
<script src="app.js?v=10"></script>
</body>
</html>
<?php
}