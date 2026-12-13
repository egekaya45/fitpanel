/*
localStorage'i sadece kullanici tercihleri icin kullandim, hepsi bu dosyada. Uye bilgileri JSON'da duruyor,
cunku onlarin kalici olmasi lazim. Tarayicida kalan tercihler ise: tema, filtre, siralama, son secilen paket ve kullanici adi.

localStorage'a dogrudan yazmak yerine tercihOku ve tercihYaz diye iki fonksiyon yazdim. Iclerinde try catch var, boylece localStorage kapali olsa bile site bozulmuyor.

*/


//     localStorage
// localStorage bazen kapali olabilir (gizli sekme vb.); hata verirse site bozulmasin diye try/catch eklendi
function tercihOku(anahtar) {
    try {
        return localStorage.getItem(anahtar);
    } catch (e) {
        return null;
    }
}

function tercihYaz(anahtar, deger) {
    try {
        localStorage.setItem(anahtar, deger);
    } catch (e) {
    }
}

function tercihSil(anahtar) {
    try {
        localStorage.removeItem(anahtar);
    } catch (e) { }
}

//  1) Tema localStorage'da saklanir
const temaBtn = document.getElementById("temaBtn");

if (tercihOku("tema") == "acik") {
    document.body.classList.add("acik");
}

if (temaBtn) {
    temaBtn.addEventListener("click", function () {
        document.body.classList.toggle("acik");
        if (document.body.classList.contains("acik")) {
            tercihYaz("tema", "acik");
        } else {
            tercihYaz("tema", "koyu");
        }
    });
}

//  2) Uyeler sayfasi: durum filtresi localStorage'da saklanir
const filtreButonlari = document.querySelectorAll(".filtre button");
const satirlar = document.querySelectorAll("tbody tr");
const filtreBos = document.getElementById("filtreBos");

function filtrele(durum) {
    let gorunen = 0;

    for (const satir of satirlar) {
        if (durum == "hepsi" || satir.dataset.durum == durum) {
            satir.style.display = "";
            gorunen++;
        } else {
            satir.style.display = "none";
        }
    }

    for (const buton of filtreButonlari) {
        buton.classList.toggle("secili", buton.dataset.durum == durum);
    }

    if (filtreBos) {
        filtreBos.classList.toggle("gizli", gorunen > 0);
    }

    // "4 / 9 uye gosteriliyor" yazisindaki gorunen sayiyi guncelle
    const gorunenSayi = document.getElementById("gorunenSayi");
    if (gorunenSayi) {
        gorunenSayi.textContent = gorunen;
    }

    tercihYaz("filtre", durum);
}

if (filtreButonlari.length > 0) {
    for (const buton of filtreButonlari) {
        buton.addEventListener("click", function () {
            filtrele(buton.dataset.durum);
        });
    }

    // Sayfa acilinca son secilen filtreyi uygula
    let kayitliFiltre = tercihOku("filtre");
    if (!["hepsi", "aktif", "yakin", "doldu"].includes(kayitliFiltre)) {
        kayitliFiltre = "hepsi";
    }
    filtrele(kayitliFiltre);
}

//  3) Giris sayfasi: kullanici adini hatirla
const kullanici = document.getElementById("kullanici");
const hatirla = document.getElementById("hatirla");

if (kullanici) {
    if (tercihOku("kullaniciAdi")) {
        kullanici.value = tercihOku("kullaniciAdi");
        hatirla.checked = true;
    }
    kullanici.form.addEventListener("submit", function () {
        if (hatirla.checked) {
            tercihYaz("kullaniciAdi", kullanici.value);
        } else {
            tercihSil("kullaniciAdi");
        }
    });
}


//  4) Uye ekle sayfasi: son secilen paketi hatirla
const paket = document.getElementById("paket");

if (paket) {
    // Sadece gecerli bir paketse uygula
    if (["1", "3", "6", "12"].includes(tercihOku("sonPaket"))) {
        paket.value = tercihOku("sonPaket");
    }
    paket.addEventListener("change", function () {
        if (paket.value != "0") {
            tercihYaz("sonPaket", paket.value);
        }
    });
}

//  5) Uye ekle sayfasi: bitis tarihi (pakete gore hesaplanir, elle de degistirilebilir)
const baslangic = document.getElementById("baslangic");
const bitis = document.getElementById("bitis");

function tarihMetni(tarih) {
    const yil = tarih.getFullYear();
    const ay = String(tarih.getMonth() + 1).padStart(2, "0");
    const gun = String(tarih.getDate()).padStart(2, "0");
    return yil + "-" + ay + "-" + gun;
}

// Baslangic + paket (ay) = bitis
function bitisHesapla() {
    if (baslangic.value == "" || paket.value == "0") {
        return;
    }
    const tarih = new Date(baslangic.value + "T00:00");
    tarih.setMonth(tarih.getMonth() + Number(paket.value));
    bitis.value = tarihMetni(tarih);
}

