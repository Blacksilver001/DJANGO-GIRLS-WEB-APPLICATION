// Verified ISO/IEC 18004 QR Code SVG Generator (Byte mode, EC Level M, Versions 1-6)
(function (global) {
  const EXP = new Uint8Array(512);
  const LOG = new Uint8Array(256);
  let x = 1;
  for (let i = 0; i < 255; i++) {
    EXP[i] = x;
    LOG[x] = i;
    x <<= 1;
    if (x & 0x100) x ^= 0x11d;
  }
  for (let i = 255; i < 512; i++) EXP[i] = EXP[i - 255];

  function gfMul(a, b) {
    return a === 0 || b === 0 ? 0 : EXP[LOG[a] + LOG[b]];
  }

  function rsEncode(data, n) {
    let g = [1];
    for (let i = 0; i < n; i++) {
      const ng = new Array(g.length + 1).fill(0);
      for (let j = 0; j < g.length; j++) {
        ng[j] ^= g[j];
        ng[j + 1] ^= gfMul(g[j], EXP[i]);
      }
      g = ng;
    }
    const rem = data.slice().concat(new Array(n).fill(0));
    for (let i = 0; i < data.length; i++) {
      const coef = rem[i];
      if (coef !== 0) {
        for (let j = 0; j < g.length; j++) rem[i + j] ^= gfMul(g[j], coef);
      }
    }
    return rem.slice(data.length);
  }

  const SPECS = [
    [1, 21, 16, 10, 1, []],
    [2, 25, 28, 16, 1, [6, 18]],
    [3, 29, 44, 26, 1, [6, 22]],
    [4, 33, 64, 18, 2, [6, 26]],
    [5, 37, 86, 24, 2, [6, 30]],
    [6, 41, 108, 16, 4, [6, 34]],
  ];
  const FMT_M = [0x5412, 0x5125, 0x5e7c, 0x5b4b, 0x45f9, 0x40ce, 0x4f97, 0x4aa0];

  function makeQrMatrix(text) {
    const raw = Array.from(new TextEncoder().encode(text));
    const spec = SPECS.find((s) => raw.length <= s[2] - 2);
    if (!spec) throw new Error('URL exceeds 106 bytes.');
    const [ver, size, totalData, ecLen, blocks, align] = spec;

    const bits = [0, 1, 0, 0];
    for (let i = 7; i >= 0; i--) bits.push((raw.length >> i) & 1);
    for (const b of raw) {
      for (let i = 7; i >= 0; i--) bits.push((b >> i) & 1);
    }
    const term = Math.min(4, totalData * 8 - bits.length);
    for (let i = 0; i < term; i++) bits.push(0);
    while (bits.length % 8 !== 0) bits.push(0);

    const cw = [];
    for (let i = 0; i < bits.length; i += 8) {
      let v = 0;
      for (let j = 0; j < 8; j++) v = (v << 1) | bits[i + j];
      cw.push(v);
    }
    const pad = [0xec, 0x11];
    let pi = 0;
    while (cw.length < totalData) cw.push(pad[pi++ % 2]);

    const bsize = totalData / blocks;
    const dblocks = [];
    const ecblocks = [];
    for (let i = 0; i < blocks; i++) {
      const db = cw.slice(i * bsize, (i + 1) * bsize);
      dblocks.push(db);
      ecblocks.push(rsEncode(db, ecLen));
    }
    const finalCw = [];
    for (let i = 0; i < bsize; i++) for (const db of dblocks) finalCw.push(db[i]);
    for (let i = 0; i < ecLen; i++) for (const eb of ecblocks) finalCw.push(eb[i]);

    const mat = Array.from({ length: size }, () => new Array(size).fill(-1));
    const func = Array.from({ length: size }, () => new Array(size).fill(false));

    function setFn(r, c, v) {
      if (r >= 0 && r < size && c >= 0 && c < size) {
        mat[r][c] = v;
        func[r][c] = true;
      }
    }

    function placeFinder(r0, c0) {
      for (let r = -1; r <= 7; r++) {
        for (let c = -1; c <= 7; c++) {
          if (r0 + r >= 0 && r0 + r < size && c0 + c >= 0 && c0 + c < size) {
            const out = ((r === 0 || r === 6) && c >= 0 && c <= 6) || ((c === 0 || c === 6) && r >= 0 && r <= 6);
            const inn = r >= 2 && r <= 4 && c >= 2 && c <= 4;
            setFn(r0 + r, c0 + c, out || inn ? 1 : 0);
          }
        }
      }
    }

    placeFinder(0, 0);
    placeFinder(0, size - 7);
    placeFinder(size - 7, 0);

    for (let i = 8; i < size - 8; i++) {
      const b = i % 2 === 0 ? 1 : 0;
      setFn(6, i, b);
      setFn(i, 6, b);
    }
    setFn(4 * ver + 9, 8, 1);

    for (const ar of align) {
      for (const ac of align) {
        if (func[ar][ac]) continue;
        for (let dr = -2; dr <= 2; dr++) {
          for (let dc = -2; dc <= 2; dc++) {
            setFn(ar + dr, ac + dc, Math.abs(dr) === 2 || Math.abs(dc) === 2 || (dr === 0 && dc === 0) ? 1 : 0);
          }
        }
      }
    }

    for (let i = 0; i < 9; i++) {
      if (!func[8][i]) { func[8][i] = true; mat[8][i] = 0; }
      if (!func[i][8]) { func[i][8] = true; mat[i][8] = 0; }
    }
    for (let i = 0; i < 8; i++) {
      if (!func[8][size - 1 - i]) { func[8][size - 1 - i] = true; mat[8][size - 1 - i] = 0; }
      if (!func[size - 1 - i][8]) { func[size - 1 - i][8] = true; mat[size - 1 - i][8] = 0; }
    }

    const allBits = [];
    for (const byte of finalCw) {
      for (let b = 7; b >= 0; b--) allBits.push((byte >> b) & 1);
    }
    let bi = 0;
    let up = true;
    for (let col = size - 1; col > 0; col -= 2) {
      if (col === 6) col -= 1;
      for (let idx = 0; idx < size; idx++) {
        const r = up ? size - 1 - idx : idx;
        for (const dc of [0, -1]) {
          const c = col + dc;
          if (!func[r][c]) {
            mat[r][c] = bi < allBits.length ? allBits[bi++] : 0;
          }
        }
      }
      up = !up;
    }

    let bestPen = Infinity;
    let bestMat = null;
    for (let mask = 0; mask < 8; mask++) {
      const m = mat.map((row) => row.slice());
      for (let r = 0; r < size; r++) {
        for (let c = 0; c < size; c++) {
          if (func[r][c]) continue;
          const cond =
            mask === 0 ? (r + c) % 2 === 0 :
            mask === 1 ? r % 2 === 0 :
            mask === 2 ? c % 3 === 0 :
            mask === 3 ? (r + c) % 3 === 0 :
            mask === 4 ? (Math.floor(r / 2) + Math.floor(c / 3)) % 2 === 0 :
            mask === 5 ? ((r * c) % 2 + (r * c) % 3) === 0 :
            mask === 6 ? (((r * c) % 2 + (r * c) % 3) % 2) === 0 :
            (((r + c) % 2 + (r * c) % 3) % 2) === 0;
          if (cond) m[r][c] ^= 1;
        }
      }
      const f = FMT_M[mask];
      const c1 = [[8,0],[8,1],[8,2],[8,3],[8,4],[8,5],[8,7],[8,8],[7,8],[5,8],[4,8],[3,8],[2,8],[1,8],[0,8]];
      const c2 = [[size-1,8],[size-2,8],[size-3,8],[size-4,8],[size-5,8],[size-6,8],[size-7,8],[8,size-8],[8,size-7],[8,size-6],[8,size-5],[8,size-4],[8,size-3],[8,size-2],[8,size-1]];
      for (let i = 0; i < 15; i++) {
        const bit = (f >> (14 - i)) & 1;
        m[c1[i][0]][c1[i][1]] = bit;
        m[c2[i][0]][c2[i][1]] = bit;
      }

      let pen = 0;
      for (let r = 0; r < size; r++) {
        let run = 1;
        for (let c = 1; c < size; c++) {
          if (m[r][c] === m[r][c - 1]) run++;
          else { if (run >= 5) pen += 3 + (run - 5); run = 1; }
        }
        if (run >= 5) pen += 3 + (run - 5);
      }
      for (let c = 0; c < size; c++) {
        let run = 1;
        for (let r = 1; r < size; r++) {
          if (m[r][c] === m[r - 1][c]) run++;
          else { if (run >= 5) pen += 3 + (run - 5); run = 1; }
        }
        if (run >= 5) pen += 3 + (run - 5);
      }
      for (let r = 0; r < size - 1; r++) {
        for (let c = 0; c < size - 1; c++) {
          if (m[r][c] === m[r][c + 1] && m[r][c] === m[r + 1][c] && m[r][c] === m[r + 1][c + 1]) pen += 3;
        }
      }
      if (pen < bestPen) {
        bestPen = pen;
        bestMat = m;
      }
    }
    return bestMat;
  }

  function renderQrSvg(text, pxSize) {
    const m = makeQrMatrix(text);
    const n = m.length;
    const q = 4;
    const dim = n + q * 2;
    let rects = '';
    for (let r = 0; r < n; r++) {
      for (let c = 0; c < n; c++) {
        if (m[r][c]) rects += `<rect x="${c + q}" y="${r + q}" width="1" height="1"/>`;
      }
    }
    const s = pxSize || 220;
    return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${dim} ${dim}" width="${s}" height="${s}"><rect width="${dim}" height="${dim}" fill="#ffffff"/><g fill="#0f172a">${rects}</g></svg>`;
  }

  function downloadQrPng(text, filename, pxSize) {
    const m = makeQrMatrix(text);
    const n = m.length;
    const q = 4;
    const dim = n + q * 2;
    const scale = Math.max(4, Math.floor((pxSize || 360) / dim));
    const canvas = document.createElement('canvas');
    canvas.width = dim * scale;
    canvas.height = dim * scale;
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = '#0f172a';
    for (let r = 0; r < n; r++) {
      for (let c = 0; c < n; c++) {
        if (m[r][c]) ctx.fillRect((c + q) * scale, (r + q) * scale, scale, scale);
      }
    }
    const a = document.createElement('a');
    a.href = canvas.toDataURL('image/png');
    a.download = filename;
    a.click();
  }

  global.DG_QR = { renderQrSvg, downloadQrPng };
})(window);
