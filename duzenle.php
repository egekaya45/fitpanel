<?php
// Ortak fonksiyonlari dahil et, giris yapilmamissa giris sayfasina gonder
include "ortak.php";
girisKontrol();

// Tum uyeleri JSON dosyasindan oku
$uyeler = uyeleriOku();

// Hata mesaji (bos ise ekranda gosterilmez)
$hata = "";


// "Kaydet" butonuna basildiysa
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Formdaki gizli guvenlik anahtari dogru mu? Degilse islem durur
    csrfKontrol();

    // Formdan gelen bilgiler
    // (int) = metni sayiya cevirir, trim = bastaki/sondaki bosluklari siler
    $id = postAl("id");
    $ad = trim(postAl("ad"));
    $telefon = trim(postAl("telefon"));
    $paket = (int) postAl("paket");
    $baslangic = postAl("baslangic");
    $bitis = postAl("bitis");
    $uzat = (int) postAl("uzat");

    $varMi = false;
    foreach ($uyeler as $uye) {
        if ($uye["id"] == $id) {
            $varMi = true;
        }
    }

    // Kontroller sirayla yapilir, ilk hatada durulur ve o mesaj gosterilir
    // 1) Uye yoksa listeye donuyor
    // 2) Bos alan var mi?
    // 3) Paket ve uzatma listedeki degerlerden biri mi?
    // 4) Tarihler gercek tarih mi?
    // 5) Bitis baslangictan sonra mi?
    // 6) Ad sadece harf mi ve telefon dogru bicimde mi diye kontrol eder
    if (!$varMi) {
        header("Location: uyeler.php?bulunamadi=1");
        exit;
    } elseif ($ad == "" || $telefon == "" || $baslangic == "" || $bitis == "") {
        $hata = "Lütfen tüm alanları doldur.";
    } elseif (!in_array($paket, [0, 1, 3, 6, 12]) || !in_array($uzat, [0, 1, 3, 6, 12])) {
        $hata = "Geçersiz paket seçildi.";
    } elseif (!tarihGecerliMi($baslangic) || !tarihGecerliMi($bitis)) {
        $hata = "Tarihlerden biri geçersiz.";
    } elseif ($bitis <= $baslangic) {
        $hata = "Bitiş tarihi başlangıçtan sonra olmalı.";
    } elseif (!adGecerliMi($ad)) {
        $hata = "Ad soyad sadece harflerden oluşmalı.";
    } elseif (!telefonGecerliMi($telefon)) {
        $hata = "Telefon 0535 364 28 21 biçiminde olmalı.";
    } else {

        // Tum kontroller gecti

        // Uzatma secildiyse yeni bitis tarihini hesapla
        // Suresi dolmussa bugunden, dolmamissa mevcut bitis tarihinden itibaren eklenir
        // Paket de secilen uzatma suresi olur
        if ($uzat > 0) {
            $nereden = $bitis;
            if (durumBul($bitis) == "doldu") {
                $nereden = date("Y-m-d");
            }
            $bitis = date("Y-m-d", strtotime($nereden . " +" . $uzat . " month"));
            $paket = $uzat;
        }

        // id'si eslesen uyenin bilgilerini yenileriyle degistir
        // $i = uyenin dizideki sirasi
        foreach ($uyeler as $i => $uye) {
            if ($uye["id"] == $id) {
                $uyeler[$i]["ad"] = $ad;
                $uyeler[$i]["telefon"] = $telefon;
                $uyeler[$i]["paket"] = $paket;
                $uyeler[$i]["baslangic"] = $baslangic;
                $uyeler[$i]["bitis"] = $bitis;
            }
        }

        // Guncel listeyi JSON dosyasina yaz, mesajla birlikte listeye don
        uyeleriKaydet($uyeler);
        header("Location: uyeler.php?guncellendi=1");
        exit;
    }
}

// Duzenlenecek uyeyi buluyor
// Sayfa ilk acildiginda id adres cubugundan gelir (duzenle.php?id=a2)
// Formda hata olursa id formdan gelir
$id = "";
if (isset($_GET["id"]) && is_string($_GET["id"])) {
    $id = $_GET["id"];
}
if (isset($_POST["id"])) {
    $id = postAl("id");
}

