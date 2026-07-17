(function () {
  const textEncoder = new TextEncoder();
  const textDecoder = new TextDecoder();

  const crcTable = new Uint32Array(256);
  for (let i = 0; i < 256; i++) {
    let c = i;
    for (let k = 0; k < 8; k++) c = (c & 1) ? (0xedb88320 ^ (c >>> 1)) : (c >>> 1);
    crcTable[i] = c >>> 0;
  }

  function crc32(bytes) {
    let crc = 0xffffffff;
    for (let i = 0; i < bytes.length; i++) {
      crc = crcTable[(crc ^ bytes[i]) & 0xff] ^ (crc >>> 8);
    }
    return (crc ^ 0xffffffff) >>> 0;
  }

  function u16(value) {
    return [value & 0xff, (value >>> 8) & 0xff];
  }

  function u32(value) {
    return [value & 0xff, (value >>> 8) & 0xff, (value >>> 16) & 0xff, (value >>> 24) & 0xff];
  }

  function concatBytes(parts) {
    const total = parts.reduce((sum, part) => sum + part.length, 0);
    const result = new Uint8Array(total);
    let offset = 0;
    parts.forEach(part => {
      result.set(part, offset);
      offset += part.length;
    });
    return result;
  }

  function escapeXml(value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&apos;');
  }

  function normalizeCell(value) {
    if (value && typeof value === 'object' && !Array.isArray(value)) return value;
    return { v: value ?? '' };
  }

  function unescapeXml(value) {
    return String(value ?? '')
      .replace(/&lt;/g, '<')
      .replace(/&gt;/g, '>')
      .replace(/&quot;/g, '"')
      .replace(/&apos;/g, "'")
      .replace(/&amp;/g, '&');
  }

  function columnName(index) {
    let name = '';
    let number = index + 1;
    while (number > 0) {
      const mod = (number - 1) % 26;
      name = String.fromCharCode(65 + mod) + name;
      number = Math.floor((number - mod) / 26);
    }
    return name;
  }

  function columnIndex(cellRef) {
    const letters = String(cellRef || '').match(/[A-Z]+/i)?.[0] || 'A';
    return letters.toUpperCase().split('').reduce((sum, letter) => sum * 26 + letter.charCodeAt(0) - 64, 0) - 1;
  }

  function buildSheetXml(sheet) {
    const rows = sheet.rows || [];
    const cols = sheet.cols || [];
    const rowHeights = sheet.rowHeights || [];
    const freeze = sheet.freeze;
    const colsXml = cols.length
      ? `<cols>${cols.map((col, index) => `<col min="${index + 1}" max="${index + 1}" width="${Number(col.wch || 12)}" customWidth="1"/>`).join('')}</cols>`
      : '';
    const sheetViewsXml = freeze
      ? `<sheetViews><sheetView workbookViewId="0"><pane xSplit="${Number(freeze.xSplit || 0)}" ySplit="${Number(freeze.ySplit || 0)}" topLeftCell="${escapeXml(freeze.topLeftCell || 'A1')}" activePane="bottomRight" state="frozen"/></sheetView></sheetViews>`
      : '';
    const rowXml = rows.map((row, rowIndex) => {
      const height = rowHeights[rowIndex];
      const rowAttrs = height ? ` r="${rowIndex + 1}" ht="${Number(height)}" customHeight="1"` : ` r="${rowIndex + 1}"`;
      const cells = (row || []).map((value, colIndex) => {
        const cell = normalizeCell(value);
        const text = String(cell.v ?? '');
        const hasStyle = Number.isInteger(cell.s);
        if (!text && !hasStyle) return '';
        const ref = `${columnName(colIndex)}${rowIndex + 1}`;
        const style = hasStyle ? ` s="${cell.s}"` : '';
        return `<c r="${ref}"${style} t="inlineStr"><is><t xml:space="preserve">${escapeXml(text)}</t></is></c>`;
      }).join('');
      return `<row${rowAttrs}>${cells}</row>`;
    }).join('');
    const mergeXml = sheet.merges && sheet.merges.length
      ? `<mergeCells count="${sheet.merges.length}">${sheet.merges.map(merge => {
          const start = `${columnName(merge.s.c)}${merge.s.r + 1}`;
          const end = `${columnName(merge.e.c)}${merge.e.r + 1}`;
          return `<mergeCell ref="${start}:${end}"/>`;
        }).join('')}</mergeCells>`
      : '';

    return `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">${sheetViewsXml}${colsXml}<sheetData>${rowXml}</sheetData>${mergeXml}</worksheet>`;
  }

  function buildStylesXml() {
    return `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="6">
    <font><sz val="11"/><color rgb="FF1F2D3D"/><name val="Aptos"/></font>
    <font><b/><sz val="11"/><color rgb="FF1F2D3D"/><name val="Aptos"/></font>
    <font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Aptos"/></font>
    <font><b/><sz val="10"/><color rgb="FF2F6F66"/><name val="Aptos"/></font>
    <font><b/><sz val="10"/><color rgb="FF2F7D73"/><name val="Aptos"/></font>
    <font><b/><sz val="10"/><color rgb="FFB23B3B"/><name val="Aptos"/></font>
  </fonts>
  <fills count="9">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF3F8588"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFE7F6F6"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF3FAFA"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF8FBFB"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFEFF8F6"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFFF6E3"/><bgColor indexed="64"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFFCE8E8"/><bgColor indexed="64"/></patternFill></fill>
  </fills>
  <borders count="5">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border>
      <left style="thin"><color rgb="FFDCE8EA"/></left>
      <right style="thin"><color rgb="FFDCE8EA"/></right>
      <top style="thin"><color rgb="FFDCE8EA"/></top>
      <bottom style="thin"><color rgb="FFDCE8EA"/></bottom>
      <diagonal/>
    </border>
    <border>
      <left style="medium"><color rgb="FF009682"/></left>
      <right style="medium"><color rgb="FF009682"/></right>
      <top style="medium"><color rgb="FF009682"/></top>
      <bottom style="medium"><color rgb="FF009682"/></bottom>
      <diagonal/>
    </border>
    <border>
      <left style="medium"><color rgb="FFD48A00"/></left>
      <right style="medium"><color rgb="FFD48A00"/></right>
      <top style="medium"><color rgb="FFD48A00"/></top>
      <bottom style="medium"><color rgb="FFD48A00"/></bottom>
      <diagonal/>
    </border>
    <border>
      <left style="medium"><color rgb="FFC22D2D"/></left>
      <right style="medium"><color rgb="FFC22D2D"/></right>
      <top style="medium"><color rgb="FFC22D2D"/></top>
      <bottom style="medium"><color rgb="FFC22D2D"/></bottom>
      <diagonal/>
    </border>
  </borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="14">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>
    <xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="1" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment vertical="center"/></xf>
    <xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFill="1" applyBorder="1"><alignment vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="1" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="4" fillId="6" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="1" fillId="7" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="5" fillId="8" borderId="4" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="4" fillId="6" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="left" vertical="center"/></xf>
    <xf numFmtId="0" fontId="1" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
  </cellXfs>
  <cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>
</styleSheet>`;
  }

  function zipStore(files) {
    const localParts = [];
    const centralParts = [];
    let offset = 0;

    files.forEach(file => {
      const nameBytes = textEncoder.encode(file.name);
      const dataBytes = textEncoder.encode(file.content);
      const crc = crc32(dataBytes);
      const localHeader = new Uint8Array([
        ...u32(0x04034b50), ...u16(20), ...u16(0), ...u16(0), ...u16(0), ...u16(0),
        ...u32(crc), ...u32(dataBytes.length), ...u32(dataBytes.length),
        ...u16(nameBytes.length), ...u16(0)
      ]);
      localParts.push(localHeader, nameBytes, dataBytes);

      const centralHeader = new Uint8Array([
        ...u32(0x02014b50), ...u16(20), ...u16(20), ...u16(0), ...u16(0), ...u16(0), ...u16(0),
        ...u32(crc), ...u32(dataBytes.length), ...u32(dataBytes.length),
        ...u16(nameBytes.length), ...u16(0), ...u16(0), ...u16(0), ...u16(0),
        ...u32(0), ...u32(offset)
      ]);
      centralParts.push(centralHeader, nameBytes);
      offset += localHeader.length + nameBytes.length + dataBytes.length;
    });

    const centralStart = offset;
    const centralBytes = concatBytes(centralParts);
    const endRecord = new Uint8Array([
      ...u32(0x06054b50), ...u16(0), ...u16(0), ...u16(files.length), ...u16(files.length),
      ...u32(centralBytes.length), ...u32(centralStart), ...u16(0)
    ]);

    return concatBytes([...localParts, centralBytes, endRecord]);
  }

  function makeWorkbookFiles(sheets) {
    const sheetFiles = sheets.map((sheet, index) => ({
      name: `xl/worksheets/sheet${index + 1}.xml`,
      content: buildSheetXml(sheet)
    }));
    const sheetEntries = sheets.map((sheet, index) => `<sheet name="${escapeXml(sheet.name || `Sheet ${index + 1}`)}" sheetId="${index + 1}" r:id="rId${index + 1}"/>`).join('');
    const workbookRels = sheets.map((_, index) => `<Relationship Id="rId${index + 1}" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet${index + 1}.xml"/>`).join('');
    const overrides = sheets.map((_, index) => `<Override PartName="/xl/worksheets/sheet${index + 1}.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>`).join('');
    const styleRelId = sheets.length + 1;

    return [
      {
        name: '[Content_Types].xml',
        content: `<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>${overrides}</Types>`
      },
      {
        name: '_rels/.rels',
        content: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>'
      },
      {
        name: 'xl/workbook.xml',
        content: `<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>${sheetEntries}</sheets></workbook>`
      },
      {
        name: 'xl/_rels/workbook.xml.rels',
        content: `<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">${workbookRels}<Relationship Id="rId${styleRelId}" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>`
      },
      {
        name: 'xl/styles.xml',
        content: buildStylesXml()
      },
      ...sheetFiles
    ];
  }

  function downloadWorkbook(options) {
    const zip = zipStore(makeWorkbookFiles(options.sheets || []));
    const blob = new Blob([zip], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = options.filename || 'workbook.xlsx';
    document.body.appendChild(link);
    link.click();
    link.remove();
    URL.revokeObjectURL(url);
  }

  function findEndOfCentralDirectory(bytes) {
    for (let i = bytes.length - 22; i >= 0; i--) {
      if (bytes[i] === 0x50 && bytes[i + 1] === 0x4b && bytes[i + 2] === 0x05 && bytes[i + 3] === 0x06) return i;
    }
    throw new Error('Invalid XLSX file.');
  }

  async function inflateRaw(bytes) {
    if (typeof DecompressionStream === 'undefined') {
      throw new Error('This browser cannot read compressed XLSX files.');
    }
    const stream = new Blob([bytes]).stream().pipeThrough(new DecompressionStream('deflate-raw'));
    return new Uint8Array(await new Response(stream).arrayBuffer());
  }

  async function readZipEntries(arrayBuffer) {
    const bytes = new Uint8Array(arrayBuffer);
    const view = new DataView(arrayBuffer);
    const eocd = findEndOfCentralDirectory(bytes);
    const entryCount = view.getUint16(eocd + 10, true);
    const centralOffset = view.getUint32(eocd + 16, true);
    const entries = {};
    let ptr = centralOffset;

    for (let i = 0; i < entryCount; i++) {
      if (view.getUint32(ptr, true) !== 0x02014b50) throw new Error('Invalid XLSX directory.');
      const method = view.getUint16(ptr + 10, true);
      const compressedSize = view.getUint32(ptr + 20, true);
      const uncompressedSize = view.getUint32(ptr + 24, true);
      const nameLength = view.getUint16(ptr + 28, true);
      const extraLength = view.getUint16(ptr + 30, true);
      const commentLength = view.getUint16(ptr + 32, true);
      const localOffset = view.getUint32(ptr + 42, true);
      const name = textDecoder.decode(bytes.slice(ptr + 46, ptr + 46 + nameLength));

      const localNameLength = view.getUint16(localOffset + 26, true);
      const localExtraLength = view.getUint16(localOffset + 28, true);
      const dataStart = localOffset + 30 + localNameLength + localExtraLength;
      const compressed = bytes.slice(dataStart, dataStart + compressedSize);
      let data;
      if (method === 0) data = compressed;
      else if (method === 8) data = await inflateRaw(compressed);
      else throw new Error('Unsupported XLSX compression.');
      if (uncompressedSize && data.length !== uncompressedSize) data = data.slice(0, uncompressedSize);
      entries[name] = textDecoder.decode(data);

      ptr += 46 + nameLength + extraLength + commentLength;
    }

    return entries;
  }

  function parseSharedStrings(xml) {
    if (!xml) return [];
    return Array.from(xml.matchAll(/<si[\s\S]*?<\/si>/g)).map(match => {
      return Array.from(match[0].matchAll(/<t[^>]*>([\s\S]*?)<\/t>/g))
        .map(text => unescapeXml(text[1]))
        .join('');
    });
  }

  function attrValue(xml, name) {
    return String(xml || '').match(new RegExp(`${name}="([^"]*)"`))?.[1] || '';
  }

  function parseSheet(xml, sharedStrings) {
    const rows = [];
    Array.from(xml.matchAll(/<row[^>]*>([\s\S]*?)<\/row>/g)).forEach(rowMatch => {
      const rowXml = rowMatch[0];
      const rowNumber = Number(attrValue(rowXml, 'r')) || rows.length + 1;
      const row = rows[rowNumber - 1] || [];

      Array.from(rowXml.matchAll(/<c\b[^>]*>[\s\S]*?<\/c>/g)).forEach(cellMatch => {
        const cellXml = cellMatch[0];
        const ref = attrValue(cellXml, 'r');
        const type = attrValue(cellXml, 't');
        const col = columnIndex(ref);
        let value = '';

        if (type === 's') {
          const idx = Number(cellXml.match(/<v[^>]*>([\s\S]*?)<\/v>/)?.[1] || 0);
          value = sharedStrings[idx] || '';
        } else if (type === 'inlineStr') {
          value = Array.from(cellXml.matchAll(/<t[^>]*>([\s\S]*?)<\/t>/g)).map(match => unescapeXml(match[1])).join('');
        } else {
          value = unescapeXml(cellXml.match(/<v[^>]*>([\s\S]*?)<\/v>/)?.[1] || '');
        }

        row[col] = value;
      });

      rows[rowNumber - 1] = row;
    });
    return rows.map(row => row || []);
  }

  async function readFirstSheet(file) {
    const entries = await readZipEntries(await file.arrayBuffer());
    const sheetName = entries['xl/worksheets/sheet1.xml']
      ? 'xl/worksheets/sheet1.xml'
      : Object.keys(entries).find(name => /^xl\/worksheets\/sheet\d+\.xml$/.test(name));
    if (!sheetName) throw new Error('No worksheet found.');
    const sharedStrings = parseSharedStrings(entries['xl/sharedStrings.xml']);
    return parseSheet(entries[sheetName], sharedStrings);
  }

  window.ExcelTableTools = {
    downloadWorkbook,
    readFirstSheet
  };
})();
