"""Bangun ulang dokumen serah terima dari Markdown.

    pip install markdown pypdf reportlab
    python docs/serah-terima/build_docs.py

md -> HTML (+CSS) -> Chrome headless (PDF) -> nomor halaman; manual juga ke DOCX lewat PhpWord.
Path Chrome bisa diganti lewat variabel lingkungan CHROME.
"""
import io, os, re, subprocess, sys, pathlib, tempfile
import markdown
from pypdf import PdfReader, PdfWriter
from reportlab.pdfgen import canvas
from reportlab.lib.colors import HexColor

ROOT = pathlib.Path(__file__).resolve().parents[2]
DOCS = ROOT / "docs"
OUT = DOCS / "serah-terima"
TMP = pathlib.Path(tempfile.gettempdir()) / "sitlakeb-docs-build"
TMP.mkdir(exist_ok=True)
CHROME = os.environ.get("CHROME", r"C:\Program Files\Google\Chrome\Application\chrome.exe")

CSS = """
@page { size: A4; margin: 20mm 18mm 20mm 18mm; }
* { box-sizing: border-box; }
body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 10pt; line-height: 1.5; color: #1f2937; }
h1 { font-size: 20pt; color: #0f5132; border-bottom: 2px solid #0f5132; padding-bottom: 4px; margin-top: 0; }
h1.part { page-break-before: always; font-size: 18pt; text-align: center; border: none; background: #e8f3ee; padding: 10px; margin-top: 0; }
h2 { font-size: 14pt; color: #0f5132; margin-top: 18pt; page-break-after: avoid; }
h2.chapter { page-break-before: always; }
h3 { font-size: 11pt; color: #111827; margin-top: 12pt; page-break-after: avoid; }
table { border-collapse: collapse; width: 100%; margin: 6pt 0 10pt; font-size: 8.8pt; page-break-inside: auto; }
tr { page-break-inside: avoid; }
th { background: #e8f3ee; color: #0f5132; text-align: left; }
th, td { border: 1px solid #cbd5e1; padding: 4px 6px; vertical-align: top; }
code { font-family: Consolas, monospace; font-size: 8.6pt; background: #f1f5f9; padding: 0 2px; border-radius: 2px; overflow-wrap: break-word; }
pre { background: #f8fafc; border: 1px solid #e2e8f0; padding: 8px; font-size: 8pt; line-height: 1.3; white-space: pre-wrap; page-break-inside: avoid; }
pre code { background: none; padding: 0; }
blockquote { margin: 8pt 0; padding: 6pt 10pt; background: #fff8e1; border-left: 3px solid #d97706; }
blockquote p { margin: 3pt 0; }
img { max-width: 100%; border: 1px solid #cbd5e1; margin: 6pt 0; page-break-inside: avoid; }
hr { display: none; }
ul.check { list-style: none; padding-left: 4px; }
.cover { height: 250mm; display: flex; flex-direction: column; justify-content: center; text-align: center; page-break-after: always; }
.cover .org { font-size: 12pt; letter-spacing: .5px; color: #374151; }
.cover .title { font-size: 30pt; font-weight: 700; color: #0f5132; margin: 18mm 0 4mm; }
.cover .sub { font-size: 13pt; color: #374151; }
.cover .doc { font-size: 18pt; margin-top: 14mm; font-weight: 600; }
.cover table { width: 60%; margin: 22mm auto 0; font-size: 10pt; }
.cover td { border: none; border-bottom: 1px solid #e5e7eb; text-align: left; }
.toc { page-break-after: always; }
.toc ol, .toc ul { line-height: 1.9; }
body.ba { font-size: 10pt; line-height: 1.4; }
body.ba table { font-size: 9pt; }
body.ba td { padding: 4px 6px !important; }
body.ba h1 { text-align: center; border: none; font-size: 16pt; }
body.ba table td { padding: 6px; }
"""

LIST = re.compile(r"^(\d+\.|-|\*) ")