if (baslangic && bitis) {
    baslangic.addEventListener("change", function () {
        bitis.min = baslangic.value;
        bitisHesapla();
    });

    paket.addEventListener("change", function () {
        if (paket.value == "0") {
            bitis.focus(); // Ozel tarih secilirse kullanici tarihi kendi secsin.
        } else {
            bitisHesapla();
        }
    });

    // Bitis tarihi elle degistirilirse paket "Ozel Tarih" olsun
    bitis.addEventListener("input", function () {
        paket.value = "0";
    });

    bitis.min = baslangic.value;
    bitisHesapla();
}


//  6) Ad soyad: sadece harf ve bosluk yazilabilsin
const adKutusu = document.querySelector("input[name=ad]");

if (adKutusu) {
    adKutusu.addEventListener("input", function () {
        adKutusu.value = adKutusu.value.replace(/[^a-zA-ZçğıöşüÇĞİÖŞÜ ]/g, "");
    });
}

//  7) Telefon: 0 ile baslasin, otomatik bosluk koysun (0535 536 78 43)
const telKutusu = document.querySelector("input[name=telefon]");

function telefonBicimle(deger) {
    // Sadece rakamlar
    let rakamlar = deger.replace(/[^0-9]/g, "");

    if (rakamlar == "") {
        return "";
    }

    // Bastaki sifirlari at, basa tek bir 0 koy (0 iki kere yazilmasin)
    rakamlar = "0" + rakamlar.replace(/^0+/, "");

    // En fazla 11 rakam
    rakamlar = rakamlar.substring(0, 11);

    // 0535 536 78 43 seklinde bosluk koy
    let sonuc = rakamlar.substring(0, 4);
    if (rakamlar.length > 4) {
        sonuc = sonuc + " " + rakamlar.substring(4, 7);
    }
    if (rakamlar.length > 7) {
        sonuc = sonuc + " " + rakamlar.substring(7, 9);
    }
    if (rakamlar.length > 9) {
        sonuc = sonuc + " " + rakamlar.substring(9, 11);
    }
    return sonuc;
}

if (telKutusu) {
    telKutusu.addEventListener("focus", function () {
        if (telKutusu.value == "") {
            telKutusu.value = "0";
        }
        // Imleci en sona al (yoksa yazilan rakam 0'in onune gecebiliyor)
        setTimeout(function () {
            const son = telKutusu.value.length;
            telKutusu.setSelectionRange(son, son);
        }, 0);
    });
    // Her tusta bicimlendir
    telKutusu.addEventListener("input", function () {
        telKutusu.value = telefonBicimle(telKutusu.value);
    });
    // Sadece 0 kaldiysa cikinca temizle
    telKutusu.addEventListener("blur", function () {
        if (telKutusu.value == "0") {
            telKutusu.value = "";
        }
    });
}


//  8) Uyeler tablosu: basliga tiklayinca sirala ve secim kısmı localStorage'da saklanir
const basliklar = document.querySelectorAll("th[data-sirala]");
const tabloGovde = document.querySelector("tbody");

function sirala(alan, yon) {
    const satirDizisi = Array.from(tabloGovde.querySelectorAll("tr"));

    satirDizisi.sort(function (a, b) {
        let sonuc;
        if (alan == "ad") {
            // Isimler Turkce alfabeye gore
            sonuc = a.dataset.ad.localeCompare(b.dataset.ad, "tr");
        } else {
            // Digerleri sayi (tarihler 20261203 gibi yazildi)
            sonuc = Number(a.dataset[alan]) - Number(b.dataset[alan]);
        }
        if (yon == "azalan") {
            sonuc = -sonuc;
        }
        return sonuc;
    });

    for (const satir of satirDizisi) {
        tabloGovde.appendChild(satir);
    }

    for (const baslik of basliklar) {
        baslik.classList.remove("artan", "azalan");
        if (baslik.dataset.sirala == alan) {
            baslik.classList.add(yon);
        }
    }

    tercihYaz("siralaAlan", alan);
    tercihYaz("siralaYon", yon);
}

if (basliklar.length > 0 && tabloGovde) {
    for (const baslik of basliklar) {
        baslik.addEventListener("click", function () {
            let yon = "artan";
            // Ayni basliga tekrar basilirsa yonu ters cevir.
            if (baslik.classList.contains("artan")) {
                yon = "azalan";
            }
            sirala(baslik.dataset.sirala, yon);
        });
    }

    // Sayfa acilinca son siralamayi uygula
    const kayitliAlan = tercihOku("siralaAlan");
    const kayitliYon = tercihOku("siralaYon");
    const alanlar = ["ad", "paket", "baslangic", "bitis", "kalan", "durumsira"];
    if (alanlar.includes(kayitliAlan) && (kayitliYon == "artan" || kayitliYon == "azalan")) {
        sirala(kayitliAlan, kayitliYon);
    }
}