const mainImage = document.getElementById("mainImage");
const thumbs = document.querySelectorAll(".thumb");
thumbs.forEach((t) => {
  t.addEventListener("click", () => {
    mainImage.src = t.dataset.src;
    thumbs.forEach((x) => x.setAttribute("aria-pressed", "false"));
    t.setAttribute("aria-pressed", "true");
  });
});

const variantBtns = document.querySelectorAll(".variant-btn");
const variantName = document.getElementById("variantName");
const stockStatus = document.getElementById("stockStatus");
const galleryBadge = document.getElementById("galleryBadge");

function updateStock(stock) {
  let state = "tersedia";
  let text = "Tersedia, sisa " + stock;
  let badge = "Tersedia";
  if (stock === 0) {
    state = "habis";
    text = "Habis. Tanya dulu apakah bisa dipesan.";
    badge = "Habis";
  } else if (stock <= 3) {
    state = "sedikit";
    text = "Tinggal sedikit, sisa " + stock;
    badge = "Tinggal sedikit";
  }
  stockStatus.className =
    "stock-status " + (state === "tersedia" ? "" : state);
  galleryBadge.className =
    "gallery-badge ios-glass " + (state === "tersedia" ? "" : state);
  stockStatus.textContent = text;
  galleryBadge.textContent = badge;
}

variantBtns.forEach((b) => {
  b.addEventListener("click", () => {
    variantBtns.forEach((x) => x.setAttribute("aria-pressed", "false"));
    b.setAttribute("aria-pressed", "true");
    variantName.textContent = b.dataset.name;
    updateStock(Number(b.dataset.stock));
  });
});
