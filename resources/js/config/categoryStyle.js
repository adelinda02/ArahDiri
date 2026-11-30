// Gaya ikon kartu katalog per kategori (hanya tampilan, tidak mengubah data/props).
// Setiap entri: { icon, bg, fg }
//   icon = isi <svg> bergaya garis (viewBox 0 0 24 24, stroke currentColor) untuk <LineIcon :paths>
//   bg   = warna latar kotak ikon, fg = warna garis ikon.
// Pakai: getCategoryStyle('jurusan' | 'karier' | 'kampus' | 'smk', nilai)

const I = {
    book: '<path d="M4 19.5V5a2 2 0 0 1 2-2h13v15H6a2 2 0 0 0-2 2v-.5Z"/><path d="M6 21h13v-3M9 7h6M9 11h4"/>',
    trend: '<path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 6-6"/><path d="M15 8h5v5"/>',
    library: '<path d="M4 4h3v16H4zM9 4h3v16H9z"/><path d="m14.5 5.2 2.9-.8 3.6 15-2.9.8z"/>',
    heartPulse: '<path d="M19.5 13.6 12 21l-7.5-7.4A5 5 0 0 1 12 6.6a5 5 0 0 1 7.5 7Z"/><path d="M3.5 12h4l1.5-2.5 3 5 1.5-2.5h3"/>',
    atom: '<circle cx="12" cy="12" r="1.2"/><path d="M20.2 20.2c2-2-.6-7.8-5.8-13S5.8 1.8 3.8 3.8s.6 7.8 5.8 13 12.6 5.4 10.6 3.4Z"/><path d="M15.7 15.7c-5.3 5.2-10 7.4-12 5.4s.3-6.7 5.5-12 10-7.4 12-5.4-.3 6.7-5.5 12Z"/>',
    cap: '<path d="m22 10-10-5-10 5 10 5 10-5Z"/><path d="M6 12v5c3.5 2.7 8.5 2.7 12 0v-5M22 10v6"/>',
    sprout: '<path d="M12 21v-8"/><path d="M12 13c0-4-3-7-8-7 0 4 3 7 8 7Z"/><path d="M12 13c0-3.5 2.5-6 7-6 0 3.5-2.5 6-7 6Z"/>',
    palette: '<path d="M12 3a9 9 0 1 0 0 18c1 0 1.7-.8 1.7-1.7 0-.5-.2-.9-.5-1.2-.3-.3-.5-.7-.5-1.2 0-.9.8-1.7 1.7-1.7H16a5 5 0 0 0 5-5C21 6.5 17 3 12 3Z"/><circle cx="7.5" cy="10.5" r="1"/><circle cx="10.5" cy="7" r="1"/><circle cx="15" cy="7.5" r="1"/>',
    users: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20v-1A5 5 0 0 1 7.5 14h3a5 5 0 0 1 5 5v1"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18.5 14a5 5 0 0 1 3 4.6V20"/>',
    wrench: '<path d="M14.7 6.3a4 4 0 0 0 5.3 5.3l-9.2 9.2a2.1 2.1 0 0 1-3-3l9.2-9.2a4 4 0 0 1-2.3-2.3Z"/><path d="M14.7 6.3 17.5 3.5a4 4 0 0 1 3 3L17.7 9.3"/>',
    shield: '<path d="M12 3 4 6v6c0 4.5 3.4 8 8 9 4.6-1 8-4.5 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/>',
    briefcase: '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18"/>',
    award: '<circle cx="12" cy="9" r="6"/><path d="m8.5 14 -1.5 7 5-3 5 3-1.5-7"/>',
    clipboard: '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M9 10h6M9 14h6M9 18h3"/>',
    bag: '<path d="M5 8h14l-1 13H6L5 8Z"/><path d="M9 10V6a3 3 0 0 1 6 0v4"/>',
    hammer: '<path d="m15 12-8.4 8.4a2 2 0 0 1-2.8-2.8L12.2 9"/><path d="m18 15 4-4-5.5-5.5a4 4 0 0 0-5.7 0L9.5 6.8l5 5"/>',
    cog: '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M2 12h3M19 12h3M4.9 19.1 7 17M17 7l2.1-2.1"/>',
    hardHat: '<path d="M3 18h18v-2a9 9 0 0 0-18 0v2Z"/><path d="M10 7v5M14 7v5M10 7a2 2 0 0 1 4 0"/>',
    landmark: '<path d="m3 9 9-6 9 6H3Z"/><path d="M4 21h16M5 18h14M6 10v8M10 10v8M14 10v8M18 10v8"/>',
    flask: '<path d="M9 3h6M10 3v6L4.5 18.5A1.7 1.7 0 0 0 6 21h12a1.7 1.7 0 0 0 1.5-2.5L14 9V3"/><path d="M7 15h10"/>',
    bookOpen: '<path d="M2 5h6a4 4 0 0 1 4 4v11a3 3 0 0 0-3-3H2z"/><path d="M22 5h-6a4 4 0 0 0-4 4v11a3 3 0 0 1 3-3h7z"/>',
    building: '<rect x="4" y="3" width="16" height="18" rx="1.5"/><path d="M9 21v-4h6v4M8 7h2M14 7h2M8 11h2M14 11h2"/>',
    zap: '<path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z"/>',
    monitor: '<rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/><path d="m9 9-2 1.5L9 12M15 9l2 1.5L15 12"/>',
    anchor: '<circle cx="12" cy="5" r="2"/><path d="M12 7v14M8 11h8"/><path d="M4 14a8 8 0 0 0 16 0"/>',
    plane: '<path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2Z"/>',
    chart: '<path d="M3 20h18"/><rect x="5" y="12" width="3" height="6" rx=".8"/><rect x="10.5" y="8" width="3" height="10" rx=".8"/><rect x="16" y="4" width="3" height="14" rx=".8"/>',
};