// id'si eslesen uyeyi $secilen degiskenine al
$secilen = null;
foreach ($uyeler as $uye) {
    if ($uye["id"] == $id) {
        $secilen = $uye;
    }
}

// Uye yoksa listeye geri don ve mesaj goster
if ($secilen == null) {
    header("Location: uyeler.php?bulunamadi=1");
    exit;
}

// Sagdaki ozet kutusundaki rozet icin uyenin durumu
$durum = durumBul($secilen["bitis"]);

// Sayfanin ust kismi; menude "Uyeler" secili olur
ust("Üye Düzenle", "uyeler");
?>

<div class="sayfa-baslik">
    <div>
        <h1>Üye Düzenle</h1>
        <p class="aciklama">Bilgileri güncelle veya üyeliği uzat.</p>
    </div>
</div>

<?php if ($hata != "") { ?>
    <div class="bildirim hatali"><?php ikon("uyari"); ?> <?php echo $hata; ?></div>
<?php } ?>

<div class="form-duzen">
    <div class="kutu">
        <div class="kutu-baslik">
            <h2>Üye Bilgileri</h2>
        </div>

        <form method="post">
            <?php csrfAlani(); ?>
            <input type="hidden" name="id" value="<?php yaz($secilen["id"]); ?>">

            <div class="yan-yana">
                <label>Ad Soyad
                    <input type="text" name="ad" value="<?php yaz($secilen["ad"]); ?>" pattern="[a-zA-ZçğıöşüÇĞİÖŞÜ ]+" title="Sadece harf girilebilir" required>
                </label>

                <label>Telefon
                    <input type="tel" name="telefon" value="<?php yaz($secilen["telefon"]); ?>" placeholder="0535 364 28 21" pattern="0[0-9]{3} [0-9]{3} [0-9]{2} [0-9]{2}" title="Örn. 0535 364 28 21" maxlength="14" inputmode="numeric" required>
                </label>
            </div>

            <div class="yan-yana">
                <label>Başlangıç Tarihi
                    <input type="date" name="baslangic" value="<?php echo $secilen["baslangic"]; ?>" required>
                </label>

                <label>Bitiş Tarihi
                    <input type="date" name="bitis" value="<?php echo $secilen["bitis"]; ?>" required>
                </label>
            </div>

            <div class="yan-yana">
                <label>Paket
                    <select name="paket">
                        <?php foreach ([1, 3, 6, 12, 0] as $ay) { ?>
                            <option value="<?php echo $ay; ?>" <?php if ($secilen["paket"] == $ay) echo "selected"; ?>>
                                <?php if ($ay == 0) { echo "Özel Tarih"; } else { echo $ay . " Ay"; } ?>
                            </option>
                        <?php } ?>
                    </select>
                </label>

                <label>Üyeliği Uzat
                    <select name="uzat">
                        <option value="0">Uzatma yok</option>
                        <option value="1">+1 Ay</option>
                        <option value="3">+3 Ay</option>
                        <option value="6">+6 Ay</option>
                        <option value="12">+12 Ay</option>
                    </select>
                </label>
            </div>

            <div class="form-butonlar">
                <button type="submit" class="buton"><?php ikon("onay"); ?> Kaydet</button>
                <a href="uyeler.php" class="buton ikincil">İptal</a>
            </div>
        </form>
    </div>

    <!-- Sag taraf: uye ozeti -->
    <div class="kutu ozet-kutu">
        <div class="avatar buyuk-avatar"><?php echo basHarf($secilen["ad"]); ?></div>
        <strong class="ozet-ad"><?php yaz($secilen["ad"]); ?></strong>
        <span class="rozet <?php echo $durum; ?>"><?php echo durumYazi($durum); ?></span>

        <div class="ozet-satirlar">
            <div><span>Telefon</span><b><?php yaz($secilen["telefon"]); ?></b></div>
            <div><span>Paket</span><b><?php echo paketYazi($secilen["paket"]); ?></b></div>
            <div><span>Bitiş</span><b><?php echo tarihYaz($secilen["bitis"]); ?></b></div>
            <div><span>Kalan</span><b><?php echo kalanYazi($secilen["bitis"]); ?></b></div>
        </div>
    </div>
</div>

<?php alt(); ?>