<?php
include "ortak.php";
girisKontrol();

// Üye listesini Excel dosyası olarak indirir.
// Excel, HTML tabloyu acabildigi icin listeyi tablo olarak yazıyoruz;
// böylece başlıklar kalın ve renkli olabiliyor.

$uyeler = uyeleriOku();
$dosyaAdi = "uyeler-" . date("Y-m-d") . ".xls";

// Tarayıcıya "bu bir Excel dosyası, indir" diyoruz
header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=" . $dosyaAdi);



// Durumlara göre yazı rengi
$renkler = [
    "aktif" => "#1a9c63",
    "yakin" => "#d97a00",
    "doldu" => "#d6283e"
];

echo "\xEF\xBB\xBF"; // Türkçe karakterler için
?>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        th {
            font-weight: bold;
            background: #c6ff3d;
            border: 1px solid #999999;
            padding: 6px;
            text-align: left;
        }
        td {
            border: 1px solid #cccccc;
            padding: 5px;
        }
        .yazi {
            mso-number-format: "\@";   /* Excel telefonu sayıya çevirmesin */
        }
    </style>
</head>
<body>
    <table>
        <tr>
            <th style="width: 180px">Ad Soyad</th>
            <th style="width: 130px">Telefon</th>
            <th style="width: 70px">Paket</th>
            <th style="width: 100px">Başlangıç</th>
            <th style="width: 100px">Bitiş</th>
            <th style="width: 110px">Kalan</th>
            <th style="width: 120px">Durum</th>
        </tr>
        <?php foreach ($uyeler as $uye) {
            $durum = durumBul($uye["bitis"]); ?>
            <tr>
                <td><?php yaz($uye["ad"]); ?></td>
                <td class="yazi"><?php yaz($uye["telefon"]); ?></td>
                <td><?php echo paketYazi($uye["paket"]); ?></td>
                <td class="yazi"><?php echo tarihYaz($uye["baslangic"]); ?></td>
                <td class="yazi"><?php echo tarihYaz($uye["bitis"]); ?></td>
                <td><?php echo kalanYazi($uye["bitis"]); ?></td>
                <td style="color: <?php echo $renkler[$durum]; ?>; font-weight: bold;"><?php echo durumYazi($durum); ?></td>
            </tr>
        <?php } ?>
    </table>
</body>
</html>