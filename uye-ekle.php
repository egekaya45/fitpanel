<?php
include "ortak.php";
girisKontrol();        // Giris yapilmamissa giris.php sayfasina yonlendirir

$mesaj = ""; 
$hata = "";
$ad = "";
$telefon = "";


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    csrfKontrol();   // Formdaki gizli guvenlik anahtari dogru mu? Degilse islem durur

    // Formdaki alanlari guvenli sekilde al
    $ad = trim(postAl("ad"));               // trim = bastaki ve sondaki bosluklari siler
    $telefon = trim(postAl("telefon"));
    $baslangic = postAl("baslangic");
    $paket = (int) postAl("paket");         // (int) = metni sayiya cevirir ("3" -> 3)
    $bitis = postAl("bitis");

    // Kontroller sirayla yapilir, ilk hatada durulur ve o mesaj gosterilir
    if ($ad == "" || $telefon == "" || $baslangic == "") {          // Bos alan var mi?
        $hata = "Lütfen tüm alanları doldur.";
    } elseif (!in_array($paket, [0, 1, 3, 6, 12])) {             // Paket listedeki degerlerden biri mi?
        $hata = "Geçersiz paket seçildi.";
    } elseif (!tarihGecerliMi($baslangic)) {                     // Baslangic gercek bir tarih mi?
        $hata = "Başlangıç tarihi geçersiz.";
    } elseif ($paket == 0 && !tarihGecerliMi($bitis)) {          // Ozel Tarih secildiyse bitis gecerli mi?
        $hata = "Özel tarih için geçerli bir bitiş tarihi seç.";
    } elseif (!adGecerliMi($ad)) {                               // Ad sadece harf ve bosluk mu?
        $hata = "Ad soyad sadece harflerden oluşmalı.";
    } elseif (!telefonGecerliMi($telefon)) {                     // Telefon 0535 364 28 21 biciminde mi?
        $hata = "Telefon 0535 364 28 21 biçiminde olmalı.";
    } elseif ($paket == 0 && $bitis <= $baslangic) {             // Ozel tarihte bitis baslangictan sonra mi?
        $hata = "Özel tarihte bitiş, başlangıçtan sonra olmalı.";
    } else {
        // Tum kontroller gecti
        if ($paket > 0) {
            // Ornek: "2026-12-13 +3 month" -> 2027-03-13
            $bitis = date("Y-m-d", strtotime($baslangic . " +" . $paket . " month"));
        }

        $uyeler = uyeleriOku();   // Mevcut uyeleri JSON dosyasindan oku
        // Yeni uyeyi dizinin sonuna ekle
        $uyeler[] = [
            "id" => uniqid(),            // Her uyeye otomatik ve benzersiz bir kimlik
            "ad" => $ad,
            "telefon" => $telefon,
            "paket" => $paket,
            "baslangic" => $baslangic,
            "bitis" => $bitis
        ];
        uyeleriKaydet($uyeler);   // Guncel listeyi data/uyeler.json dosyasina geri yaz

        $mesaj = $ad . " eklendi. Üyelik bitişi: " . tarihYaz($bitis);   // Ornek: "Ali Veli eklendi. Uyelik bitisi: 13.03.2027"

        // Kayit basariliysa formu bosalt
        $ad = "";
        $telefon = "";
    }
}

ust("Üye Ekle", "ekle");   // Sayfanin ust kismi; menude "Uye Ekle" secili olur
?>

<div class="sayfa-baslik">
    <div>
        <h1>Yeni Üye</h1>
        <p class="aciklama">Bitiş tarihi pakete göre hesaplanır, istersen elle değiştirebilirsin.</p>
    </div>
</div>

<?php if ($mesaj != "") { ?>
    <div class="bildirim basarili"><?php ikon("onay"); ?> <?php yaz($mesaj); ?> <a href="uyeler.php" class="link">Listeye git →</a></div>
<?php } ?>
<?php if ($hata != "") { ?>
    <div class="bildirim hatali"><?php ikon("uyari"); ?> <?php echo $hata; ?></div>
<?php } ?>

<div class="form-duzen">
    <div class="kutu">
        <div class="kutu-baslik">
            <h2>Üye Bilgileri</h2>
        </div>

        <form method="post" id="ekleForm">
            <?php csrfAlani(); ?>
            <div class="yan-yana">
                <label>Ad Soyad
                    <input type="text" name="ad" value="<?php yaz($ad); ?>" placeholder="Örn. Ahmet Yılmaz" pattern="[a-zA-ZçğıöşüÇĞİÖŞÜ ]+" title="Sadece harf girilebilir" required>
                </label>

                <label>Telefon
                    <input type="tel" name="telefon" value="<?php yaz($telefon); ?>" placeholder="0535 364 28 21" pattern="0[0-9]{3} [0-9]{3} [0-9]{2} [0-9]{2}" title="Örn. 0535 364 28 21" maxlength="14" inputmode="numeric" required>
                </label>
            </div>

            <div class="yan-yana">
                <label>Başlangıç Tarihi
                    <input type="date" name="baslangic" id="baslangic" value="<?php echo date("Y-m-d"); ?>" required>
                </label>

                <label>Paket
                    <select name="paket" id="paket">
                        <option value="1">1 Ay</option>
                        <option value="3">3 Ay</option>
                        <option value="6">6 Ay</option>
                        <option value="12">12 Ay</option>
                        <option value="0">Özel Tarih</option>
                    </select>
                </label>
            </div>

            <div class="form-butonlar">
                <button type="submit" class="buton"><?php ikon("arti"); ?> Üyeyi Kaydet</button>
                <a href="uyeler.php" class="buton ikincil">İptal</a>
            </div>
        </form>
    </div>

    <!-- Sağ taraf: bitiş tarihi önizleme (app.js hesaplıyor) -->
    <div class="kutu ozet-kutu">
        <div class="ozet-ikon"><?php ikon("takvim"); ?></div>
        <small>Üyelik bitiş tarihi</small>
        <!-- form="ekleForm": kutu formun dışında olsa da formla birlikte gönderilir -->
        <input type="date" name="bitis" id="bitis" class="ozet-tarih" form="ekleForm" required>
        <p class="soluk">Paketten otomatik hesaplanır. Farklı bir tarih seçersen paket <b>Özel Tarih</b> olur.</p>
    </div>
</div>

<?php alt(); ?>