def add_list_gaps(text):
    """python-markdown butuh baris kosong sebelum daftar; tambahkan di luar blok kode."""
    out, fence = [], False
    for line in text.split("\n"):
        if line.startswith("```"):
            fence = not fence
        elif not fence and LIST.match(line) and out and out[-1].strip() \
                and not LIST.match(out[-1].lstrip()) and not out[-1].startswith((" ", "|")):
            out.append("")
        out.append(line)
    return "\n".join(out)

def md_to_html(text):
    text = add_list_gaps(text)
    text = re.sub(r"^- \[ \] ", "- ☐ ", text, flags=re.M)
    html = markdown.markdown(text, extensions=["tables", "fenced_code", "sane_lists"])
    html = html.replace("<ul>\n<li>☐", '<ul class="check">\n<li>☐')
    return html

def cover(doc_title, rows):
    trs = "".join(f"<tr><td>{k}</td><td>{v}</td></tr>" for k, v in rows)
    return f"""<div class="cover">
<div class="org">PEMERINTAH KOTA BEKASI<br>DINAS TENAGA KERJA</div>
<div class="title">SITLAKEB TKA</div>
<div class="sub">Sistem Informasi Pelaporan dan Monitoring<br>Tenaga Kerja Asing</div>
<div class="doc">{doc_title}</div>
<table>{trs}</table></div>"""

def render(name, body_html, body_class=""):
    html = f"""<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">
<base href="{DOCS.as_uri()}/"><style>{CSS}</style></head>
<body class="{body_class}">{body_html}</body></html>"""
    src = TMP / f"{name}.html"
    src.write_text(html, encoding="utf-8")
    raw = TMP / f"{name}.raw.pdf"
    subprocess.run([CHROME, "--headless=new", "--disable-gpu", "--no-pdf-header-footer",
                    "--allow-file-access-from-files", f"--print-to-pdf={raw}", src.as_uri()],
                   check=True, capture_output=True, timeout=180)
    return raw, html

def number_pages(raw, out, label, skip_first=True):
    writer = PdfWriter(clone_from=str(raw))
    total = len(writer.pages)
    for i, page in enumerate(writer.pages):
        if not (skip_first and i == 0):
            w, h = float(page.mediabox.width), float(page.mediabox.height)
            buf = io.BytesIO(); c = canvas.Canvas(buf, pagesize=(w, h))
            c.setFont("Helvetica", 8); c.setFillColor(HexColor("#6b7280"))
            c.drawString(51, 28, label)
            c.drawRightString(w - 51, 28, f"Halaman {i + 1} dari {total}")
            c.save(); buf.seek(0)
            page.merge_page(PdfReader(buf).pages[0])
    writer.add_metadata({"/Title": label, "/Author": "SITLAKEB TKA"})
    with open(out, "wb") as f: writer.write(f)
    return total

def manual():
    text = (DOCS / "MANUAL_BOOK.md").read_text(encoding="utf-8")
    # buang judul + tabel info + daftar isi markdown (diganti sampul & daftar isi HTML)
    body = text.split("# BAGIAN A", 1)[1]
    intro = text.split("## Cara Membaca Dokumen Ini", 1)[1].split("\n---\n", 1)[0]
    toc = text.split("## Daftar Isi", 1)[1].split("\n---\n", 1)[0]
    html = md_to_html("# BAGIAN A" + body)
    html = re.sub(r"<h1>(BAGIAN [ABC][^<]*)</h1>", r'<h1 class="part">\1</h1>', html)
    # Versi & tanggal diambil dari tabel di awal MANUAL_BOOK.md agar tidak perlu diubah di dua tempat
    versi = re.search(r"\|\s*Versi dokumen\s*\|\s*([^|]+?)\s*\|", text).group(1)
    tanggal = re.search(r"\|\s*Tanggal\s*\|\s*([^|]+?)\s*\|", text).group(1)
    head = cover("MANUAL BOOK", [("Versi dokumen", versi), ("Tanggal", tanggal),
                                 ("Teknologi", "PHP 8.4, CodeIgniter 3, MySQL 8"),
                                 ("Disusun oleh", "Agun Syaifullah")])
    head += f'<div class="toc"><h1>Daftar Isi</h1>{md_to_html(toc)}<h2>Cara Membaca Dokumen Ini</h2>{md_to_html(intro)}</div>'
    raw, full = render("manual", head + html)
    n = number_pages(raw, OUT / "Manual_Book_SITLAKEB_TKA.pdf", "Manual Book SITLAKEB TKA — v" + versi.split()[0])
    return n, head + html

