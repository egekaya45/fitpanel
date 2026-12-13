<?php
include "ortak.php";  // Ortak fonksiyonlari dahil et (session_start ve csrfKontrol burada)

// Cikis sadece menudeki formdan (POST) yapilabilir
// Biri adres cubuguna cikis.php yazarsa (GET) cikis yapilmaz, ana sayfaya donulur
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: index.php");
    exit;
}

// Formdaki gizli guvenlik anahtari dogru mu? Degilse islem durur
// Boylece baska bir site, kullaniciyi habersizce cikis yaptiramaz
csrfKontrol();

// Oturumu tamamen kapat
// 1) Oturumdaki bilgileri temizle (admin bilgisi silinir)
// 2) Tarayicidaki oturum cerezini sil (suresi gecmise ayarlanir)
// 3) Sunucudaki oturumu bitir
$_SESSION = [];
setcookie(session_name(), "", time() - 3600, "/");
session_destroy();

// Giris sayfasina gonder
header("Location: giris.php");
exit;