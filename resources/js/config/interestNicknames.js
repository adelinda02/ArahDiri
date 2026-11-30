// Julukan & frasa deskripsi berdasarkan kode minat (hanya tampilan).
// Julukan dipetakan dari 2 huruf teratas (30 kombinasi). Frasa per tipe dipakai
// untuk menyusun deskripsi kartu minat dari tiga huruf teratas.

export const NICKNAMES = {
    RI: 'Si Pemecah Teknis', RA: 'Si Perajin Kreatif', RS: 'Si Teknisi Ramah', RE: 'Si Praktisi Penggerak', RC: 'Si Teknisi Teliti',
    IR: 'Si Analis Praktis', IA: 'Si Penjelajah Ide', IS: 'Si Peneliti Peduli', IE: 'Si Analis Visioner', IC: 'Si Peneliti Teliti',
    AR: 'Si Kreator Terampil', AI: 'Si Kreator Analitis', AS: 'Si Kreator Inspiratif', AE: 'Si Kreator Visioner', AC: 'Si Kreator Rapi',
    SR: 'Si Pembina Praktis', SI: 'Si Pembina Analitis', SA: 'Si Pembina Kreatif', SE: 'Si Penggerak Komunitas', SC: 'Si Pembina Teratur',
    ER: 'Si Penggerak Lapangan', EI: 'Si Pemimpin Strategis', EA: 'Si Pemimpin Kreatif', ES: 'Si Pemimpin Suportif', EC: 'Si Pemimpin Terstruktur',
    CR: 'Si Teliti Praktis', CI: 'Si Penata Analitis', CA: 'Si Penata Kreatif', CS: 'Si Penata Suportif', CE: 'Si Pengatur Strategis',
};

// Frasa singkat per tipe untuk merangkai deskripsi kartu (urut sesuai peringkat).
export const PHRASE = {
    R: 'sigap mengeksekusi di lapangan',
    I: 'cermat menganalisis masalah',
    A: 'berani berkreasi',
    S: 'hangat merangkul orang',
    E: 'percaya diri memimpin',
    C: 'teliti menjaga keteraturan',
};

/** Julukan dari urutan huruf (sudah ter-sort). Fallback: "Tipe {kode}". */
export function getNickname(order = []) {
    const code = order.join('');
    const key = code.slice(0, 2);
    return NICKNAMES[key] ?? `Tipe ${code || '-'}`;
}

/** Deskripsi 1 kalimat gabungan dari tiga huruf teratas (kapital di awal). */
export function buildCardDescription(order = []) {
    const parts = order.slice(0, 3).map((t) => PHRASE[t]).filter(Boolean);
    if (!parts.length) return '';
    const joined = parts.length > 1 ? `${parts.slice(0, -1).join(', ')}, dan ${parts[parts.length - 1]}` : parts[0];
    return joined.charAt(0).toUpperCase() + joined.slice(1) + '.';
}
