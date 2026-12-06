// File: src/tour/engine.js
//
// Mesin tour yang dipakai bersama semua role. Role hanya memberi daftar langkah dan
// fungsi `navigate(page)`. driver.js dimuat dengan import() agar tidak menambah
// bundle utama.

/** Elemen pertama yang benar-benar tampil. Tab yang disembunyikan tidak dihitung. */
function findVisible(selectors) {
  for (const selector of [].concat(selectors)) {
    for (const el of document.querySelectorAll(selector)) {
      const rect = el.getBoundingClientRect();
      if (rect.width > 0 && rect.height > 0) return el;
    }
  }
  return undefined;
}

const toDriverStep = (step) => ({
  element: step.targets ? () => findVisible(step.targets) : undefined,
  waitForElement: step.targets ? 3000 : undefined,
  skipMissingElement: Boolean(step.targets),
  popover: {
    title: step.title,
    description: step.text,
    side: step.side,
    align: step.align,
  },
  data: { page: step.page },
});

/**
 * @param {object} options
 * @param {Array} options.steps       langkah: { page, targets?, title, text, side? }
 * @param {(page: string) => void} options.navigate  pindah ke halaman sebuah langkah
 * @param {() => void} [options.onEnd]  dipanggil saat tour selesai atau ditutup
 * @returns {Promise<{ destroy: () => void } | null>}
 */
export async function runTour({ steps, navigate, onEnd }) {
  if (steps.length === 0) return null;

  const [{ driver }] = await Promise.all([
    import("driver.js"),
    import("driver.js/dist/driver.css"),
    import("./tour.css"),
  ]);

  let currentPage = null;
  const goTo = (page) => {
    if (page && page !== currentPage) {
      currentPage = page;
      navigate(page);
    }
  };

  // Halaman yang baru dibuka masih memuat data saat langkah tampil. Hitung ulang
  // sorotan setiap kali ukuran elemennya berubah supaya tidak tertinggal.
  let observer = null;
  const stopWatching = () => {
    observer?.disconnect();
    observer = null;
  };
  const watch = (element, _step, { driver: d }) => {
    stopWatching();
    if (!element || typeof ResizeObserver === "undefined") return;
    let frame = 0;
    observer = new ResizeObserver(() => {
      cancelAnimationFrame(frame);
      frame = requestAnimationFrame(() => d.isActive() && d.refresh());
    });
    observer.observe(element);
  };

  const move = (delta) => (_element, _step, { driver: d }) => {
    const target = steps[d.getActiveIndex() + delta];
    if (target) goTo(target.page);
    if (delta > 0) d.moveNext();
    else d.movePrevious();
  };

  const instance = driver({
    steps: steps.map(toDriverStep),
    showProgress: true,
    progressText: "{{current}} dari {{total}}",
    nextBtnText: "Lanjut",
    prevBtnText: "Kembali",
    doneBtnText: "Selesai",
    closeBtnLabel: "Tutup panduan",
    popoverClass: "tour-popover",
    stagePadding: 6,
    stageRadius: 10,
    smoothScroll: true,
    allowClose: true,
    // Panduan hanya menyorot: klik pada elemen yang disorot tidak dijalankan.
    disableActiveInteraction: true,
    overlayClickBehavior: "none",
    onNextClick: move(1),
    onPrevClick: move(-1),
    onHighlighted: watch,
    onDeselected: stopWatching,
    onDestroyed: () => {
      stopWatching();
      onEnd?.();
    },
  });

  goTo(steps[0].page);
  instance.drive();

  return { destroy: () => instance.destroy() };
}
