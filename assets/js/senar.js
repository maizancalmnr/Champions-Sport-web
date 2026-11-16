const info = document.getElementById("antreanInfo");
const jam = new Date().getHours();
if (jam < 10)
  info.textContent = "Toko belum buka. Bisa chat tetap dibalas nanti.";
else if (jam >= 20)
  info.textContent = "Toko sudah tutup. Chat besok pagi ya.";
else info.textContent = "Hubungi kami untuk cek antrean terkini.";