def checklist():
    text = (DOCS / "KEAMANAN_SERVER.md").read_text(encoding="utf-8")
    html = md_to_html(text)
    head = cover("CHECKLIST KEAMANAN<br>&amp; HASIL PENGUJIAN", [("Tanggal", "15 Desember 2026"),
             ("Acuan", "OWASP Top 10, ASVS, WSTG, ISO/IEC 27001, NIST CSF")])
    raw, _ = render("checklist", head + html)
    return number_pages(raw, OUT / "Checklist_Keamanan_SITLAKEB_TKA.pdf", "Checklist Keamanan SITLAKEB TKA")

def berita_acara():
    html = md_to_html((OUT / "BERITA_ACARA.md").read_text(encoding="utf-8"))
    raw, _ = render("ba", html, "ba")
    return number_pages(raw, OUT / "Berita_Acara_Serah_Terima_SITLAKEB_TKA.pdf",
                        "Berita Acara Serah Terima SITLAKEB TKA", skip_first=False)

def docx(body_md):
    import html as H
    h = md_to_html(body_md)
    def pre(m):
        lines = H.unescape(re.sub(r"</?code[^>]*>", "", m.group(1))).rstrip("\n").split("\n")
        return "".join('<p style="font-family: Consolas; font-size: 8pt; background-color: #F1F5F9;">'
                       + (H.escape(l).replace(" ", "&nbsp;") or "&nbsp;") + "</p>" for l in lines)
    h = re.sub(r"<pre>(.*?)</pre>", pre, h, flags=re.S)
    h = re.sub(r"<code>(.*?)</code>", r'<span style="font-family: Consolas; color: #0F5132;">\1</span>', h)
    h = re.sub(r"<blockquote>\s*(.*?)\s*</blockquote>",
               lambda m: m.group(1).replace("<p>", '<p style="background-color: #FFF8E1;">'), h, flags=re.S)
    h = re.sub(r'<img alt="([^"]*)" src="([^"]+)" />',
               lambda m: f'<img src="{(DOCS / m.group(2)).as_posix()}" width="600" />', h)
    h = h.replace("<table>", '<table style="width: 100%; border: 1px #CBD5E1 solid;">')
    h = h.replace("<th>", '<th style="background-color: #E8F3EE; border: 1px #CBD5E1 solid;">')
    h = h.replace("<td>", '<td style="border: 1px #CBD5E1 solid;">')
    h = h.replace("&rarr;", "→")
    src = TMP / "manual_docx.html"; src.write_text(h, encoding="utf-8")
    out = OUT / "Manual_Book_SITLAKEB_TKA.docx"
    r = subprocess.run(["php", str(pathlib.Path(__file__).parent / "make_docx.php"), str(src), str(out)],
                       capture_output=True, text=True)
    print("docx", r.stdout.strip(), r.stderr.strip()[-800:])

if __name__ == "__main__":
    md = (DOCS / "MANUAL_BOOK.md").read_text(encoding="utf-8")
    docx(md.split("## Cara Membaca Dokumen Ini", 1)[0].split("---", 1)[0].split("\n", 1)[0] and
         "## Cara Membaca Dokumen Ini" + md.split("## Cara Membaca Dokumen Ini", 1)[1].split("\n---\n", 1)[0]
         + "\n\n" + "# BAGIAN A" + md.split("# BAGIAN A", 1)[1])
    n, manual_html = manual()
    (TMP / "manual_for_docx.html").write_text(manual_html, encoding="utf-8")
    print("manual pages", n)
    print("checklist pages", checklist())
    print("berita acara pages", berita_acara())
