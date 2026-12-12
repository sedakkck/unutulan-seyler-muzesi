// Mobil menü aç/kapa
const toggle = document.getElementById('navToggle');
const nav = document.getElementById('nav');
toggle.addEventListener('click', () => {
  const acik = nav.classList.toggle('open');
  toggle.setAttribute('aria-expanded', acik);
});

// Bölümler ekrana girince yumuşakça görünsün
const gozlemci = new IntersectionObserver((girdiler) => {
  girdiler.forEach((g) => {
    if (g.isIntersecting) { g.target.classList.add('visible'); gozlemci.unobserve(g.target); }
  });
}, { threshold: 0.15 });
document.querySelectorAll('.reveal').forEach((el) => gozlemci.observe(el));

// Müze düzenleme sayfası: seçim değişince önizleme anında güncellensin.
// Önizlemenin CSS sınıflarını (theme-..., layout-...) değiştirmek yeterli,
// renkler ve dizilim CSS'ten geliyor.
const onizleme = document.getElementById('preview');
const muzeFormu = document.getElementById('museumForm');
if (onizleme && muzeFormu) {
  const adAlani = document.getElementById('museumName');
  const guncelle = () => {
    const tema = muzeFormu.querySelector('input[name="theme"]:checked');
    const yerlesim = muzeFormu.querySelector('input[name="layout"]:checked');
    if (tema && yerlesim) {
      onizleme.className = 'museum-preview theme-' + tema.value + ' layout-' + yerlesim.value;
    }
    onizleme.querySelector('.preview-name').textContent = adAlani.value.trim() || 'Müzenin adı';
  };
  muzeFormu.addEventListener('input', guncelle);
  muzeFormu.addEventListener('change', guncelle);
}

// Tehlikeli işlemlerden önce onay iste: <form data-confirm="Soru metni">
document.querySelectorAll('form[data-confirm]').forEach((form) => {
  form.addEventListener('submit', (olay) => {
    if (!window.confirm(form.dataset.confirm)) olay.preventDefault();
  });
});

// Müze sayfası: bir esere tıklayınca hikâyesinin olduğu pencere (<dialog>) açılsın.
document.querySelectorAll('[data-dialog]').forEach((dugme) => {
  const pencere = document.getElementById(dugme.dataset.dialog);
  if (pencere && typeof pencere.showModal === 'function') {
    dugme.addEventListener('click', () => pencere.showModal());
  }
});
// Pencerenin dışındaki karartılmış alana tıklayınca kapansın
document.querySelectorAll('dialog.artwork-dialog').forEach((pencere) => {
  pencere.addEventListener('click', (olay) => {
    if (olay.target === pencere) pencere.close();
  });
});

// Form hata verdiyse, hata özetini ekrana getirip odaklan
const hataOzeti = document.getElementById('formErrors');
if (hataOzeti) {
  hataOzeti.scrollIntoView({ block: 'center' });
  hataOzeti.focus({ preventScroll: true });
}

// Bildirimi kapat
document.querySelectorAll('.flash-close').forEach((d) => {
  d.addEventListener('click', () => d.closest('.flash').remove());
});

// Keşfet: kart / liste görünümü. Tercih yalnızca bu tarayıcıda tutulur (hassas olmayan ayar).
const kesfetIzgara = document.getElementById('exploreGrid');
if (kesfetIzgara) {
  const dugmeler = document.querySelectorAll('.view-toggle [data-view]');
  const uygula = (gorunum) => {
    kesfetIzgara.classList.toggle('is-list', gorunum === 'list');
    dugmeler.forEach((d) => d.setAttribute('aria-pressed', d.dataset.view === gorunum));
  };
  let kayitli = 'grid';
  try { kayitli = localStorage.getItem('exploreView') === 'list' ? 'list' : 'grid'; } catch (h) {}
  uygula(kayitli);
  dugmeler.forEach((d) => d.addEventListener('click', () => {
    uygula(d.dataset.view);
    try { localStorage.setItem('exploreView', d.dataset.view); } catch (h) {}
  }));
}

