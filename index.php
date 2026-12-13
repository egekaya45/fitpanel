<?php
include "ortak.php";   // Ortak fonksiyonlari bu sayfaya dahil eder
girisKontrol();        // Admin giris yapmamissa giris.php sayfasina yonlendirir

$uyeler = uyeleriOku();     // data/uyeler.json dosyasindaki tum uyeleri dizi olarak alir
$toplam = count($uyeler);

$aktif = 0;
$yakin = 0;
$doldu = 0;
$yaklasanlar = [];

// Tum uyeleri tek tek gez, her birinin durumuna gore ilgili sayaci 1 artir
foreach ($uyeler as $uye) {
    $durum = durumBul($uye["bitis"]);   // Bitis tarihine gore "aktif", "yakin" veya "doldu" doner
    if ($durum == "aktif") {
        $aktif++;
    } elseif ($durum == "yakin") {
        $yakin++;
        $yaklasanlar[] = $uye;
    } else {
        $doldu++;
    }
}


$aktifYuzde = 0;
$yakinYuzde = 0;
$dolduYuzde = 0;
if ($toplam > 0) {
    $aktifYuzde = round($aktif / $toplam * 100);
    $yakinYuzde = round($yakin / $toplam * 100);
    $dolduYuzde = 100 - $aktifYuzde - $yakinYuzde;
}

$sonEklenenler = array_slice(array_reverse($uyeler), 0, 5);

ust("Ana Sayfa", "anasayfa");
?>

<!-- Sayfa basligi: giris yapan adminin adi ve bugunun tarihi -->
<div class="sayfa-baslik">
    <div>
        <h1>Hoş geldin, <?php yaz($_SESSION["admin"]); ?></h1>   <!-- Oturumdaki admin adini guvenli sekilde yazar -->
        <p class="aciklama">Salonun bugünkü durumu · <?php echo date("d.m.Y"); ?></p>   <!-- Bugunun tarihi -->
    </div>
    <a href="uye-ekle.php" class="buton"><?php ikon("arti"); ?> Yeni Üye</a>   <!-- Uye ekleme sayfasina gider -->
</div>


<div class="kartlar">
    <div class="kart">
        <div class="kart-ikon vurgu"><?php ikon("uyeler"); ?></div>
        <div>
            <span>Toplam Üye</span>
            <strong><?php echo $toplam; ?></strong>
        </div>
    </div>
    <div class="kart">
        <div class="kart-ikon yesil"><?php ikon("onay"); ?></div>
        <div>
            <span>Aktif</span>
            <strong><?php echo $aktif; ?></strong>
        </div>
    </div>
    <div class="kart">
        <div class="kart-ikon turuncu"><?php ikon("saat"); ?></div>
        <div>
            <span>Bitmek Üzere</span>
            <strong><?php echo $yakin; ?></strong>
        </div>
    </div>
    <div class="kart">
        <div class="kart-ikon kirmizi"><?php ikon("uyari"); ?></div>
        <div>
            <span>Süresi Doldu</span>
            <strong><?php echo $doldu; ?></strong>
        </div>
    </div>
</div>

<!-- Uyelik dagilimi: renkli cubuk, her rengin genisligi yuzdesi kadar -->
<div class="kutu">
    <div class="kutu-baslik">
        <h2>Üyelik Dağılımı</h2>
        <small><?php echo $toplam; ?> üye</small>
    </div>
    <div class="dagilim">
        <?php if ($aktifYuzde > 0) { ?><div class="yesil" style="width: <?php echo $aktifYuzde; ?>%"></div><?php } ?>
        <?php if ($yakinYuzde > 0) { ?><div class="turuncu" style="width: <?php echo $yakinYuzde; ?>%"></div><?php } ?>
        <?php if ($dolduYuzde > 0) { ?><div class="kirmizi" style="width: <?php echo $dolduYuzde; ?>%"></div><?php } ?>
    </div>
    <div class="dagilim-aciklama">
        <span><i class="nokta yesil"></i> Aktif %<?php echo $aktifYuzde; ?></span>
        <span><i class="nokta turuncu"></i> Bitmek Üzere %<?php echo $yakinYuzde; ?></span>
        <span><i class="nokta kirmizi"></i> Süresi Doldu %<?php echo $dolduYuzde; ?></span>
    </div>
</div>


<div class="iki-sutun">
    <!-- Bu hafta bitecekler: $yaklasanlar dizisindeki uyeler -->
    <div class="kutu">
        <div class="kutu-baslik">
            <h2>Bu Hafta Bitecekler</h2>
            <span class="rozet yakin"><?php echo $yakin; ?></span>   <!-- Kac kisi oldugu -->
        </div>

        <?php if (count($yaklasanlar) == 0) { ?>

            <p class="bos">Bu hafta biten üyelik yok.</p>
        <?php } else { ?>
            <ul class="liste">
                <?php foreach ($yaklasanlar as $uye) { ?>   <!-- Her uye icin bir satir -->
                    <li>
                        <div class="uye-hucre">
                            <div class="avatar kucuk-avatar"><?php echo basHarf($uye["ad"]); ?></div>
                            <div>
                                <b><?php yaz($uye["ad"]); ?></b>
                                <small><?php yaz($uye["telefon"]); ?></small>
                            </div>
                        </div>
                        <a href="duzenle.php?id=<?php echo $uye["id"]; ?>" class="rozet yakin"><?php echo kalanYazi($uye["bitis"]); ?></a>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>
    </div>


    <div class="kutu">
        <div class="kutu-baslik">
            <h2>Son Eklenen Üyeler</h2>
            <a href="uyeler.php" class="link">Tümünü gör →</a>
        </div>

        <?php if (count($sonEklenenler) == 0) { ?>
            <!-- Hic uye yoksa mesaj goster -->
            <p class="bos">Henüz üye yok.</p>
        <?php } else { ?>
            <ul class="liste">
                <?php foreach ($sonEklenenler as $uye) {
                    $durum = durumBul($uye["bitis"]);
                    ?>
                    <li>
                        <div class="uye-hucre">
                            <div class="avatar kucuk-avatar"><?php echo basHarf($uye["ad"]); ?></div>
                            <div>
                                <b><?php yaz($uye["ad"]); ?></b>
                                <small><?php echo paketYazi($uye["paket"]); ?> paket</small>
                            </div>
                        </div>
                        <span class="rozet <?php echo $durum; ?>"><?php echo durumYazi($durum); ?></span>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>
    </div>
</div>

<?php alt(); ?>