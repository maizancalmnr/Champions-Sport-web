      // ==========================================================
      // Data contoh. Nanti diganti hasil query dari database Laravel.
      // status: antre | dikerjakan | selesai | diambil
      // ==========================================================
      const now = new Date();
      const at = (offsetMin) =>
        new Date(now.getTime() + offsetMin * 60000).toISOString();

      let ORDERS = [
        {
          id: 1,
          nama: "Budi Santoso",
          hp: "081234567890",
          raket: "Aero Pro 88 - G4",
          senar: "Yonex BG 65",
          tarikan: 26,
          masuk: at(-120),
          estimasi: at(30),
          status: "antre",
          catatan: "Grip lama sekalian diganti ya",
          selesai: null,
          diambil: null,
        },
        {
          id: 2,
          nama: "Siti Aminah",
          hp: "085678901234",
          raket: "Smash Lite 70",
          senar: "Yonex BG 66 Ultimax",
          tarikan: 25,
          masuk: at(-90),
          estimasi: at(60),
          status: "antre",
          catatan: "",
          selesai: null,
          diambil: null,
        },
        {
          id: 3,
          nama: "Andi Pratama",
          hp: "081345678901",
          raket: "Astec Jet 9",
          senar: "Li-Ning No.1",
          tarikan: 28,
          masuk: at(-30),
          estimasi: at(120),
          status: "antre",
          catatan: "",
          selesai: null,
          diambil: null,
        },
        {
          id: 4,
          nama: "Dewi Lestari",
          hp: "081987654321",
          raket: "Yonex Astrox 88D",
          senar: "Yonex BG 80",
          tarikan: 27,
          masuk: at(-180),
          estimasi: at(15),
          status: "dikerjakan",
          catatan: "",
          selesai: null,
          diambil: null,
        },
        {
          id: 5,
          nama: "Rahmat",
          hp: "087812345678",
          raket: "Li-Ning Windstorm 72",
          senar: "Yonex BG 65 Ti",
          tarikan: 26,
          masuk: at(-300),
          estimasi: at(-60),
          status: "selesai",
          catatan: "",
          selesai: at(-30),
          diambil: null,
        },
        {
          id: 6,
          nama: "Budi Santoso",
          hp: "081234567890",
          raket: "Aero Pro 88 - G4",
          senar: "Yonex BG 66",
          tarikan: 25,
          masuk: at(-1440),
          estimasi: at(-1200),
          status: "diambil",
          catatan: "",
          selesai: at(-1230),
          diambil: at(-1180),
        },
        {
          id: 7,
          nama: "Budi Santoso",
          hp: "081234567890",
          raket: "Aero Pro 88 - G4",
          senar: "Yonex BG 65",
          tarikan: 26,
          masuk: at(-7 * 1440),
          estimasi: at(-7 * 1440 + 120),
          status: "diambil",
          catatan: "",
          selesai: at(-7 * 1440 + 90),
          diambil: at(-7 * 1440 + 60),
        },
        {
          id: 8,
          nama: "Siti Aminah",
          hp: "085678901234",
          raket: "Smash Lite 70",
          senar: "Yonex BG 66 Ultimax",
          tarikan: 24,
          masuk: at(-30 * 1440),
          estimasi: at(-30 * 1440 + 120),
          status: "diambil",
          catatan: "",
          selesai: at(-30 * 1440 + 90),
          diambil: at(-30 * 1440 + 60),
        },
      ];

      const state = {
        status: "semua",
        cari: "",
        editId: null,
      };

      const $ = (id) => document.getElementById(id);
      const pad = (n) => String(n).padStart(2, "0");
      const esc = (s) =>
        String(s).replace(
          /[&<>"]/g,
          (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" })[c],
        );
      const byId = (id) => ORDERS.find((o) => o.id === id);
      const cleanHp = (hp) => (hp || "").replace(/\D/g, "");
      const fmtDate = (iso) =>
        new Date(iso).toLocaleDateString("id-ID", {
          day: "numeric",
          month: "short",
        });
      const fmtTime = (iso) =>
        new Date(iso).toLocaleTimeString("id-ID", {
          hour: "2-digit",
          minute: "2-digit",
        });

      function fmtDateTime(iso) {
        const d = new Date(iso);
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const target = new Date(d);
        target.setHours(0, 0, 0, 0);
        const diff = Math.round((target - today) / 864e5);
        let day;
        if (diff === 0) day = "Hari ini";
        else if (diff === 1) day = "Besok";
        else if (diff === -1) day = "Kemarin";
        else
          day = d.toLocaleDateString("id-ID", {
            day: "numeric",
            month: "short",
          });
        return day + ", " + fmtTime(iso);
      }

      // ISO untuk <input type="datetime-local">
      function isoLocal(d) {
        return (
          d.getFullYear() +
          "-" +
          pad(d.getMonth() + 1) +
          "-" +
          pad(d.getDate()) +
          "T" +
          pad(d.getHours()) +
          ":" +
          pad(d.getMinutes())
        );
      }

      // Estimasi default dari antrean (30 menit per raket, sesuai PRD)
      function defaultEstimasi() {
        const aktif = ORDERS.filter(
          (o) => o.status === "antre" || o.status === "dikerjakan",
        ).length;
        const d = new Date();
        d.setMinutes(d.getMinutes() + (aktif + 1) * 30);
        return isoLocal(d);
      }

      // Riwayat pelanggan (dari ORDERS yang sudah ada)
      function customerHistory(phone, name, excludeId) {
        const p = cleanHp(phone);
        const n = (name || "").trim().toLowerCase();
        if (!p && !n) return [];
        return ORDERS.filter((o) => {
          if (o.id === excludeId) return false;
          if (p && cleanHp(o.hp) === p) return true;
          if (n && o.nama.toLowerCase() === n) return true;
          return false;
        })
          .sort((a, b) => new Date(b.masuk) - new Date(a.masuk))
          .slice(0, 5);
      }

      // Riwayat terakhir (untuk hint di card)
      function lastOf(phone, name, excludeId) {
        const list = customerHistory(phone, name, excludeId).filter(
          (o) => o.status === "selesai" || o.status === "diambil",
        );
        return list[0] || null;
      }

      // ---- Statistik ----
      function renderStats() {
        const antre = ORDERS.filter((o) => o.status === "antre").length;
        const kerja = ORDERS.filter((o) => o.status === "dikerjakan").length;
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        const tomorrow = new Date(today);
        tomorrow.setDate(tomorrow.getDate() + 1);
        const selesaiHariIni = ORDERS.filter((o) => {
          if (o.status !== "selesai" || !o.selesai) return false;
          const d = new Date(o.selesai);
          return d >= today && d < tomorrow;
        }).length;
        $("sAntre").textContent = antre;
        $("sKerja").textContent = kerja;
        $("sSelesai").textContent = selesaiHariIni;
        $("sAktif").textContent = antre + kerja;
      }

      // ---- Render daftar pesanan ----
      function renderOrders() {
        const order = { antre: 1, dikerjakan: 2, selesai: 3, diambil: 4 };
        let list = ORDERS.filter((o) => {
          if (state.status !== "semua" && o.status !== state.status)
            return false;
          if (!state.cari) return true;
          const q = state.cari;
          return (
            o.nama.toLowerCase().includes(q) ||
            cleanHp(o.hp).includes(cleanHp(q)) ||
            o.raket.toLowerCase().includes(q)
          );
        });

        list.sort((a, b) => {
          const sa = order[a.status] - order[b.status];
          if (sa !== 0) return sa;
          // antre & dikerjakan: terlama dulu; selesai & diambil: terbaru dulu
          if (a.status === "antre" || a.status === "dikerjakan") {
            return new Date(a.masuk) - new Date(b.masuk);
          }
          const ta = new Date(a.diambil || a.selesai || a.masuk);
          const tb = new Date(b.diambil || b.selesai || b.masuk);
          return tb - ta;
        });

        if (!list.length) {
          $("orders").innerHTML =
            '<div class="empty"><h2>Belum ada pesanan</h2>' +
            "<p>Catat raket yang dititip pelanggan untuk memulai antrean.</p>" +
            '<button class="btn-primary" id="emptyAdd">Catat pesanan baru</button></div>';
          const e = $("emptyAdd");
          if (e) e.addEventListener("click", () => openForm());
          return;
        }

        $("orders").innerHTML = list
          .map((o) => {
            const last = lastOf(o.hp, o.nama, o.id);
            const lastHTML = last
              ? `<div class="order-last">Terakhir ${fmtDate(last.selesai || last.masuk)}: <strong>${last.tarikan} lbs ${esc(last.senar)}</strong></div>`
              : "";

            let actions =
              '<button class="btn-small" data-act="edit" data-id="' +
              o.id +
              '">Ubah</button>';
            if (o.status === "antre") {
              actions =
                '<button class="btn-small primary" data-act="next" data-id="' +
                o.id +
                '">Mulai kerjakan</button>' +
                actions;
            } else if (o.status === "dikerjakan") {
              actions =
                '<button class="btn-small primary" data-act="next" data-id="' +
                o.id +
                '">Tandai selesai</button>' +
                actions;
            } else if (o.status === "selesai") {
              actions =
                '<button class="btn-small primary" data-act="next" data-id="' +
                o.id +
                '">Sudah diambil</button>' +
                '<a class="btn-small wa" href="' +
                waLink(o) +
                '" target="_blank" rel="noopener">Kirim WhatsApp</a>' +
                actions;
            }

            const qnum =
              o.status === "antre" || o.status === "dikerjakan"
                ? String(
                    list.filter(
                      (x) =>
                        x.status === o.status &&
                        new Date(x.masuk) <= new Date(o.masuk),
                    ).length,
                  )
                : "";

            return (
              '<article class="order ' +
              o.status +
              '" data-id="' +
              o.id +
              '">' +
              '<div class="order-top">' +
              '<div class="order-cust">' +
              (qnum ? '<div class="queue-badge">' + qnum + "</div>" : "") +
              "<div>" +
              '<div class="order-name">' +
              esc(o.nama) +
              "</div>" +
              '<div class="order-hp">' +
              esc(o.hp) +
              "</div>" +
              "</div>" +
              "</div>" +
              '<span class="badge ' +
              o.status +
              '">' +
              statusLabel(o.status) +
              "</span>" +
              "</div>" +
              '<div class="order-specs">' +
              '<div class="spec"><span class="spec-label">Raket</span><span class="spec-val">' +
              esc(o.raket) +
              "</span></div>" +
              '<div class="spec"><span class="spec-label">Senar</span><span class="spec-val">' +
              esc(o.senar) +
              "</span></div>" +
              '<div class="spec"><span class="spec-label">Tarikan</span><span class="spec-val">' +
              o.tarikan +
              " lbs</span></div>" +
              '<div class="spec"><span class="spec-label">Estimasi</span><span class="spec-val">' +
              fmtDateTime(o.estimasi) +
              "</span></div>" +
              "</div>" +
              lastHTML +
              (o.catatan
                ? '<div class="order-last">Catatan: ' +
                  esc(o.catatan) +
                  "</div>"
                : "") +
              '<div class="order-actions">' +
              actions +
              "</div>" +
              "</article>"
            );
          })
          .join("");
      }

      function statusLabel(s) {
        return (
          {
            antre: "Antre",
            dikerjakan: "Dikerjakan",
            selesai: "Selesai",
            diambil: "Sudah diambil",
          }[s] || s
        );
      }

      function waLink(o) {
        const hp = cleanHp(o.hp).replace(/^0/, "62");
        const text = encodeURIComponent(
          `Halo ${o.nama}, raket ${o.raket} sudah selesai dipasang (${o.senar} ${o.tarikan} lbs). Silakan diambil di toko Champions Sports Gowa.`,
        );
        return "https://wa.me/" + hp + "?text=" + text;
      }

      // ---- Aksi kartu ----
      const NEXT = {
        antre: "dikerjakan",
        dikerjakan: "selesai",
        selesai: "diambil",
      };

      function advanceOrder(id) {
        const o = byId(id);
        if (!o) return;
        const next = NEXT[o.status];
        if (!next) return;
        o.status = next;
        if (next === "selesai") o.selesai = new Date().toISOString();
        if (next === "diambil") o.diambil = new Date().toISOString();
        renderStats();
        renderOrders();
        toast(
          "<strong>Status diperbarui</strong><br>" +
            esc(o.nama) +
            " · " +
            statusLabel(next),
        );
      }

      $("orders").addEventListener("click", (e) => {
        const b = e.target.closest("[data-act]");
        if (!b) return;
        const id = +b.dataset.id;
        if (b.dataset.act === "next") advanceOrder(id);
        else if (b.dataset.act === "edit") openForm(id);
      });

      // ---- Filter & pencarian ----
      $("filterStatus").addEventListener("click", (e) => {
        const b = e.target.closest("[data-status]");
        if (!b) return;
        state.status = b.dataset.status;
        document
          .querySelectorAll("[data-status]")
          .forEach((x) => x.setAttribute("aria-pressed", x === b));
        renderOrders();
      });

      $("cari").addEventListener("input", (e) => {
        state.cari = e.target.value.trim().toLowerCase();
        renderOrders();
      });

      // ---- Form ----
      function renderRiwayat() {
        const hist = customerHistory(
          $("fHp").value,
          $("fNama").value,
          state.editId,
        );
        const box = $("riwayatBox");
        if (!hist.length) {
          box.hidden = true;
          return;
        }
        box.hidden = false;
        $("riwayatList").innerHTML = hist
          .map(
            (o) =>
              "<li><span>" +
              o.tarikan +
              " lbs · " +
              esc(o.senar) +
              "</span><span>" +
              esc(o.raket) +
              " · " +
              fmtDate(o.selesai || o.masuk) +
              "</span></li>",
          )
          .join("");
      }

      function openForm(id) {
        state.editId = id || null;
        const o = id ? byId(id) : null;

        $("err").classList.remove("show");
        document
          .querySelectorAll("#form [aria-invalid]")
          .forEach((x) => x.removeAttribute("aria-invalid"));

        $("dlgTitle").textContent = o ? "Ubah pesanan" : "Catat pesanan baru";
        $("fNama").value = o ? o.nama : "";
        $("fHp").value = o ? o.hp : "";
        $("fRaket").value = o ? o.raket : "";
        $("fSenar").value = o ? o.senar : "";
        $("fTarikan").value = o ? o.tarikan : "";
        $("fCatatan").value = o ? o.catatan : "";

        if (o) {
          $("fEstimasi").value = isoLocal(new Date(o.estimasi));
          $("estimasiHint").textContent = "";
        } else {
          $("fEstimasi").value = defaultEstimasi();
          $("estimasiHint").textContent =
            "Saran otomatis: antrean × 30 menit per raket.";
        }

        renderRiwayat();
        $("dlg").showModal();
        $("fNama").focus();
      }

      $("fNama").addEventListener("input", renderRiwayat);
      $("fHp").addEventListener("input", renderRiwayat);

      $("fTarikan").addEventListener("input", (e) => {
        e.target.value = e.target.value.replace(/\D/g, "").slice(0, 2);
      });

      $("addBtn").addEventListener("click", () => openForm());
      $("closeBtn").addEventListener("click", () => $("dlg").close());
      $("cancelBtn").addEventListener("click", () => $("dlg").close());

      function fail(msg, el) {
        $("err").textContent = msg;
        $("err").classList.add("show");
        if (el) {
          el.setAttribute("aria-invalid", "true");
          el.focus();
        }
        $("dlg").scrollTo({ top: 0, behavior: "smooth" });
      }

      $("form").addEventListener("submit", (e) => {
        e.preventDefault();
        $("err").classList.remove("show");
        document
          .querySelectorAll("#form [aria-invalid]")
          .forEach((x) => x.removeAttribute("aria-invalid"));

        const nama = $("fNama").value.trim();
        const hp = $("fHp").value.trim();
        const raket = $("fRaket").value.trim();
        const senar = $("fSenar").value.trim();
        const tarikan = parseInt($("fTarikan").value, 10);
        const estimasi = $("fEstimasi").value;

        if (!nama) return fail("Nama pelanggan belum diisi.", $("fNama"));
        if (!/^(\+62|62|0)8[0-9]{7,12}$/.test(cleanHp(hp))) {
          return fail(
            "Nomor WhatsApp tidak valid. Contoh: 081234567890.",
            $("fHp"),
          );
        }
        if (!raket) return fail("Nama raket belum diisi.", $("fRaket"));
        if (!senar) return fail("Jenis senar belum diisi.", $("fSenar"));
        if (!tarikan || tarikan < 15 || tarikan > 35) {
          return fail("Tarikan umumnya antara 15–35 lbs.", $("fTarikan"));
        }
        if (!estimasi)
          return fail("Estimasi selesai belum diisi.", $("fEstimasi"));

        const payload = {
          nama,
          hp,
          raket,
          senar,
          tarikan,
          estimasi: new Date(estimasi).toISOString(),
          catatan: $("fCatatan").value.trim(),
        };

        if (state.editId) {
          const o = byId(state.editId);
          Object.assign(o, payload);
          toast("<strong>Pesanan diperbarui</strong><br>" + esc(nama));
        } else {
          const id = Math.max(0, ...ORDERS.map((o) => o.id)) + 1;
          ORDERS.push({
            id,
            status: "antre",
            masuk: new Date().toISOString(),
            selesai: null,
            diambil: null,
            ...payload,
          });
          toast(
            "<strong>Pesanan tersimpan</strong><br>" +
              esc(nama) +
              " · " +
              tarikan +
              " lbs",
          );
        }

        $("dlg").close();
        renderStats();
        renderOrders();
      });

      // ---- Toast ----
      function toast(html) {
        const t = $("toast");
        t.innerHTML = html;
        t.classList.add("show");
        clearTimeout(toast.timer);
        toast.timer = setTimeout(() => t.classList.remove("show"), 3200);
      }

      // ---- Mulai ----
      renderStats();
      renderOrders();
    
