(function () {
  const prefersReduced = window.matchMedia(
    "(prefers-reduced-motion: reduce)",
  ).matches;
  const targets = document.querySelectorAll(".scroll-item");

  if (!targets.length) return;

  if (prefersReduced || !("IntersectionObserver" in window)) {
    targets.forEach((el) => el.classList.add("is-revealed"));
    return;
  }

  const observer = new IntersectionObserver(
    (entries, obs) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;

        const el = entry.target;
        const group = el.closest(".scroll-group");

        if (group) {
          const groupItems = Array.from(group.querySelectorAll(".scroll-item"));
          const idx = Math.max(0, groupItems.indexOf(el));
          const delay = Math.min(idx, 4) * 140;
          el.style.setProperty("--reveal-delay", `${delay}ms`);
        }

        el.classList.add("is-revealed");
        obs.unobserve(el);
      });
    },
    {
      root: null,
      rootMargin: "0px 0px -30px 0px",
      threshold: 0.1,
    },
  );

  targets.forEach((el) => observer.observe(el));
})();
