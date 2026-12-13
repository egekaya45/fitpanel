<?php
include "ortak.php";   // Ortak fonksiyonlari (uyeleriOku, uyeleriKaydet, durumBul, menu) dahil eder
girisKontrol();        // Giris yapilmamissa giris.php sayfasina yonlendirir


// Sil butonuna basildiysa (silme formu POST ile gonderilir)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    csrfKontrol();   // Formdaki gizli guvenlik anahtari dogru mu diye kontrol eder, degilse islem durur

    $id = postAl("id");        // Silinecek uyenin id'si (formdaki gizli alandan gelir)
    $uyeler = uyeleriOku();    // Tum uyeleri JSON dosyasindan oku
    $bulundu = false;          // Bu id'ye sahip uye var mi?

    // Uyeleri tek tek gez, id'si eslesen uyeyi diziden cikar
    foreach ($uyeler as $i => $uye) {   // $i = uyenin dizideki sirasi
        if ($uye["id"] == $id) {
            unset($uyeler[$i]);         // unset = diziden siler
            $bulundu = true;
        }
    }

    // Uye yoksa (onceden silinmis olabilir) hicbir sey degistirme
    if (!$bulundu) {
        header("Location: uyeler.php?bulunamadi=1");   // Listeye don, "bulunamadi" mesaji gosterilsin
        exit;
    }

    // array_values = silmeden sonra olusan bosluklari kapatir, siralari 0,1,2... diye yeniden duzenler
    uyeleriKaydet(array_values($uyeler));
    header("Location: uyeler.php?silindi=1");
    exit;
}

$uyeler = array_reverse(uyeleriOku());  
$toplamUye = count($uyeler);

// Isimle arama
$ara = "";
if (isset($_GET["ara"]) && is_string($_GET["ara"])) {
    $ara = trim($_GET["ara"]);
}
if ($ara != "") {
    $sonuc = [];
    foreach ($uyeler as $uye) {

        if (mb_stripos($uye["ad"], $ara) !== false) {
            $sonuc[] = $uye;
        }
    }
    $uyeler = $sonuc;   // Listede sadece aramaya uyanlar kalsin
}

ust("Üyeler", "uyeler");   // Sayfanin ust kismi; menude "Uyeler" secili olur
?>

<div class="sayfa-baslik">
    <div>
        <h1>Üyeler</h1>
        <!-- Görünen sayı filtreye göre app.js tarafından güncellenir -->
        <p class="aciklama"><span id="gorunenSayi"><?php echo count($uyeler); ?></span> / <?php echo $toplamUye; ?> üye gösteriliyor</p>
    </div>
    <div class="baslik-butonlar">
        <a href="disa-aktar.php" class="buton ikincil"><?php ikon("indir"); ?> Excel'e Aktar</a>
        <a href="uye-ekle.php" class="buton"><?php ikon("arti"); ?> Yeni Üye</a>
    </div>
</div>

<?php if (isset($_GET["guncellendi"])) { ?>
    <div class="bildirim basarili"><?php ikon("onay"); ?> Üye bilgileri güncellendi.</div>
<?php } ?>
<?php if (isset($_GET["silindi"])) { ?>
    <div class="bildirim basarili"><?php ikon("onay"); ?> Üye silindi.</div>
<?php } ?>
<?php if (isset($_GET["bulunamadi"])) { ?>
    <div class="bildirim hatali"><?php ikon("uyari"); ?> Üye bulunamadı, silinmiş olabilir.</div>
<?php } ?>

<div class="kutu tablo-kutu">
    <div class="arac-cubugu">
        <form method="get" class="arama">
            <?php ikon("ara"); ?>
            <input type="text" name="ara" placeholder="İsimle ara..." value="<?php yaz($ara); ?>">
            <?php if ($ara != "") { ?>
                <a href="uyeler.php" class="temizle">Temizle</a>
            <?php } ?>
        </form>

        <!-- Secilen filtre localStorage'a kaydedilir (app.js) -->
        <div class="filtre">
            <button data-durum="hepsi">Tümü</button>
            <button data-durum="aktif">Aktif</button>
            <button data-durum="yakin">Bitmek Üzere</button>
            <button data-durum="doldu">Süresi Doldu</button>
        </div>
    </div>

    <?php if (count($uyeler) == 0) { ?>
        <p class="bos">Üye bulunamadı.</p>
    <?php } else { ?>
        <table>
            <thead>
                <tr>
                    <!-- Başlığa tıklayınca sıralanır (app.js) -->
                    <th data-sirala="ad">Üye</th>
                    <th data-sirala="paket">Paket</th>
                    <th data-sirala="baslangic">Başlangıç</th>
                    <th data-sirala="bitis">Bitiş</th>
                    <th data-sirala="kalan">Kalan</th>
                    <th data-sirala="durumsira">Durum</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($uyeler as $uye) {
                    $durum = durumBul($uye["bitis"]); ?>
                    <tr data-durum="<?php echo $durum; ?>"
                        data-ad="<?php yaz($uye["ad"]); ?>"
                        data-paket="<?php echo $uye["paket"]; ?>"
                        data-baslangic="<?php echo date("Ymd", strtotime($uye["baslangic"])); ?>"
                        data-bitis="<?php echo date("Ymd", strtotime($uye["bitis"])); ?>"
                        data-kalan="<?php echo kalanGun($uye["bitis"]); ?>"
                        data-durumsira="<?php echo durumSira($durum); ?>">
                        <td>
                            <div class="uye-hucre">
                                <div class="avatar kucuk-avatar"><?php echo basHarf($uye["ad"]); ?></div>
                                <div>
                                    <b><?php yaz($uye["ad"]); ?></b>
                                    <small><?php yaz($uye["telefon"]); ?></small>
                                </div>
                            </div>
                        </td>
                        <td><span class="paket"><?php echo paketYazi($uye["paket"]); ?></span></td>
                        <td><?php echo tarihYaz($uye["baslangic"]); ?></td>
                        <td><?php echo tarihYaz($uye["bitis"]); ?></td>
                        <td class="soluk"><?php echo kalanYazi($uye["bitis"]); ?></td>
                        <td><span class="rozet <?php echo $durum; ?>"><?php echo durumYazi($durum); ?></span></td>
                        <td>
                            <div class="islemler">
                                <a href="duzenle.php?id=<?php echo $uye["id"]; ?>" class="ikon-buton" title="Düzenle"><?php ikon("kalem"); ?></a>
                                <form method="post" onsubmit="return confirm('Bu üye silinsin mi?')">
                                    <?php csrfAlani(); ?>
                                    <input type="hidden" name="id" value="<?php echo $uye["id"]; ?>">
                                    <button class="ikon-buton sil" title="Sil"><?php ikon("cop"); ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
        <p class="bos gizli" id="filtreBos">Bu filtrede üye yok.</p>
    <?php } ?>
</div>

<?php alt(); ?>