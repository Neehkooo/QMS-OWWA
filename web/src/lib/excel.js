// Reads duty officer names from an Excel (.xlsx) or CSV file.
// No external library: .xlsx is a ZIP file, so we unzip it with the browser
// DecompressionStream and read the first worksheet XML.

function xmlUnescape(s) {
  return String(s).replace(/&(#x[0-9a-fA-F]+|#\d+|amp|lt|gt|quot|apos);/g, (m, e) => {
    if (e === 'amp') return '&'
    if (e === 'lt') return '<'
    if (e === 'gt') return '>'
    if (e === 'quot') return '"'
    if (e === 'apos') return "'"
    if (e[1] === 'x' || e[1] === 'X') return String.fromCodePoint(parseInt(e.slice(2), 16))
    return String.fromCodePoint(parseInt(e.slice(1), 10))
  })
}

function colIndex(ref) {
  const m = /^([A-Z]+)/i.exec(ref || '')
  if (!m) return -1
  let n = 0
  for (const ch of m[1].toUpperCase()) n = n * 26 + (ch.charCodeAt(0) - 64)
  return n - 1
}

function parseSharedStrings(xml) {
  const out = []
  const siRe = /<si\b[^>]*>([\s\S]*?)<\/si>/g
  let m
  while ((m = siRe.exec(xml))) {
    const inner = m[1].replace(/<rPh\b[\s\S]*?<\/rPh>/g, '')
    let text = ''
    const tRe = /<t\b[^>]*>([\s\S]*?)<\/t>/g
    let t
    while ((t = tRe.exec(inner))) text += t[1]
    out.push(xmlUnescape(text))
  }
  return out
}

function parseSheetRows(xml, shared) {
  const rows = []
  const rowRe = /<row\b[^>]*>([\s\S]*?)<\/row>/g
  let rm
  while ((rm = rowRe.exec(xml))) {
    const cells = []
    const cellRe = /<c\b([^>]*?)\/>|<c\b([^>]*?)>([\s\S]*?)<\/c>/g
    let cm
    let auto = 0
    while ((cm = cellRe.exec(rm[1]))) {
      const attrs = cm[1] || cm[2] || ''
      const inner = cm[3] || ''
      const refM = /\br="([^"]+)"/.exec(attrs)
      const tM = /\bt="([^"]+)"/.exec(attrs)
      const type = tM ? tM[1] : ''
      let idx = refM ? colIndex(refM[1]) : auto
      if (idx < 0) idx = auto
      auto = idx + 1
      let val = ''
      if (type === 'inlineStr') {
        let text = ''
        const tRe = /<t\b[^>]*>([\s\S]*?)<\/t>/g
        let t
        while ((t = tRe.exec(inner))) text += t[1]
        val = xmlUnescape(text)
      } else {
        const vM = /<v\b[^>]*>([\s\S]*?)<\/v>/.exec(inner)
        const raw = vM ? xmlUnescape(vM[1]) : ''
        val = type === 's' ? (shared[Number(raw)] || '') : raw
      }
      val = String(val).trim()
      if (val !== '') cells[idx] = val
    }
    if (cells.some((x) => x !== undefined && x !== '')) {
      const width = Math.max(cells.length, 1)
      rows.push(Array.from({ length: width }, (_, i) => cells[i] || ''))
    }
  }
  return rows
}

async function unzip(bytes) {
  const dv = new DataView(bytes.buffer, bytes.byteOffset, bytes.byteLength)
  const u16 = (p) => dv.getUint16(p, true)
  const u32 = (p) => dv.getUint32(p, true)
  let eocd = -1
  for (let i = bytes.length - 22; i >= Math.max(0, bytes.length - 65557); i--) {
    if (u32(i) === 0x06054b50) { eocd = i; break }
  }
  if (eocd < 0) throw new Error('This is not a valid .xlsx file.')
  const count = u16(eocd + 10)
  let off = u32(eocd + 16)
  const files = {}
  for (let n = 0; n < count; n++) {
    if (off + 46 > bytes.length || u32(off) !== 0x02014b50) break
    const method = u16(off + 10)
    const compSize = u32(off + 20)
    const nameLen = u16(off + 28)
    const extraLen = u16(off + 30)
    const commentLen = u16(off + 32)
    const localOff = u32(off + 42)
    const name = new TextDecoder().decode(bytes.subarray(off + 46, off + 46 + nameLen))
    files[name] = { method, compSize, localOff }
    off += 46 + nameLen + extraLen + commentLen
  }
  return { bytes, dv, u16, u32, files }
}

