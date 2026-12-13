<?php
include "ortak.php";    // Ortak fonksiyonlari dahil et (session_start, adminOku, csrf, postAl)
// Bu sayfada girisKontrol() yok, cunku giris yapmamis kisinin acabildigi tek sayfa burasi

// Zaten giris yapilmissa ana sayfaya git
if (isset($_SESSION["admin"])) {
    header("Location: index.php");
    exit;
}

$hata = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $kullanici = trim(postAl("kullanici"));
    $sifre = postAl("sifre");

    $admin = adminOku();

    // Giriş yaparken;
    // 1) Formdaki gizli guvenlik anahtari dogru mu?
    // 2) Bos alan var mi?
    // 3) Kullanici adi ayni mi ve sifre hash ile eslesiyor mu kontrol eder. (password_verify)
    // 4) Hicbiri degilse bilgiler yanlis
    if (!csrfGecerli()) {
        $hata = "Sayfanın süresi dolmuş, tekrar dene.";
    } elseif ($kullanici == "" || $sifre == "") {
        $hata = "Kullanıcı adı ve şifreyi gir.";
    } elseif ($kullanici === $admin["kullanici"] && password_verify($sifre, $admin["sifre"])) {

        // Giris basarili
        // Oturum kimligini yenile, admin bilgisini oturuma yaz, ana sayfaya gonder
        session_regenerate_id(true);
        $_SESSION["admin"] = $kullanici;
        header("Location: index.php");
        exit;

    } else {
        // Hangisinin yanlis oldugu guvenlik icin soylenmez
        $hata = "Kullanıcı adı veya şifre yanlış.";
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş | FitPanel</title>
    <link rel="stylesheet" href="style.css?v=10">
</head>
<body>
    <div class="giris-sayfa">

        <!-- Sol taraf: tanıtım -->
        <div class="giris-tanitim">
            <div class="logo">FIT<span>PANEL</span></div>
            <h1>Spor salonunu<br><span>tek ekrandan</span> yönet.</h1>
            <p>Üyeleri ekle, üyeliği bitenleri anında gör, tek tıkla uzat.</p>
            <ul>
                <li>✓ Üye kaydı ve düzenleme</li>
                <li>✓ Otomatik bitiş tarihi hesaplama</li>
                <li>✓ Süresi dolan üyeleri renkli takip</li>
            </ul>
        </div>

        <!-- Sağ taraf: giriş formu -->
        <div class="kutu giris-kutu">
            <h2>Yönetici Girişi</h2>
            <p class="aciklama">Devam etmek için giriş yap.</p>

            <?php if ($hata != "") { ?>
                <div class="bildirim hatali">✕ <?php echo $hata; ?></div>
            <?php } ?>

            <form method="post">
                <?php csrfAlani(); ?>
                <label>Kullanıcı Adı
                    <input type="text" name="kullanici" id="kullanici" placeholder="admin" required>
                </label>

                <label>Şifre
                    <input type="password" name="sifre" placeholder="•••" required>
                </label>

                <label class="hatirla">
                    <input type="checkbox" id="hatirla">
                    <span>Kullanıcı adımı hatırla</span>
                </label>

                <button type="submit" class="buton tam">Giriş Yap →</button>
            </form>
        </div>

    </div>
    <script src="app.js?v=10"></script>
</body>
</html>