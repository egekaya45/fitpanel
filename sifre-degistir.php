<?php
include "ortak.php";   // Ortak fonksiyonlari (adminOku, adminKaydet, csrf, menu) dahil eder
girisKontrol();        // Giris yapilmamissa giris.php sayfasina yonlendirir

$mesaj = ""; 
$hata = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    csrfKontrol();   // Formdaki gizli guvenlik anahtari dogru mu? Degilse islem durur

    // Formdaki 3 alani guvenli sekilde al
    $mevcut = postAl("mevcut");
    $yeni = postAl("yeni");
    $tekrar = postAl("tekrar");

    $admin = adminOku();   // data/admin.json dosyasindan kullanici adi ve sifre hash'ini oku

    // Kontroller sirayla yapilir, ilk hatada durulur ve o hata mesaji gosterilir
    if ($mevcut == "" || $yeni == "" || $tekrar == "") {          // Bos alan var mi?
        $hata = "Lütfen tüm alanları doldur.";
    } elseif (!password_verify($mevcut, $admin["sifre"])) {       // Mevcut sifre, kayitli hash ile eslesiyor mu?
        $hata = "Mevcut şifre yanlış.";
    } elseif (strlen($yeni) < 3) {                                // Yeni sifre en az 3 karakter mi?
        $hata = "Yeni şifre en az 3 karakter olmalı.";
    } elseif ($yeni != $tekrar) {                                 // Iki yeni sifre ayni mi?
        $hata = "Yeni şifreler birbiriyle aynı değil.";
    } elseif ($yeni == $mevcut) {                                 // Yeni sifre eskisiyle ayni olmasin
        $hata = "Yeni şifre eskisiyle aynı olamaz.";
    } else {

        $admin["sifre"] = password_hash($yeni, PASSWORD_DEFAULT);
        adminKaydet($admin);    // Guncel bilgileri data/admin.json dosyasina yaz
        $mesaj = "Şifren değiştirildi. Bir sonraki girişte yeni şifreni kullan.";
    }
}

ust("Şifre Değiştir", "sifre");   // Sayfanin ust kismi; menude "Sifre Degistir" secili olur
?>

<div class="sayfa-baslik">
    <div>
        <h1>Şifre Değiştir</h1>
        <p class="aciklama">Yönetici hesabının giriş şifresini güncelle.</p>
    </div>
</div>

<?php if ($mesaj != "") { ?>
    <div class="bildirim basarili"><?php ikon("onay"); ?> <?php echo $mesaj; ?></div>
<?php } ?>
<?php if ($hata != "") { ?>
    <div class="bildirim hatali"><?php ikon("uyari"); ?> <?php echo $hata; ?></div>
<?php } ?>

<div class="form-duzen">
    <div class="kutu">
        <div class="kutu-baslik">
            <h2>Yeni Şifre</h2>
        </div>

        <form method="post">
            <?php csrfAlani(); ?>
            <label>Mevcut Şifre
                <input type="password" name="mevcut" required>
            </label>

            <div class="yan-yana">
                <label>Yeni Şifre
                    <input type="password" name="yeni" minlength="3" required>
                </label>

                <label>Yeni Şifre (Tekrar)
                    <input type="password" name="tekrar" minlength="3" required>
                </label>
            </div>

            <div class="form-butonlar">
                <button type="submit" class="buton"><?php ikon("kilit"); ?> Şifreyi Değiştir</button>
                <a href="index.php" class="buton ikincil">İptal</a>
            </div>
        </form>
    </div>

    <!-- Sağ taraf: bilgi -->
    <div class="kutu ozet-kutu">
        <div class="ozet-ikon"><?php ikon("kilit"); ?></div>
        <strong class="ozet-ad">Şifren güvende</strong>
        <p class="soluk">Şifre dosyada açık yazılmaz. <b>password_hash</b> ile şifrelenip <b>data/admin.json</b> içinde saklanır.</p>
    </div>
</div>

<?php alt(); ?>