// Bağlantıyı kopyala
document.querySelectorAll('[data-copy-url]').forEach((d) => {
  const ilk = d.textContent;
  d.addEventListener('click', async () => {
    const adres = new URL(d.dataset.copyUrl, window.location.href).href;
    try { await navigator.clipboard.writeText(adres); d.textContent = 'Kopyalandı'; }
    catch (h) { window.prompt('Bağlantıyı kopyala:', adres); }
    setTimeout(() => { d.textContent = ilk; }, 1800);
  });
});

// Yazdır
document.querySelectorAll('[data-print]').forEach((d) => d.addEventListener('click', () => window.print()));

// Çift gönderimi engelle (butona iki kez basılırsa aynı eser iki kez eklenmesin)
document.querySelectorAll('form[method="post"]').forEach((form) => {
  form.addEventListener('submit', () => {
    if (form.hasAttribute('data-confirm')) return;
    setTimeout(() => form.querySelectorAll('button[type="submit"]').forEach((b) => { b.disabled = true; }), 0);
  });
});
window.addEventListener('pageshow', () => {
  document.querySelectorAll('form button[type="submit"][disabled]').forEach((b) => { b.disabled = false; });
});

// Keşfet: seçilen sıralamayı localStorage'a kaydet, sayfa yeniden açılınca uygula.
// (Yalnızca değeri yazmak yetmez: okuyup arayüze uyguluyoruz. Parola ya da giriş bilgisi tutulmaz.)
const kesfetFormu = document.querySelector('form.filters');
if (kesfetFormu) {
  const siralamaSecici = kesfetFormu.querySelector('#sort');
  const gecerli = (d) => Array.from(siralamaSecici.options).some((o) => o.value === d);
  const adresParametreleri = new URLSearchParams(window.location.search);
  let kayitliSiralama = null;
  try { kayitliSiralama = localStorage.getItem('exploreSort'); } catch (h) {}

  // Adreste sıralama yoksa ve kayıtlı bir tercih varsa, onu uygulayıp sayfayı yeniden yükle
  if (!adresParametreleri.has('sort') && kayitliSiralama && kayitliSiralama !== 'new' && gecerli(kayitliSiralama)) {
    adresParametreleri.set('sort', kayitliSiralama);
    window.location.replace('explore_.php?' + adresParametreleri.toString());
  }
  kesfetFormu.addEventListener('submit', () => {
    try { localStorage.setItem('exploreSort', siralamaSecici.value); } catch (h) {}
  });
  siralamaSecici.addEventListener('change', () => {
    try { localStorage.setItem('exploreSort', siralamaSecici.value); } catch (h) {}
  });
}


// Ana sayfa kolajı: nesneleri sürükle (pointer olayları fare, dokunmatik ve kalem için aynı çalışır).
const kolaj = document.getElementById('collage');
if (kolaj) {
  let enUstZ = 12;
  kolaj.querySelectorAll('.obj').forEach((nesne) => {
    let baslangic = null;
    nesne.addEventListener('pointerdown', (olay) => {
      nesne.setPointerCapture(olay.pointerId);
      nesne.classList.add('is-dragging');
      nesne.style.zIndex = ++enUstZ;
      baslangic = {
        x: olay.clientX - (parseFloat(nesne.style.getPropertyValue('--dx')) || 0),
        y: olay.clientY - (parseFloat(nesne.style.getPropertyValue('--dy')) || 0),
      };
    });
    nesne.addEventListener('pointermove', (olay) => {
      if (!baslangic) return;
      nesne.style.setProperty('--dx', (olay.clientX - baslangic.x) + 'px');
      nesne.style.setProperty('--dy', (olay.clientY - baslangic.y) + 'px');
    });
    const birak = () => { baslangic = null; nesne.classList.remove('is-dragging'); };
    nesne.addEventListener('pointerup', birak);
    nesne.addEventListener('pointercancel', birak);
  });
}