// Palet: latar pastel + garis tegas (kontras cukup di tema terang & gelap).
const C = {
    amber: { bg: '#fdf0dc', fg: '#9a5b13' },
    green: { bg: '#e6f4dc', fg: '#3f7d1f' },
    coral: { bg: '#fde6df', fg: '#b2442a' },
    red: { bg: '#fde4e6', fg: '#c0283c' },
    violet: { bg: '#ece8fd', fg: '#5b45c9' },
    blue: { bg: '#e1eefb', fg: '#1d63b0' },
    teal: { bg: '#dcf3ec', fg: '#147a5c' },
    pink: { bg: '#fce4ef', fg: '#b4316f' },
    cyan: { bg: '#dcf1f7', fg: '#11718d' },
    stone: { bg: '#efebe5', fg: '#5d5348' },
    indigo: { bg: '#e5e8fb', fg: '#3a46b0' },
    orange: { bg: '#feeadb', fg: '#bd5410' },
    slate: { bg: '#e4e9ef', fg: '#334b66' },
    olive: { bg: '#eff0d8', fg: '#6a6b12' },
};
const s = (icon, color) => ({ icon: I[icon], ...C[color] });

export const CATEGORY_STYLE = {
    // Bidang jurusan (kolom "field" katalog prodi).
    jurusan: {
        Agama: s('book', 'amber'),
        Ekonomi: s('trend', 'green'),
        Humaniora: s('library', 'coral'),
        Kesehatan: s('heartPulse', 'red'),
        MIPA: s('atom', 'violet'),
        Pendidikan: s('cap', 'blue'),
        Pertanian: s('sprout', 'teal'),
        Seni: s('palette', 'pink'),
        Sosial: s('users', 'cyan'),
        Teknik: s('wrench', 'stone'),
    },
    // Golongan pokok KBJI = digit pertama kode jabatan.
    karier: {
        0: s('shield', 'slate'),
        1: s('briefcase', 'indigo'),
        2: s('award', 'blue'),
        3: s('wrench', 'cyan'),
        4: s('clipboard', 'amber'),
        5: s('bag', 'pink'),
        6: s('sprout', 'green'),
        7: s('hammer', 'orange'),
        8: s('cog', 'violet'),
        9: s('hardHat', 'stone'),
    },
    // Bentuk perguruan tinggi (dibaca dari awal nama kampus).
    kampus: {
        Universitas: s('landmark', 'blue'),
        Institut: s('flask', 'violet'),
        Politeknik: s('cog', 'orange'),
        'Sekolah Tinggi': s('cap', 'teal'),
        'Akademi Komunitas': s('users', 'green'),
        Akademi: s('bookOpen', 'amber'),
    },
    // Bidang keahlian SMK (Kepmendikbudristek 244/M/2024).
    smk: {
        'Teknologi Konstruksi dan Bangunan': s('building', 'stone'),
        'Teknologi Manufaktur dan Rekayasa': s('cog', 'slate'),
        'Energi dan Pertambangan': s('zap', 'amber'),
        'Teknologi Informasi': s('monitor', 'blue'),
        'Kesehatan dan Pekerjaan Sosial': s('heartPulse', 'red'),
        'Agribisnis dan Agriteknologi': s('sprout', 'green'),
        Kemaritiman: s('anchor', 'cyan'),
        'Bisnis dan Manajemen': s('chart', 'indigo'),
        Pariwisata: s('plane', 'teal'),
        'Seni dan Ekonomi Kreatif': s('palette', 'pink'),
    },
};

const FALLBACK = {
    jurusan: s('cap', 'blue'),
    karier: s('briefcase', 'blue'),
    kampus: s('landmark', 'blue'),
    smk: s('cog', 'blue'),
};

// Ubah nilai mentah dari data menjadi kunci kategori.
const KEY = {
    jurusan: (v) => v,
    karier: (v) => String(v ?? '').charAt(0), // kode KBJI → golongan pokok
    kampus: (v) => {
        const name = String(v ?? '').toLowerCase();
        return Object.keys(CATEGORY_STYLE.kampus).find((k) => name.startsWith(k.toLowerCase()) || name.includes(k.toLowerCase() + ' '));
    },
    smk: (v) => v,
};

/** @returns {{ icon: string, bg: string, fg: string }} */
export function getCategoryStyle(type, value) {
    const key = KEY[type]?.(value);
    return CATEGORY_STYLE[type]?.[key] ?? FALLBACK[type] ?? FALLBACK.jurusan;
}

/** Nilai CSS custom property untuk kotak ikon. */
export const categoryVars = (style) => ({ '--cat-bg': style.bg, '--cat-fg': style.fg });
