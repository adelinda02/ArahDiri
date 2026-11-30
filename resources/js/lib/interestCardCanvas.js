// Menggambar "Kartu minat" ke <canvas> untuk diunduh sebagai PNG, tanpa library.
// Dipakai modal Kartu Minat. Warna mengikuti token RIASEC & tema biru ArahDiri.
import { RIASEC_COLORS } from './riasec';

export const SIZES = {
    story: { w: 1080, h: 1920, card: { x: 72, y: 330, w: 936, h: 1260 } },
    feed: { w: 1080, h: 1080, card: { x: 48, y: 48, w: 984, h: 984 } },
};

function roundRectPath(ctx, x, y, w, h, r) {
    const rr = Math.min(r, w / 2, h / 2);
    ctx.beginPath();
    ctx.moveTo(x + rr, y);
    ctx.arcTo(x + w, y, x + w, y + h, rr);
    ctx.arcTo(x + w, y + h, x, y + h, rr);
    ctx.arcTo(x, y + h, x, y, rr);
    ctx.arcTo(x, y, x + w, y, rr);
    ctx.closePath();
}

function wrap(ctx, text, maxW) {
    const words = String(text).split(/\s+/);
    const lines = [];
    let line = '';
    for (const w of words) {
        const test = line ? line + ' ' + w : w;
        if (ctx.measureText(test).width > maxW && line) { lines.push(line); line = w; }
        else line = test;
    }
    if (line) lines.push(line);
    return lines;
}

const FONT = '"Plus Jakarta Sans", system-ui, sans-serif';

/** Pastikan bobot font yang dipakai sudah dimuat sebelum menggambar teks. */
export async function ensureFonts() {
    if (!document.fonts) return;
    try {
        await Promise.all([
            document.fonts.load('800 76px "Plus Jakarta Sans"'),
            document.fonts.load('700 34px "Plus Jakarta Sans"'),
            document.fonts.load('600 36px "Plus Jakarta Sans"'),
        ]);
        await document.fonts.ready;
    } catch (e) { /* abaikan, pakai fallback sistem */ }
}

export function drawInterestCard(canvas, data, format = 'story') {
    const S = SIZES[format] ?? SIZES.story;
    canvas.width = S.w;
    canvas.height = S.h;
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, S.w, S.h);

    // Latar gradien biru.
    const bg = ctx.createLinearGradient(0, 0, S.w, S.h);
    bg.addColorStop(0, '#16467a');
    bg.addColorStop(1, '#1D70B8');
    ctx.fillStyle = bg;
    ctx.fillRect(0, 0, S.w, S.h);

    const c = S.card;
    // Kartu biru.
    roundRectPath(ctx, c.x, c.y, c.w, c.h, 48);
    ctx.fillStyle = '#204692';
    ctx.fill();

    // Lingkaran dekoratif (putih 8%), dipangkas ke kartu.
    ctx.save();
    roundRectPath(ctx, c.x, c.y, c.w, c.h, 48);
    ctx.clip();
    ctx.fillStyle = 'rgba(255,255,255,0.08)';
    ctx.beginPath(); ctx.arc(c.x + c.w - 40, c.y + 70, 190, 0, Math.PI * 2); ctx.fill();
    ctx.beginPath(); ctx.arc(c.x + c.w * 0.4, c.y + c.h + 40, 150, 0, Math.PI * 2); ctx.fill();
    ctx.restore();

    const pad = 72;
    const left = c.x + pad;
    const maxW = c.w - pad * 2;
    let y = c.y + pad + 20;
    ctx.textBaseline = 'alphabetic';
    ctx.textAlign = 'left';

    // Label kapital.
    ctx.font = `700 28px ${FONT}`;
    ctx.fillStyle = 'rgba(255,255,255,0.8)';
    if ('letterSpacing' in ctx) ctx.letterSpacing = '3px';
    ctx.fillText('KARTU MINAT ARAHDIRI', left, y);
    if ('letterSpacing' in ctx) ctx.letterSpacing = '0px';
    y += 64;

    // Julukan besar (bisa 2 baris).
    const nickSize = format === 'feed' ? 66 : 78;
    ctx.font = `800 ${nickSize}px ${FONT}`;
    ctx.fillStyle = '#ffffff';
    const nickLines = wrap(ctx, data.nickname, maxW);
    for (const ln of nickLines) { y += nickSize; ctx.fillText(ln, left, y); y += 8; }
    y += 18;

    // Nama · jenjang.
    ctx.font = `600 34px ${FONT}`;
    ctx.fillStyle = 'rgba(255,255,255,0.85)';
    const person = [data.name, data.level].filter(Boolean).join('  ·  ');
    if (person) { y += 34; ctx.fillText(person, left, y); }
    y += 56;

    // Tiga tile huruf.
    const tile = 118, gap = 22;
    const order = (data.order || []).slice(0, 3);
    order.forEach((t, i) => {
        const tx = left + i * (tile + gap);
        const col = RIASEC_COLORS[t] || { tile: '#E6F1FB', ink: '#0C447C' };
        roundRectPath(ctx, tx, y, tile, tile, 28);
        ctx.fillStyle = col.tile; ctx.fill();
        ctx.fillStyle = col.ink;
        ctx.font = `800 58px ${FONT}`;
        ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
        ctx.fillText(t, tx + tile / 2, y + tile / 2 + 2);
        ctx.textAlign = 'left'; ctx.textBaseline = 'alphabetic';
    });
    y += tile + 64;

    // Deskripsi.
    ctx.font = `600 37px ${FONT}`;
    ctx.fillStyle = 'rgba(255,255,255,0.92)';
    const descLines = wrap(ctx, data.description, maxW);
    for (const ln of descLines) { y += 50; ctx.fillText(ln, left, y); }
    y += 46;

    // Kotak rekomendasi.
    if (data.rec) {
        const boxH = 104;
        roundRectPath(ctx, left, y, maxW, boxH, 22);
        ctx.fillStyle = 'rgba(255,255,255,0.12)';
        ctx.fill();
        // Ikon toga.
        ctx.save();
        ctx.translate(left + 34, y + boxH / 2 - 16);
        ctx.scale(1.5, 1.5);
        ctx.strokeStyle = '#ffffff';
        ctx.lineWidth = 1.8;
        ctx.lineJoin = 'round';
        ctx.lineCap = 'round';
        ctx.stroke(new Path2D('M22 10 12 5 2 10l10 5 10-5Z'));
        ctx.stroke(new Path2D('M6 12v5c3.5 2.7 8.5 2.7 12 0v-5'));
        ctx.restore();
        ctx.font = `600 34px ${FONT}`;
        ctx.fillStyle = '#ffffff';
        const recText = `Cocok: ${data.rec.label} · ${data.rec.pct}%`;
        const recLines = wrap(ctx, recText, maxW - 120);
        const ty = y + boxH / 2 - (recLines.length - 1) * 21 + 12;
        recLines.forEach((ln, i) => ctx.fillText(ln, left + 96, ty + i * 42));
        y += boxH + 40;
    }

    // Footer di dasar kartu.
    ctx.font = `600 30px ${FONT}`;
    ctx.fillStyle = 'rgba(255,255,255,0.75)';
    ctx.fillText('arahdiri.biz.id', left, c.y + c.h - 56);

    return canvas;
}
