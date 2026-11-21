// Operator pages: confirm destructive actions and draw downloadable QR codes.
(() => {
  'use strict';
  document.addEventListener('submit', event => {
    const form = event.target.closest('form[data-confirm]');
    if (form && !window.confirm(form.dataset.confirm)) event.preventDefault();
  });

  function matrix(text) {
    if (qrcode.stringToBytesFuncs?.['UTF-8']) qrcode.stringToBytes = qrcode.stringToBytesFuncs['UTF-8'];
    const qr = qrcode(0, 'M');
    qr.addData(text); qr.make();
    const size = qr.getModuleCount();
    return { size, dark: (r, c) => qr.isDark(r, c) };
  }
  function svgMarkup(m, cell = 10, margin = 4) {
    const full = (m.size + margin * 2) * cell;
    let path = '';
    for (let r = 0; r < m.size; r++) for (let c = 0; c < m.size; c++) if (m.dark(r, c)) path += `M${(c + margin) * cell} ${(r + margin) * cell}h${cell}v${cell}h-${cell}z`;
    return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${full} ${full}" width="${full}" height="${full}" shape-rendering="crispEdges"><rect width="100%" height="100%" fill="#fff"/><path d="${path}" fill="#121212"/></svg>`;
  }
  function pngBlob(m, cell = 16, margin = 4) {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = (m.size + margin * 2) * cell;
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, canvas.width, canvas.height); ctx.fillStyle = '#121212';
    for (let r = 0; r < m.size; r++) for (let c = 0; c < m.size; c++) if (m.dark(r, c)) ctx.fillRect((c + margin) * cell, (r + margin) * cell, cell, cell);
    return new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
  }
  function save(blob, name) {
    const url = URL.createObjectURL(blob), link = document.createElement('a');
    link.href = url; link.download = name; document.body.append(link); link.click(); link.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
  }
  function qrCards() {
    const cards = document.querySelectorAll('[data-qr]');
    if (!cards.length) return;
    if (typeof qrcode !== 'function') { cards.forEach(card => { card.querySelector('.admin-qr-image').textContent = 'QR 도구를 불러오지 못했습니다.'; }); return; }
    cards.forEach(card => {
      const m = matrix(card.dataset.qr);
      card.querySelector('.admin-qr-image').innerHTML = svgMarkup(m, 6);
      card.querySelectorAll('[data-qr-download]').forEach(button => button.addEventListener('click', async () => {
        if (button.dataset.qrDownload === 'svg') save(new Blob([svgMarkup(m)], { type: 'image/svg+xml' }), `${card.dataset.name}.svg`);
        else save(await pngBlob(m), `${card.dataset.name}.png`);
      }));
    });
  }
  document.addEventListener('DOMContentLoaded', qrCards);
})();
