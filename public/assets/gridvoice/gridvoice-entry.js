// Entry Data page — frontend preview only. Data lives in memory (no backend yet).
(() => {
const $ = s => document.querySelector(s), today = () => new Date().toLocaleDateString('en-GB').replaceAll('/', '-');
const RATECARD = {
  Instagram: ['IG Story + Tap link', 'IG Feed', 'IG Story'],
  TikTok: ['TT Video', 'TT Video + Yellow Cart', 'Boost Ads', 'Owning', 'Live Stream', 'Live Exclusive', 'Collab post'],
  X: ['Text Only', 'Thread', 'Text + Photo', 'Text + Video'],
  YouTube: ['Paid Partnership', 'Tap In', 'Product Placement', 'Running Text', 'Superimpose', 'YouTube Short', 'Adlips', 'Product Usage', 'Squize Frame'],
};
const svg = d => `<svg viewBox="0 0 24 24" aria-hidden="true">${d}</svg>`, I_PLUS = svg('<path d="M12 5v14M5 12h14"/>'), I_TRASH = svg('<path d="M4 7h16M9 7V4h6v3m-8 0 1 13h8l1-13"/>'), I_UNDO = svg('<path d="M9 14 4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/>');
const LOGO = { Instagram: 'bi-instagram', TikTok: 'bi-tiktok', X: 'bi-twitter-x', YouTube: 'bi-youtube' };
const fmt = n => Number(n).toLocaleString('id-ID');
const TIERS = [[1e6, 'Mega'], [8e5, 'Macro High'], [4e5, 'Macro Middle'], [1e5, 'Macro Low'], [5e4, 'Micro High'], [1e4, 'Micro Low'], [1e3, 'Nano']];
const tierOf = n => n === '' || isNaN(n) ? '' : (TIERS.find(([min]) => n >= min) || [0, 'Below Nano'])[1];
// Country → province → city. Main cities per province; replace with full data from the backend later.
const LOCATIONS = {
  Indonesia: {
    'Aceh': ['Banda Aceh', 'Sabang', 'Langsa', 'Lhokseumawe', 'Subulussalam'],
    'Sumatera Utara': ['Medan', 'Binjai', 'Pematangsiantar', 'Tebing Tinggi', 'Tanjungbalai', 'Sibolga', 'Padangsidimpuan', 'Gunungsitoli'],
    'Sumatera Barat': ['Padang', 'Bukittinggi', 'Payakumbuh', 'Padang Panjang', 'Pariaman', 'Sawahlunto', 'Solok'],
    'Riau': ['Pekanbaru', 'Dumai'], 'Kepulauan Riau': ['Batam', 'Tanjungpinang'], 'Jambi': ['Jambi', 'Sungai Penuh'],
    'Sumatera Selatan': ['Palembang', 'Lubuklinggau', 'Pagar Alam', 'Prabumulih'], 'Kepulauan Bangka Belitung': ['Pangkalpinang'],
    'Bengkulu': ['Bengkulu'], 'Lampung': ['Bandar Lampung', 'Metro'],
    'DKI Jakarta': ['Jakarta Pusat', 'Jakarta Utara', 'Jakarta Barat', 'Jakarta Selatan', 'Jakarta Timur', 'Kepulauan Seribu'],
    'Jawa Barat': ['Bandung', 'Bekasi', 'Bogor', 'Cimahi', 'Cirebon', 'Depok', 'Sukabumi', 'Tasikmalaya', 'Banjar'],
    'Banten': ['Serang', 'Cilegon', 'Tangerang', 'Tangerang Selatan'],
    'Jawa Tengah': ['Semarang', 'Surakarta', 'Magelang', 'Salatiga', 'Pekalongan', 'Tegal'],
    'DI Yogyakarta': ['Yogyakarta', 'Sleman', 'Bantul', 'Kulon Progo', 'Gunungkidul'],
    'Jawa Timur': ['Surabaya', 'Malang', 'Batu', 'Kediri', 'Blitar', 'Madiun', 'Mojokerto', 'Pasuruan', 'Probolinggo'],
    'Bali': ['Denpasar', 'Badung', 'Gianyar', 'Tabanan', 'Buleleng'],
    'Nusa Tenggara Barat': ['Mataram', 'Bima'], 'Nusa Tenggara Timur': ['Kupang'],
    'Kalimantan Barat': ['Pontianak', 'Singkawang'], 'Kalimantan Tengah': ['Palangka Raya'], 'Kalimantan Selatan': ['Banjarmasin', 'Banjarbaru'],
    'Kalimantan Timur': ['Samarinda', 'Balikpapan', 'Bontang'], 'Kalimantan Utara': ['Tarakan'],
    'Sulawesi Utara': ['Manado', 'Bitung', 'Tomohon', 'Kotamobagu'], 'Gorontalo': ['Gorontalo'], 'Sulawesi Tengah': ['Palu'],
    'Sulawesi Barat': ['Mamuju'], 'Sulawesi Selatan': ['Makassar', 'Parepare', 'Palopo'], 'Sulawesi Tenggara': ['Kendari', 'Baubau'],
    'Maluku': ['Ambon', 'Tual'], 'Maluku Utara': ['Ternate', 'Tidore Kepulauan'],
    'Papua': ['Jayapura'], 'Papua Barat': ['Manokwari'], 'Papua Barat Daya': ['Sorong'], 'Papua Selatan': ['Merauke'],
    'Papua Tengah': ['Nabire'], 'Papua Pegunungan': ['Wamena'],
  },
  Malaysia: { 'Kuala Lumpur': ['Kuala Lumpur'], 'Selangor': ['Shah Alam', 'Petaling Jaya', 'Subang Jaya'], 'Johor': ['Johor Bahru'], 'Penang': ['George Town'] },
  Singapore: { 'Singapore': ['Singapore'] },
  Lainnya: { 'Lainnya': ['Lainnya'] },
};
// Category → subcategory, from the KOL category sheet (Sheet3).
const CATEGORIES = {
  "Beauty": ["Make Up", "Skincare", "Art Make Up", "Hair & Nails", "Fragrance"],
  "Fashion": ["OOTD & Streetwear", "Modest / Hijab", "Luxury", "Sneakers", "Local & Thrift"],
  "Lifestyle": ["Daily Life", "Halal Lifestyle", "Vloggers", "Challenge", "Couple", "Fun", "Home Living", "Aesthetic"],
  "Sport": ["Sepak Bola", "Renang", "Basket", "Volley", "Tenis", "Golf", "Runner", "Extreme Sport", "Gym & Fitness", "Badminton / Padel", "Sport Riviewer"],
  "Otomotif": ["Motor", "Mobil", "Bus / Truck", "Electric Vehicle", "Otomotif Riviewer"],
  "Technology": ["Tech Reviewer", "HP", "Laptop", "PC & Setup", "AI & Software"],
  "Gaming": ["Gamers", "Esports", "Game Streamer"],
  "Finance": ["Syariah", "Investasi", "Insurance", "Financial Planner", "KPR", "Personal Finance"],
  "Moms & Parenting": ["Parenting", "Mom Lifestyle", "Pregnancy / Maternity", "Baby & Toddler"],
  "Family": ["Family Vlog", "Kids"],
  "Travel": ["Domestic", "International", "Backpacker", "Staycation & Hotel"],
  "Foodies": ["Reviewer", "Mukbang", "Resep / Masak", "Coffee Enthusiast", "Baking & Pastry"],
  "Health": ["Nutritionist", "Healthy Lifestyle", "Apoteker / Farmasi", "Herbal", "Perawat", "Fisioterapi", "Mental Health"],
  "Dokter": ["Kecantikan", "Sp Anak", "Dokter Gigi", "Kandungan / Obgyn", "Sp Jantung", "Sp Ortopedi", "Dokter Umum"],
  "Musician": ["Solois", "Group", "DJ / Producer"],
  "Comedy": ["Drama Comedy", "Stand Up Comedy", "Parody & Sketch"],
  "Selebriti": ["Aktris", "Aktor", "Presenter / Host", "Influencer"],
  "Business": ["CEO / Owner", "Entrepreneur", "UMKM", "Digital Marketing"],
  "Arts & Hobby": ["Fotographer", "Videographer", "Film Maker", "DIY", "Illustration", "Pets & Animals", "Books & Literature", "Plants & Gardening"],
  "Pro / Expertise": ["HRD", "Digital Enthusiast", "Law / Legal", "Architect & Interior"],
  "Education": ["Education", "Motivation", "Language Learning", "Study Tips"],
  "Media": ["Publisher", "Agregator", "Region Base", "Community", "Journalist", "Podcast"],
  "Property": ["Real Estate Review", "Interior Design"],
};

const sample = (id, name, type, created, platforms = [], active = true) => ({ id, name, type, created, updated: '23-03-2025', active, dob: '1998-03-23', gender: 'Laki-laki', country: 'Indonesia', province: 'DKI Jakarta', city: 'Jakarta Selatan', cpName: '', cpPhone: '', cpEmail: '', cat1: 'Beauty', sub1: 'Make Up', cat2: '', sub2: '', platforms });
const pf = (platform, username, followers) => ({ platform, username, followers, tier: tierOf(followers), rates: {} });
const SAMPLE = [
  sample(1, 'Marco Botton', 'KOL', '23-03-2025'),
  sample(2, 'Valerie Liberty', 'KOS', '25-05-2025', [pf('YouTube', '@valerie.yt', 150000), pf('Instagram', '@valerie', 82000)]),
  sample(3, 'Guido Guilizzoni', 'Affiliate', '25-05-2025', [pf('YouTube', '@guido', 320000), pf('X', '@guido', 12000), pf('Instagram', '@guido.ig', 45000), pf('TikTok', '@guido.tt', 990000)]),
  sample(4, 'Mariah Maclachlan', 'Buzzer', '25-05-2025', [pf('TikTok', '@mariah', 5400)]),
  sample(5, 'Alexander Pierce', 'Celebrity', '25-05-2025', [pf('YouTube', '@alex', 1250000), pf('Instagram', '@alex', 2100000)]),
  sample(6, 'Nadia Putri', 'KOL', '02-06-2025', [pf('Instagram', '@nadiaputri', 61000)]),
  sample(7, 'Sarah Connor', 'KOS', '12-02-2025', [pf('Instagram', '@sarah', 9000)], false),
];
// Demo storage: keeps changes in this browser (localStorage) so a refresh does not lose them.
// When the backend is ready, replace load()/save() with API calls to the database.
const STORE_KEY = 'gridvoice-entry-demo';
const load = () => { try { return JSON.parse(localStorage.getItem(STORE_KEY)); } catch { return null; } };
const save = () => { try { localStorage.setItem(STORE_KEY, JSON.stringify(data)); } catch {} };
let data = load() || structuredClone(SAMPLE);
let tab = 'active', page = 1, sort = { key: 'created', dir: 'desc' }, editing = null, platformCtx = null;
let PER_PAGE = 10;
const dv = d => d.split('-').reverse().join(''); // DD-MM-YYYY → YYYYMMDD for sorting
const toast = msg => { const t = $('#gv-toast'); t.textContent = msg; t.hidden = false; clearTimeout(toast.t); toast.t = setTimeout(() => t.hidden = true, 3500); };
const fill = (sel, list, placeholder) => sel.innerHTML = (placeholder ? `<option value="">${placeholder}</option>` : '') + list.map(v => `<option>${v}</option>`).join('');
const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

function render() {
  save();
  const q = $('#ge-search').value.trim().toLowerCase(), type = $('#ge-filter').value;
  const rows = data.filter(d => d.active === (tab === 'active') && d.name.toLowerCase().includes(q) && (!type || d.type === type))
    .sort((a, b) => (sort.key === 'name' ? a.name.localeCompare(b.name) : dv(a[sort.key]).localeCompare(dv(b[sort.key])) || a.id - b.id) * (sort.dir === 'asc' ? 1 : -1));
  const pages = Math.max(1, Math.ceil(rows.length / PER_PAGE)); page = Math.min(page, pages);
  const shown = rows.slice((page - 1) * PER_PAGE, page * PER_PAGE);
  $('#ge-rows').innerHTML = shown.map(d => `<tr><td><button type="button" class="ge-name" data-edit="${d.id}">${esc(d.name)}</button></td><td>${d.type}</td><td>${d.created}</td><td>${d.updated}</td><td class="ge-right"><span class="ge-actions">${
    d.platforms.map((p, i) => `<button type="button" class="ge-pf" data-p="${p.platform}" data-pf="${d.id}:${i}" title="${p.platform} · ${esc(p.username)} · ${fmt(p.followers)} followers · ${p.tier} — click to edit" aria-label="Edit ${p.platform} for ${esc(d.name)}"><i class="bi ${LOGO[p.platform]}" aria-hidden="true"></i></button>`).join('')}${
    d.active ? (d.platforms.length < 4 ? `<button type="button" class="ge-icon" data-add="${d.id}" title="Add platform" aria-label="Add platform for ${esc(d.name)}">${I_PLUS}</button>` : '') + `<button type="button" class="ge-icon danger" data-del="${d.id}" title="Move to inactive" aria-label="Delete ${esc(d.name)}">${I_TRASH}</button>`
      : `<button type="button" class="ge-icon" data-restore="${d.id}" title="Restore" aria-label="Restore ${esc(d.name)}">${I_UNDO}</button>`}</span></td></tr>`).join('')
    || '<tr class="ge-empty"><td colspan="5">No entries found.</td></tr>';
  $('#ge-new').hidden = tab !== 'active'; // new entries always go to Active
  $('#ge-count-active').textContent = data.filter(d => d.active).length;
  $('#ge-count-inactive').textContent = data.filter(d => !d.active).length;
  $('#ge-info').textContent = rows.length ? `Showing ${(page - 1) * PER_PAGE + 1}–${(page - 1) * PER_PAGE + shown.length} of ${rows.length}` : '';
  document.querySelectorAll('[data-sort]').forEach(b => b.querySelector('.ge-arrow').textContent = b.dataset.sort === sort.key ? (sort.dir === 'asc' ? '▲' : '▼') : '');
  $('#ge-pages').innerHTML = `<button type="button" data-page="${page - 1}" ${page === 1 ? 'disabled' : ''} aria-label="Previous">‹</button>` +
    Array.from({ length: pages }, (_, i) => `<button type="button" data-page="${i + 1}" ${i + 1 === page ? 'aria-current="page"' : ''}>${i + 1}</button>`).join('') +
    `<button type="button" data-page="${page + 1}" ${page === pages ? 'disabled' : ''} aria-label="Next">›</button>`;
}

// Inline validation: error under the field (13px red), not a browser popup.
function validate(form) {
  let ok = true;
  form.querySelectorAll('.ge-err').forEach(e => e.remove());
  form.querySelectorAll('input:not([readonly]), select').forEach(el => {
    el.removeAttribute('aria-invalid');
    if (el.disabled || el.checkValidity()) return;
    ok = false; el.setAttribute('aria-invalid', 'true');
    const m = document.createElement('small'); m.className = 'ge-err';
    m.textContent = el.validity.valueMissing ? 'This field is required' : el.validity.typeMismatch ? 'Invalid email format' : el.validationMessage;
    el.after(m);
  });
  if (!ok) form.querySelector('[aria-invalid=true]').focus();
  return ok;
}

validate.clear = f => { f.querySelectorAll('.ge-err').forEach(e => e.remove()); f.querySelectorAll('[aria-invalid]').forEach(e => e.removeAttribute('aria-invalid')); };

// ---- Basic entry popup
const ef = $('#ge-entry-form');
fill($('#ge-country'), Object.keys(LOCATIONS));
const provinces = () => LOCATIONS[$('#ge-country').value] || {};
function syncCity(v) {
  const cities = provinces()[$('#ge-province').value], city = $('#ge-city');
  fill(city, cities || [], cities ? 'Select city' : 'Select province first');
  city.disabled = !cities; if (v) city.value = v;
}
function syncProvince(v, cityValue) { fill($('#ge-province'), Object.keys(provinces()), 'Select province'); if (v) $('#ge-province').value = v; syncCity(cityValue); }
$('#ge-country').addEventListener('change', () => syncProvince());
$('#ge-province').addEventListener('change', () => syncCity());
ef.querySelectorAll('[data-cat]').forEach(sel => {
  fill(sel, Object.keys(CATEGORIES), 'Select category');
  sel.addEventListener('change', () => fill(ef.elements[sel.dataset.cat], CATEGORIES[sel.value] || [], 'Select subcategory'));
});
function openEntry(d) {
  editing = d; ef.reset(); validate.clear(ef); $('#ge-entry-title').textContent = d ? 'Edit entry' : 'Create new entry';
  const v = d || { country: 'Indonesia' };
  ef.elements.country.value = v.country; syncProvince(v.province, v.city);
  ['cat1', 'cat2'].forEach(c => { ef.elements[c].value = v[c] || ''; ef.elements[c].dispatchEvent(new Event('change')); });
  if (d) ['name', 'dob', 'gender', 'type', 'cpName', 'cpPhone', 'cpEmail', 'sub1', 'sub2'].forEach(k => ef.elements[k].value = d[k] || '');
  $('#ge-entry').showModal();
}
ef.addEventListener('submit', e => {
  if (e.submitter?.value !== 'save') return;
  if (!validate(ef)) return e.preventDefault();
  const v = Object.fromEntries(new FormData(ef));
  if (editing) { Object.assign(editing, v, { updated: today() }); toast(`${v.name} updated.`); }
  else { data.push({ ...v, id: Date.now(), active: true, created: today(), updated: today(), platforms: [] }); tab = 'active'; sort = { key: 'created', dir: 'desc' }; page = 1; $('#ge-search').value = ''; $('#ge-filter').value = ''; syncTabs(); toast(`${v.name} added. Use + to add their platforms.`); }
  render();
});

// ---- Platform popup (tier auto-fills from followers)
const pfForm = $('#ge-platform-form');
const drawRatecard = (platform, rates = {}) => $('#ge-ratecard').innerHTML = (RATECARD[platform] || []).map(r =>
  `<label>${r}<input type="number" min="0" name="rate:${r}" value="${rates[r] ?? ''}" placeholder="0"></label>`).join('');
$('#ge-platform-select').addEventListener('change', e => drawRatecard(e.target.value));
$('#ge-followers').addEventListener('input', e => $('#ge-tier').value = tierOf(e.target.valueAsNumber));
function openPlatform(d, index) {
  const existing = d.platforms[index]; platformCtx = { d, index };
  const used = d.platforms.map(p => p.platform), options = existing ? [existing.platform] : Object.keys(RATECARD).filter(p => !used.includes(p));
  pfForm.reset(); validate.clear(pfForm); fill($('#ge-platform-select'), options);
  $('#ge-platform-select').disabled = !!existing;
  $('#ge-platform-title').textContent = existing ? `Edit ${existing.platform}` : 'Add platform';
  $('#ge-platform-who').textContent = d.name + (existing ? '' : ' · each platform can be added once');
  pfForm.elements.username.value = existing?.username || '';
  pfForm.elements.followers.value = existing?.followers ?? '';
  pfForm.elements.notes.value = existing?.notes || '';
  $('#ge-tier').value = existing?.tier || '';
  drawRatecard(options[0], existing?.rates);
  $('#ge-platform').showModal();
}
pfForm.addEventListener('submit', e => {
  if (e.submitter?.value !== 'save') return;
  if (!validate(pfForm)) return e.preventDefault();
  const { d, index } = platformCtx, fd = new FormData(pfForm), rates = {};
  for (const [k, v] of fd) if (k.startsWith('rate:') && v !== '') rates[k.slice(5)] = Number(v);
  const item = { platform: $('#ge-platform-select').value, username: fd.get('username'), followers: Number(fd.get('followers')), tier: $('#ge-tier').value, rates, notes: (fd.get('notes') || '').trim() };
  if (index == null) d.platforms.push(item); else d.platforms[index] = item;
  d.updated = today(); toast(`${item.platform} saved for ${d.name}.`); render();
});

// ---- Confirm popup (delete → inactive, restore)
let confirmAction;
function ask(title, text, action, danger) { const ok = $('#ge-confirm-ok'); ok.textContent = danger ? 'Delete' : 'Restore'; ok.classList.toggle('ge-danger', !!danger); $('#ge-confirm-title').textContent = title; $('#ge-confirm-text').textContent = text; confirmAction = action; $('#ge-confirm').showModal(); }
$('#ge-confirm-ok').addEventListener('click', () => { $('#ge-confirm').close(); confirmAction(); render(); });

// ---- Events
const byId = id => data.find(d => d.id == id);
document.querySelectorAll('[data-close]').forEach(b => b.addEventListener('click', () => b.closest('dialog').close()));
$('#ge-new').addEventListener('click', () => openEntry(null));
const syncTabs = () => document.querySelectorAll('[data-tab]').forEach(b => b.setAttribute('aria-selected', String(b.dataset.tab === tab)));
document.querySelectorAll('[data-tab]').forEach(b => b.addEventListener('click', () => { tab = b.dataset.tab; page = 1; syncTabs(); render(); }));
$('#ge-search').addEventListener('input', () => { page = 1; render(); });
$('#ge-filter').addEventListener('change', () => { page = 1; render(); });
document.querySelectorAll('[data-sort]').forEach(b => b.addEventListener('click', () => { const k = b.dataset.sort; sort = sort.key === k ? { key: k, dir: sort.dir === 'asc' ? 'desc' : 'asc' } : { key: k, dir: k === 'name' ? 'asc' : 'desc' }; page = 1; render(); }));
$('#ge-per').addEventListener('change', e => { PER_PAGE = +e.target.value; page = 1; render(); });
$('#ge-pages').addEventListener('click', e => { const b = e.target.closest('[data-page]'); if (b && !b.disabled) { page = +b.dataset.page; render(); } });
$('#ge-rows').addEventListener('click', e => {
  const t = e.target.closest('button'); if (!t) return;
  if (t.dataset.edit) openEntry(byId(t.dataset.edit));
  if (t.dataset.add) openPlatform(byId(t.dataset.add));
  if (t.dataset.pf) { const [id, i] = t.dataset.pf.split(':'); openPlatform(byId(id), +i); }
  if (t.dataset.del) { const d = byId(t.dataset.del); ask(`Delete ${d.name}?`, 'This entry will move to the Inactive tab. You can restore it later.', () => { d.active = false; toast(`${d.name} moved to Inactive.`); }, true); }
  if (t.dataset.restore) { const d = byId(t.dataset.restore); ask(`Restore ${d.name}?`, 'This entry will move back to the Active tab.', () => { d.active = true; toast(`${d.name} restored.`); }); }
});
render();
})();
