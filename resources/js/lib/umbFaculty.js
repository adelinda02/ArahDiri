// Fakultas tiap prodi Universitas Mercu Buana (Jakarta) — hanya untuk tampilan pemilih prodi.
// Data prodinya tetap dari backend (katalog PDDikti); file ini cuma memberi label fakultas dan
// kata kunci pencarian (mis. peminatan) supaya mahasiswa UMB mudah menemukan prodinya.
// Sumber: mercubuana.ac.id/akademik/akreditasi-program-studi, Buku Panduan Program Sarjana dan Magister
// UMB 2024 (baa.mercubuana.ac.id), Panduan Akademik S1 Akuntansi FEB 2023 (akuntansi-feb.mercubuana.ac.id),
// dan halaman mata kuliah S1 Manajemen (manajemen-feb.mercubuana.ac.id).

const UMB_NAME = 'universitas mercu buana';

const FACULTIES = [
    { name: 'Fakultas Ekonomi dan Bisnis', programs: ['akuntansi', 'manajemen', 'manajemen perusahaan'] },
    { name: 'Fakultas Ilmu Komunikasi', programs: ['ilmu komunikasi'] },
    { name: 'Fakultas Ilmu Komputer', programs: ['teknik informatika', 'sistem informasi', 'sains data'] },
    { name: 'Fakultas Desain dan Seni Kreatif', programs: ['desain interior', 'desain komunikasi visual', 'desain produk'] },
    { name: 'Fakultas Psikologi', programs: ['psikologi'] },
    { name: 'Fakultas Teknik', programs: ['arsitektur', 'teknik sipil', 'teknik mesin', 'teknik elektro', 'teknik industri', 'pendidikan profesi arsitek', 'program profesi insinyur'] },
];

// Peminatan/sebutan populer yang sering dicari mahasiswa, menunjuk ke prodi resminya.
const ALIASES = {
    'ilmu komunikasi': 'fikom public relations humas hubungan masyarakat broadcasting penyiaran jurnalistik advertising periklanan marketing communication komunikasi pemasaran digital',
    'teknik informatika': 'fasilkom informatika ilmu komputer computer science',
    'sistem informasi': 'fasilkom information system',
    'desain komunikasi visual': 'dkv fdsk',
    'desain interior': 'fdsk',
    'desain produk': 'fdsk',
    'manajemen': 'feb bisnis',
    'akuntansi': 'feb',
    'psikologi': 'fpsi',
};

// Peminatan resmi per prodi (kunci: "nama prodi|jenjang"). Prodi lain tidak punya peminatan
// yang tercantum di dokumen resmi UMB, jadi hanya tampil sebagai prodi.
const PEMINATAN = {
    'ilmu komunikasi|S1': [
        { name: 'Public Relations', alias: 'hubungan masyarakat humas pr' },
        { name: 'Broadcasting', alias: 'penyiaran jurnalistik' },
        { name: 'Marketing Communication', alias: 'periklanan advertising marcomm komunikasi pemasaran' },
        { name: 'Digital Communication', alias: 'komunikasi digital media sosial' },
    ],
    'akuntansi|S1': [
        { name: 'Akuntansi Keuangan' },
        { name: 'Akuntansi Syariah' },
        { name: 'Perpajakan', alias: 'pajak taxation' },
        { name: 'Sistem Informasi Akuntansi', alias: 'sia' },
        { name: 'Pengauditan', alias: 'audit auditing' },
    ],
    'manajemen|S1': [
        { name: 'Manajemen Pemasaran', alias: 'marketing' },
        { name: 'Manajemen Sumber Daya Manusia', alias: 'msdm sdm hr human resource' },
        { name: 'Manajemen Keuangan', alias: 'finance' },
        { name: 'Manajemen Operasional', alias: 'operations operasi' },
        { name: 'Manajemen Pariwisata', alias: 'tourism' },
    ],
};

export const umbPeminatan = (programName, level) => PEMINATAN[norm(programName) + '|' + level] ?? [];

const facultyOf = new Map(FACULTIES.flatMap((f) => f.programs.map((p) => [p, f.name])));
const facultyOrder = new Map(FACULTIES.map((f, i) => [f.name, i]));
const norm = (s) => String(s ?? '').trim().toLowerCase();

export const isUmb = (campus) => norm(campus?.name) === UMB_NAME;

export const umbFaculty = (programName) => facultyOf.get(norm(programName)) ?? null;

export const umbSearchText = (programName) => {
    const key = norm(programName);
    return [umbFaculty(key), ALIASES[key]].filter(Boolean).join(' ').toLowerCase();
};

// Urutkan per fakultas (urutan di atas), lalu nama prodi, lalu jenjang. Prodi tak dikenal di akhir.
export const umbFacultyRank = (programName) => facultyOrder.get(umbFaculty(programName)) ?? FACULTIES.length;