async function readEntry(zip, name) {
  const f = zip.files[name]
  if (!f) return null
  const { bytes, dv, u16, u32 } = zip
  if (u32(f.localOff) !== 0x04034b50) throw new Error('The .xlsx file is damaged.')
  const nLen = u16(f.localOff + 26)
  const eLen = u16(f.localOff + 28)
  const start = f.localOff + 30 + nLen + eLen
  const data = bytes.subarray(start, start + f.compSize)
  if (f.method === 0) return new TextDecoder().decode(data)
  if (f.method !== 8) throw new Error('This .xlsx file uses an unsupported compression method.')
  if (typeof DecompressionStream === 'undefined') {
    throw new Error('This browser cannot open .xlsx files. Save the Excel file as CSV and import that instead.')
  }
  const stream = new Blob([data]).stream().pipeThrough(new DecompressionStream('deflate-raw'))
  const out = await new Response(stream).arrayBuffer()
  return new TextDecoder().decode(out)
}

function resolveTarget(target) {
  const t = String(target || '').replace(/\\/g, '/').replace(/^\.?\//, '')
  if (t.startsWith('/')) return t.slice(1)
  if (t.startsWith('xl/')) return t
  return 'xl/' + t
}

// Returns every worksheet in workbook order: [{ name, path }].
async function listWorksheets(zip) {
  const workbookXml = await readEntry(zip, 'xl/workbook.xml')
  const relsXml = await readEntry(zip, 'xl/_rels/workbook.xml.rels')
  const out = []
  if (workbookXml && relsXml) {
    const rels = {}
    const relRe = /<Relationship\b([^>]*?)\/?>/g
    let rm
    while ((rm = relRe.exec(relsXml))) {
      const id = /\bId="([^"]+)"/.exec(rm[1])
      const target = /\bTarget="([^"]+)"/.exec(rm[1])
      if (id && target) rels[id[1]] = resolveTarget(xmlUnescape(target[1]))
    }
    const sheetRe = /<sheet\b([^>]*?)\/?>/g
    let sm
    while ((sm = sheetRe.exec(workbookXml))) {
      const nameM = /\bname="([^"]*)"/.exec(sm[1])
      const ridM = /\br:id="([^"]+)"/.exec(sm[1])
      const path = ridM ? rels[ridM[1]] : null
      if (path && zip.files[path]) {
        out.push({ name: nameM ? xmlUnescape(nameM[1]) : path, path })
      }
    }
  }
  if (out.length) return out
  // Fallback: read every worksheet file found in the ZIP.
  return Object.keys(zip.files)
    .filter((n) => /^xl\/worksheets\/sheet\d+\.xml$/i.test(n))
    .sort((a, b) => {
      const na = Number((/sheet(\d+)\.xml$/i.exec(a) || [])[1] || 0)
      const nb = Number((/sheet(\d+)\.xml$/i.exec(b) || [])[1] || 0)
      return na - nb
    })
    .map((path) => ({ name: path, path }))
}

async function readXlsxSheets(file) {
  const bytes = new Uint8Array(await file.arrayBuffer())
  const zip = await unzip(bytes)
  const sharedXml = await readEntry(zip, 'xl/sharedStrings.xml')
  const shared = sharedXml ? parseSharedStrings(sharedXml) : []
  const sheets = await listWorksheets(zip)
  if (!sheets.length) throw new Error('No worksheet was found in this .xlsx file.')
  const out = []
  for (const sheet of sheets) {
    const sheetXml = await readEntry(zip, sheet.path)
    if (!sheetXml) throw new Error(`Could not read worksheet "${sheet.name}" in this .xlsx file.`)
    out.push({ name: sheet.name, rows: parseSheetRows(sheetXml, shared) })
  }
  return out
}

function detectDelimiter(text) {
  const line = text.split(/\r?\n/)[0] || ''
  const counts = { ',': 0, ';': 0, '\t': 0 }
  let inQ = false
  for (const c of line) {
    if (c === '"') inQ = !inQ
    else if (!inQ && c in counts) counts[c]++
  }
  if (counts['\t'] > counts[','] && counts['\t'] > counts[';']) return '\t'
  if (counts[';'] > counts[',']) return ';'
  return ','
}

function parseCsv(text) {
  const clean = String(text).replace(/^\uFEFF/, '')
  const delim = detectDelimiter(clean)
  const rows = []
  let row = []
  let field = ''
  let inQ = false
  for (let i = 0; i < clean.length; i++) {
    const c = clean[i]
    if (inQ) {
      if (c === '"') {
        if (clean[i + 1] === '"') { field += '"'; i++ }
        else inQ = false
      } else field += c
    } else if (c === '"') {
      inQ = true
    } else if (c === delim) {
      row.push(field)
      field = ''
    } else if (c === '\n' || c === '\r') {
      if (c === '\r' && clean[i + 1] === '\n') i++
      row.push(field)
      field = ''
      rows.push(row)
      row = []
    } else {
      field += c
    }
  }
  if (field !== '' || row.length) {
    row.push(field)
    rows.push(row)
  }
  return rows
}

// Builds [{ name, designation }] from raw rows. The first row is skipped when
// it looks like a header ("Name", "Duty Officer", "Designation", ...).
export function parseOfficerRows(rawRows) {
  const rows = (rawRows || []).map((r) => (r || []).map((c) => String(c ?? '').trim()))
  const nonEmpty = rows.filter((r) => r.some((c) => c !== ''))
  if (!nonEmpty.length) return []

  let nameCol = 0
  let desigCol = -1
  let start = 0
  const hdr = nonEmpty[0].map((c) => c.toLowerCase())
  const hdrNameIdx = hdr.findIndex((c) => /name|officer|employee/.test(c) && !/designation/.test(c))
  if (hdr.some((c) => /^(name|full ?name|fullname|duty officer|officer|employee name)$/.test(c))) {
    nameCol = hdrNameIdx >= 0 ? hdrNameIdx : 0
    const dIdx = hdr.findIndex((c, i) => i !== nameCol && /designation|position|role|title/.test(c))
    desigCol = dIdx
    start = 1
  } else {
    const firstNonEmpty = nonEmpty[0].findIndex((c) => c !== '')
    nameCol = firstNonEmpty >= 0 ? firstNonEmpty : 0
    desigCol = nonEmpty[0].findIndex((c, i) => i > nameCol && c !== '')
  }

  const out = []
  const seen = new Set()
  for (let i = start; i < nonEmpty.length; i++) {
    const row = nonEmpty[i]
    const name = String(row[nameCol] || '').replace(/\s+/g, ' ').trim().toUpperCase()
    if (!name) continue
    if (/^(name|full ?name|fullname|duty officer)$/i.test(name)) continue
    if (seen.has(name)) continue
    seen.add(name)
    const designation = desigCol >= 0 ? String(row[desigCol] || '').replace(/\s+/g, ' ').trim() : ''
    out.push({ name: name.slice(0, 150), designation: designation.slice(0, 150) })
  }
  return out
}

export async function parseDutyOfficerFile(file) {
  const name = String(file?.name || '').toLowerCase()
  let sheets
  if (name.endsWith('.xlsx')) {
    // Read every worksheet, so files with separate sheets (for example
    // "Male" and "Female") import all names.
    sheets = await readXlsxSheets(file)
  } else if (name.endsWith('.csv') || name.endsWith('.txt')) {
    sheets = [{ name: 'CSV', rows: parseCsv(await file.text()) }]
  } else if (name.endsWith('.xls')) {
    throw new Error('Old .xls files are not supported. Open the file in Excel, save it as .xlsx or CSV, then import again.')
  } else {
    throw new Error('Please choose an Excel file (.xlsx) or a CSV file.')
  }

  const out = []
  const seen = new Set()
  for (const sheet of sheets) {
    for (const officer of parseOfficerRows(sheet.rows)) {
      const key = officer.name
      if (seen.has(key)) continue
      seen.add(key)
      out.push(officer)
    }
  }
  return out
}
