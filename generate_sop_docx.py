import os
import docx
from docx.enum.section import WD_ORIENT
from docx.shared import Cm, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_ALIGN_VERTICAL
from docx.oxml import OxmlElement, parse_xml
from docx.oxml.ns import nsdecls, qn
from PIL import Image, ImageDraw, ImageFont

# -------------------------------------------------------------
# XML Helper Functions for Table Styling
# -------------------------------------------------------------
def set_cell_background(cell, hex_color):
    shading_elm = parse_xml(f'<w:shd {nsdecls("w")} w:fill="{hex_color}"/>')
    cell._tc.get_or_add_tcPr().append(shading_elm)

def set_cell_margins(cell, top=100, bottom=100, left=150, right=150):
    tcPr = cell._tc.get_or_add_tcPr()
    tcMar = OxmlElement('w:tcMar')
    for m, val in [('top', top), ('bottom', bottom), ('left', left), ('right', right)]:
        node = OxmlElement(f'w:{m}')
        node.set(qn('w:w'), str(val))
        node.set(qn('w:type'), 'dxa')
        tcMar.append(node)
    tcPr.append(tcMar)

def set_table_borders(table, color="333333", sz="4", val="single"):
    tblPr = table._tbl.tblPr
    borders = parse_xml(
        f'<w:tblBorders {nsdecls("w")}>'
        f'  <w:top w:val="{val}" w:sz="{sz}" w:space="0" w:color="{color}"/>'
        f'  <w:bottom w:val="{val}" w:sz="{sz}" w:space="0" w:color="{color}"/>'
        f'  <w:left w:val="{val}" w:sz="{sz}" w:space="0" w:color="{color}"/>'
        f'  <w:right w:val="{val}" w:sz="{sz}" w:space="0" w:color="{color}"/>'
        f'  <w:insideH w:val="{val}" w:sz="{sz}" w:space="0" w:color="{color}"/>'
        f'  <w:insideV w:val="{val}" w:sz="{sz}" w:space="0" w:color="{color}"/>'
        f'</w:tblBorders>'
    )
    tblPr.append(borders)

def make_cell_vertical_center(cell):
    tcPr = cell._tc.get_or_add_tcPr()
    vAlign = OxmlElement('w:vAlign')
    vAlign.set(qn('w:val'), 'center')
    tcPr.append(vAlign)

# -------------------------------------------------------------
# Flowchart Drawer using Pillow
# -------------------------------------------------------------
# 6 Lanes: 0=Pegawai, 1=Verifikator, 2=PPK, 3=Bendahara, 4=PPSPM, 5=KPPN
# Width: 1080px (180px per lane), Height: 110px
LANE_W = 180
IMG_W = 1080
IMG_H = 110

FONT_PATH = "C:/Windows/Fonts/calibri.ttf"
FONT_BOLD_PATH = "C:/Windows/Fonts/calibrib.ttf"

try:
    font_main = ImageFont.truetype(FONT_PATH, 14)
    font_bold = ImageFont.truetype(FONT_BOLD_PATH, 14)
    font_small = ImageFont.truetype(FONT_PATH, 12)
    font_small_bold = ImageFont.truetype(FONT_BOLD_PATH, 12)
except:
    font_main = ImageFont.load_default()
    font_bold = ImageFont.load_default()
    font_small = ImageFont.load_default()
    font_small_bold = ImageFont.load_default()

def get_lane_cx(lane_idx):
    return int((lane_idx + 0.5) * LANE_W)

def create_base_lane_image():
    img = Image.new('RGB', (IMG_W, IMG_H), color='white')
    draw = ImageDraw.Draw(img)
    # Draw vertical divider lines for the 6 lanes
    for i in range(1, 6):
        x = i * LANE_W
        for y in range(0, IMG_H, 6):
            draw.line([(x, y), (x, min(y + 3, IMG_H))], fill='#D0D0D0', width=1)
    return img, draw

def draw_arrow(draw, start, end, label=None, label_pos="above"):
    x1, y1 = start
    x2, y2 = end
    draw.line([(x1, y1), (x2, y2)], fill='#222222', width=2)
    # Draw arrowhead
    if x1 == x2: # vertical
        if y2 > y1: # down
            draw.polygon([(x2, y2), (x2 - 5, y2 - 8), (x2 + 5, y2 - 8)], fill='#222222')
        else: # up
            draw.polygon([(x2, y2), (x2 - 5, y2 + 8), (x2 + 5, y2 + 8)], fill='#222222')
    elif y1 == y2: # horizontal
        if x2 > x1: # right
            draw.polygon([(x2, y2), (x2 - 8, y2 - 5), (x2 - 8, y2 + 5)], fill='#222222')
        else: # left
            draw.polygon([(x2, y2), (x2 + 8, y2 - 5), (x2 + 8, y2 + 5)], fill='#222222')
    
    if label:
        mx = (x1 + x2) // 2
        my = (y1 + y2) // 2
        bbox = font_small.getbbox(label)
        tw = bbox[2] - bbox[0]
        th = bbox[3] - bbox[1]
        ly = my - th - 4 if label_pos == "above" else my + 4
        lx = mx - tw // 2
        draw.text((lx, ly), label, fill='#111111', font=font_small_bold)

def draw_elbow_arrow(draw, points, label=None):
    # points is list of (x,y)
    for i in range(len(points) - 1):
        if i == len(points) - 2:
            draw_arrow(draw, points[i], points[i+1])
        else:
            draw.line([points[i], points[i+1]], fill='#222222', width=2)
    if label and len(points) >= 2:
        mx = (points[0][0] + points[1][0]) // 2
        my = (points[0][1] + points[1][1]) // 2
        bbox = font_small.getbbox(label)
        tw = bbox[2] - bbox[0]
        draw.text((mx - tw // 2, my - 16), label, fill='#C0392B', font=font_small_bold)

def draw_terminal(draw, cx, cy, text="Mulai", w=110, h=38, bg="#FFFFFF"):
    x1, y1 = cx - w // 2, cy - h // 2
    x2, y2 = cx + w // 2, cy + h // 2
    draw.rounded_rectangle([(x1, y1), (x2, y2)], radius=18, outline='#111111', fill=bg, width=2)
    bbox = font_bold.getbbox(text)
    tw = bbox[2] - bbox[0]
    th = bbox[3] - bbox[1]
    draw.text((cx - tw // 2, cy - th // 2 - 2), text, fill='#111111', font=font_bold)

def draw_process(draw, cx, cy, text="Proses", w=130, h=40, bg="#FFFFFF"):
    x1, y1 = cx - w // 2, cy - h // 2
    x2, y2 = cx + w // 2, cy + h // 2
    draw.rectangle([(x1, y1), (x2, y2)], outline='#111111', fill=bg, width=2)
    bbox = font_main.getbbox(text)
    tw = bbox[2] - bbox[0]
    th = bbox[3] - bbox[1]
    draw.text((cx - tw // 2, cy - th // 2 - 2), text, fill='#111111', font=font_main)

def draw_diamond(draw, cx, cy, text="ACC?", w=100, h=44, bg="#FFFFFF"):
    rx, ry = w // 2, h // 2
    pts = [(cx, cy - ry), (cx + rx, cy), (cx, cy + ry), (cx - rx, cy)]
    draw.polygon(pts, outline='#111111', fill=bg, width=2)
    bbox = font_bold.getbbox(text)
    tw = bbox[2] - bbox[0]
    th = bbox[3] - bbox[1]
    draw.text((cx - tw // 2, cy - th // 2 - 2), text, fill='#111111', font=font_bold)

# Generate 12 distinct flowchart step images
def generate_step_images(temp_dir):
    os.makedirs(temp_dir, exist_ok=True)
    paths = []

    # Step 1: Pegawai (Lane 0) Mulai -> Arrow to Lane 1 (Verifikator)
    img, draw = create_base_lane_image()
    cx0 = get_lane_cx(0)
    cx1 = get_lane_cx(1)
    draw_terminal(draw, cx0, 45, "Mulai")
    # arrow from terminal out right and down
    draw_elbow_arrow(draw, [(cx0 + 55, 45), (cx1, 45), (cx1, 105)])
    p = os.path.join(temp_dir, "step_1.png")
    img.save(p)
    paths.append(p)

    # Step 2: Verifikator (Lane 1) Process Verifikasi 1 -> Arrow down to decision
    img, draw = create_base_lane_image()
    cx1 = get_lane_cx(1)
    draw_arrow(draw, (cx1, 0), (cx1, 25))
    draw_process(draw, cx1, 55, "Verifikasi SPJ 1")
    draw_arrow(draw, (cx1, 75), (cx1, 105))
    p = os.path.join(temp_dir, "step_2.png")
    img.save(p)
    paths.append(p)

    # Step 3: Verifikator (Lane 1) Diamond Decision 1
    # - Tidak: arrow left to Pegawai (Lane 0)
    # - Ya: arrow down to Verifikator 2
    img, draw = create_base_lane_image()
    cx0 = get_lane_cx(0)
    cx1 = get_lane_cx(1)
    draw_arrow(draw, (cx1, 0), (cx1, 25))
    draw_diamond(draw, cx1, 52, "Lolos 1?")
    # Arrow left (Revisi) to Pegawai
    draw_elbow_arrow(draw, [(cx1 - 50, 52), (cx0, 52), (cx0, 20)], "Revisi")
    draw_process(draw, cx0, 20, "Revisi Berkas", w=110, h=30)
    # Arrow down (Ya)
    draw_arrow(draw, (cx1, 74), (cx1, 105), label="Ya")
    p = os.path.join(temp_dir, "step_3.png")
    img.save(p)
    paths.append(p)

    # Step 4: Verifikator (Lane 1) Process Verifikasi 2 -> Arrow down
    img, draw = create_base_lane_image()
    cx1 = get_lane_cx(1)
    draw_arrow(draw, (cx1, 0), (cx1, 25))
    draw_process(draw, cx1, 55, "Verifikasi SPJ 2")
    draw_arrow(draw, (cx1, 75), (cx1, 105))
    p = os.path.join(temp_dir, "step_4.png")
    img.save(p)
    paths.append(p)

    # Step 5: Verifikator (Lane 1) Diamond Decision 2
    # - Tidak: arrow left to Pegawai (Lane 0)
    # - Ya: arrow right to PPK (Lane 2)
    img, draw = create_base_lane_image()
    cx0 = get_lane_cx(0)
    cx1 = get_lane_cx(1)
    cx2 = get_lane_cx(2)
    draw_arrow(draw, (cx1, 0), (cx1, 25))
    draw_diamond(draw, cx1, 52, "Lolos 2?")
    # Arrow left (Revisi)
    draw_elbow_arrow(draw, [(cx1 - 50, 52), (cx0, 52), (cx0, 20)], "Revisi")
    draw_process(draw, cx0, 20, "Revisi Berkas", w=110, h=30)
    # Arrow right (Ya/ACC) to PPK
    draw_elbow_arrow(draw, [(cx1 + 50, 52), (cx2, 52), (cx2, 105)], "Ya (ACC)")
    p = os.path.join(temp_dir, "step_5.png")
    img.save(p)
    paths.append(p)

    # Step 6: PPK (Lane 2) Process Verifikasi Ketersediaan Dana -> Arrow down
    img, draw = create_base_lane_image()
    cx2 = get_lane_cx(2)
    draw_arrow(draw, (cx2, 0), (cx2, 25))
    draw_process(draw, cx2, 55, "Cek Pagu Dana")
    draw_arrow(draw, (cx2, 75), (cx2, 105))
    p = os.path.join(temp_dir, "step_6.png")
    img.save(p)
    paths.append(p)

    # Step 7: PPK (Lane 2) Diamond Decision Ketersediaan Dana
    # - Belum: Dana Tertunda
    # - Ya: arrow right to Bendahara (Lane 3)
    img, draw = create_base_lane_image()
    cx2 = get_lane_cx(2)
    cx3 = get_lane_cx(3)
    draw_arrow(draw, (cx2, 0), (cx2, 25))
    draw_diamond(draw, cx2, 52, "Dana Siap?")
    # Arrow down (Tertunda)
    draw_process(draw, cx2, 95, "Dana Tertunda", w=105, h=24)
    # Arrow right (Ya) to Bendahara
    draw_elbow_arrow(draw, [(cx2 + 50, 52), (cx3, 52), (cx3, 105)], "Ya (ACC)")
    p = os.path.join(temp_dir, "step_7.png")
    img.save(p)
    paths.append(p)

    # Step 8: Bendahara (Lane 3) Decision Metode Pembayaran
    # - UP/TUP: Bayar langsung kuitansi -> to Pegawai (Selesai)
    # - LS: Terbitkan SPP -> to PPK (Lane 2)
    img, draw = create_base_lane_image()
    cx0 = get_lane_cx(0)
    cx2 = get_lane_cx(2)
    cx3 = get_lane_cx(3)
    draw_arrow(draw, (cx3, 0), (cx3, 20))
    draw_diamond(draw, cx3, 44, "Metode?")
    # Branch UP/TUP: left down to Pegawai
    draw_elbow_arrow(draw, [(cx3 - 50, 44), (cx3 - 75, 44), (cx3 - 75, 85), (cx0 + 60, 85)], "UP/TUP")
    draw_process(draw, cx0, 85, "Bayar Langsung", w=110, h=30)
    # Branch LS: left down to PPK
    draw_elbow_arrow(draw, [(cx3 + 50, 44), (cx3 + 70, 44), (cx3 + 70, 85), (cx2 + 65, 85)], "LS")
    draw_process(draw, cx2, 85, "Penerbitan SPP", w=110, h=30)
    p = os.path.join(temp_dir, "step_8.png")
    img.save(p)
    paths.append(p)

    # Step 9: PPK (Lane 2) Persetujuan SPP -> Arrow right to PPSPM (Lane 4)
    img, draw = create_base_lane_image()
    cx2 = get_lane_cx(2)
    cx4 = get_lane_cx(4)
    draw_arrow(draw, (cx2, 0), (cx2, 25))
    draw_process(draw, cx2, 55, "Persetujuan SPP")
    draw_elbow_arrow(draw, [(cx2 + 65, 55), (cx4, 55), (cx4, 105)])
    p = os.path.join(temp_dir, "step_9.png")
    img.save(p)
    paths.append(p)

    # Step 10: PPSPM (Lane 4) Decision SPM
    # - Revisi: arrow back to Pegawai (Lane 0) lalu ke PPK (Lane 2)
    # - ACC: Terbitkan SPM -> arrow right to KPPN (Lane 5)
    img, draw = create_base_lane_image()
    cx0 = get_lane_cx(0)
    cx4 = get_lane_cx(4)
    cx5 = get_lane_cx(5)
    draw_arrow(draw, (cx4, 0), (cx4, 25))
    draw_diamond(draw, cx4, 52, "Setuju SPM?")
    # Arrow left (Revisi)
    draw_elbow_arrow(draw, [(cx4 - 50, 52), (cx0, 52), (cx0, 20)], "Revisi")
    draw_process(draw, cx0, 20, "Revisi Berkas", w=110, h=30)
    # Arrow right (ACC) to KPPN
    draw_elbow_arrow(draw, [(cx4 + 50, 52), (cx5, 52), (cx5, 105)], "ACC SPM")
    p = os.path.join(temp_dir, "step_10.png")
    img.save(p)
    paths.append(p)

    # Step 11: KPPN / Pantau PPSPM (Lane 5) Status KPPN
    # - Revisi KPPN: arrow back to Pegawai & PPK
    # - ACC KPPN (SP2D Terbit): arrow to Pegawai
    img, draw = create_base_lane_image()
    cx0 = get_lane_cx(0)
    cx5 = get_lane_cx(5)
    draw_arrow(draw, (cx5, 0), (cx5, 25))
    draw_diamond(draw, cx5, 52, "Hasil KPPN?")
    # Arrow left (Revisi KPPN)
    draw_elbow_arrow(draw, [(cx5 - 50, 52), (cx0, 52), (cx0, 20)], "Koreksi")
    draw_process(draw, cx0, 20, "Revisi Berkas", w=110, h=30)
    # Arrow to Penerbitan SP2D
    draw_process(draw, cx5, 95, "Terbit SP2D", w=105, h=24)
    p = os.path.join(temp_dir, "step_11.png")
    img.save(p)
    paths.append(p)

    # Step 12: Pegawai (Lane 0) Terima Pembayaran & Selesai
    img, draw = create_base_lane_image()
    cx0 = get_lane_cx(0)
    draw_arrow(draw, (cx0, 0), (cx0, 30))
    draw_terminal(draw, cx0, 55, "Selesai")
    p = os.path.join(temp_dir, "step_12.png")
    img.save(p)
    paths.append(p)

    return paths

# -------------------------------------------------------------
# Main Document Generator
# -------------------------------------------------------------
def build_sop_docx(output_filename):
    doc = docx.Document()

    # Set page layout to Landscape A4
    section = doc.sections[0]
    section.orientation = WD_ORIENT.LANDSCAPE
    section.page_width = Cm(29.7)
    section.page_height = Cm(21.0)
    section.top_margin = Cm(1.5)
    section.bottom_margin = Cm(1.5)
    section.left_margin = Cm(1.5)
    section.right_margin = Cm(1.5)

    # Set normal style font
    style = doc.styles['Normal']
    font = style.font
    font.name = 'Calibri'
    font.size = Pt(9.5)
    font.color.rgb = RGBColor(0x22, 0x22, 0x22)

    # =========================================================
    # 1. KOP / HEADER SOP IDENTITAS (Format Standar Pemerintah / BPS)
    # =========================================================
    header_table = doc.add_table(rows=1, cols=2)
    header_table.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(header_table, color="1B365D", sz="8")
    
    # Left Cell: Logo & Satuan Kerja
    c_left = header_table.cell(0, 0)
    c_left.width = Cm(13.35)
    set_cell_background(c_left, "F4F6F9")
    set_cell_margins(c_left, top=140, bottom=140, left=180, right=180)
    
    p = c_left.paragraphs[0]
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.space_before = Pt(0)
    p.paragraph_format.space_after = Pt(2)
    r = p.add_run("BADAN PUSAT STATISTIK\nKABUPATEN BATANG HARI\n")
    r.bold = True
    r.font.size = Pt(11)
    r.font.color.rgb = RGBColor(0x1B, 0x36, 0x5D)

    p_sub = c_left.add_paragraph()
    p_sub.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p_sub.paragraph_format.space_before = Pt(4)
    p_sub.paragraph_format.space_after = Pt(0)
    r_sub = p_sub.add_run("STANDAR OPERASIONAL PROSEDUR (SOP)\nPENGAJUAN DAN MONITORING PENCAIRAN SURAT PERTANGGUNGJAWABAN (SPJ)\nMELALUI SISTEM INFORMASI MONITORING PENCAIRAN (SIMONCER)")
    r_sub.bold = True
    r_sub.font.size = Pt(10)
    r_sub.font.color.rgb = RGBColor(0x0A, 0x4B, 0x78)

    # Right Cell: Tabel Dokumen Kontrol SOP
    c_right = header_table.cell(0, 1)
    c_right.width = Cm(13.35)
    set_cell_background(c_right, "FFFFFF")
    set_cell_margins(c_right, top=100, bottom=100, left=150, right=150)

    info_data = [
        ("NOMOR SOP", ": SOP/BPS-1504/KU/2026/01"),
        ("TGL. PEMBUATAN", ": 10 Oktober 2026"),
        ("TGL. REVISI", ": 24 November 2026"),
        ("TGL. EFEKTIF", ": 24 November 2026"),
        ("DISAHKAN OLEH", ": Kepala BPS Kabupaten Batang Hari"),
        ("NAMA PROSEDUR", ": Alur Pengajuan, Verifikasi, & Pencairan SPJ")
    ]

    p_box = c_right.paragraphs[0]
    p_box.paragraph_format.space_before = Pt(0)
    p_box.paragraph_format.space_after = Pt(0)
    
    for label, val in info_data:
        p_row = c_right.add_paragraph()
        p_row.paragraph_format.space_before = Pt(1)
        p_row.paragraph_format.space_after = Pt(1)
        r_lbl = p_row.add_run(f"{label:<16} ")
        r_lbl.bold = True
        r_lbl.font.size = Pt(8.5)
        r_val = p_row.add_run(f"{val}")
        r_val.font.size = Pt(8.5)

    # Spacing between header box and description box
    p_sp = doc.add_paragraph()
    p_sp.paragraph_format.space_before = Pt(2)
    p_sp.paragraph_format.space_after = Pt(2)

    # =========================================================
    # 2. TABEL DESKRIPSI DAN KETENTUAN SOP (PermenPAN-RB No. 35/2012)
    # =========================================================
    desc_table = doc.add_table(rows=3, cols=2)
    desc_table.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(desc_table, color="CCCCCC", sz="4")

    col_widths_desc = [Cm(13.35), Cm(13.35)]

    # Row 1: Dasar Hukum & Kualifikasi Pelaksana
    cell_a1 = desc_table.cell(0, 0)
    cell_a1.width = col_widths_desc[0]
    set_cell_margins(cell_a1, top=80, bottom=80, left=120, right=120)
    set_cell_background(cell_a1, "FAFAFA")
    p = cell_a1.paragraphs[0]
    p.add_run("DASAR HUKUM:").bold = True
    p.runs[0].font.size = Pt(8.5)
    r_items = [
        "1. UU No. 17 Tahun 2003 tentang Keuangan Negara",
        "2. UU No. 1 Tahun 2004 tentang Perbendaharaan Negara",
        "3. PP No. 45 Tahun 2013 tentang Tata Cara Pelaksanaan APBN",
        "4. PMK No. 190/PMK.05/2012 tentang Tata Cara Pembayaran APBN",
        "5. PMK Standar Biaya Masukan (SBM) Tahun Anggaran Berjalan",
        "6. Perka BPS tentang Pedoman Pengelolaan Keuangan di Lingkungan BPS"
    ]
    for it in r_items:
        pi = cell_a1.add_paragraph()
        pi.paragraph_format.space_before = Pt(0)
        pi.paragraph_format.space_after = Pt(1)
        r = pi.add_run(it)
        r.font.size = Pt(8)

    cell_a2 = desc_table.cell(0, 1)
    cell_a2.width = col_widths_desc[1]
    set_cell_margins(cell_a2, top=80, bottom=80, left=120, right=120)
    set_cell_background(cell_a2, "FAFAFA")
    p = cell_a2.paragraphs[0]
    p.add_run("KUALIFIKASI PELAKSANA:").bold = True
    p.runs[0].font.size = Pt(8.5)
    k_items = [
        "1. Memahami tata kelola perbendaharaan dan pengujian tagihan APBN",
        "2. Menguasai ketentuan kelengkapan dokumen pertanggungjawaban (SPJ)",
        "3. Mampu mengoperasikan sistem aplikasi web SiMoncer secara mandiri",
        "4. Memiliki wewenang sesuai SK penetapan peran (Verifikator, PPK, Bendahara, PPSPM)"
    ]
    for it in k_items:
        pi = cell_a2.add_paragraph()
        pi.paragraph_format.space_before = Pt(0)
        pi.paragraph_format.space_after = Pt(1)
        r = pi.add_run(it)
        r.font.size = Pt(8)

    # Row 2: Keterkaitan & Peralatan/Perlengkapan
    cell_b1 = desc_table.cell(1, 0)
    cell_b1.width = col_widths_desc[0]
    set_cell_margins(cell_b1, top=80, bottom=80, left=120, right=120)
    p = cell_b1.paragraphs[0]
    p.add_run("KETERKAITAN:").bold = True
    p.runs[0].font.size = Pt(8.5)
    t_items = [
        "1. SOP Pelaksanaan dan Pertanggungjawaban Kegiatan Teknis Statistik",
        "2. SOP Pengujian dan Verifikasi Tagihan Pembayaran SPJ",
        "3. SOP Penerbitan SPP, SPM, dan Rekonsiliasi SP2D KPPN"
    ]
    for it in t_items:
        pi = cell_b1.add_paragraph()
        pi.paragraph_format.space_before = Pt(0)
        pi.paragraph_format.space_after = Pt(1)
        r = pi.add_run(it)
        r.font.size = Pt(8)

    cell_b2 = desc_table.cell(1, 1)
    cell_b2.width = col_widths_desc[1]
    set_cell_margins(cell_b2, top=80, bottom=80, left=120, right=120)
    p = cell_b2.paragraphs[0]
    p.add_run("PERALATAN / PERLENGKAPAN:").bold = True
    p.runs[0].font.size = Pt(8.5)
    e_items = [
        "1. Perangkat PC / Komputer / Laptop dan Jaringan Internet",
        "2. Aplikasi Web SiMoncer (Sistem Monitoring Pencairan Anggaran Terintegrasi BPS)",
        "3. Dokumen fisik/digital SPJ (Kuitansi, daftar penerima, berkas dukung)",
        "4. Gateway Notifikasi WhatsApp Fonnte Service"
    ]
    for it in e_items:
        pi = cell_b2.add_paragraph()
        pi.paragraph_format.space_before = Pt(0)
        pi.paragraph_format.space_after = Pt(1)
        r = pi.add_run(it)
        r.font.size = Pt(8)

    # Row 3: Peringatan & Pencatatan/Pendataan
    cell_c1 = desc_table.cell(2, 0)
    cell_c1.width = col_widths_desc[0]
    set_cell_margins(cell_c1, top=80, bottom=80, left=120, right=120)
    set_cell_background(cell_c1, "FAFAFA")
    p = cell_c1.paragraphs[0]
    p.add_run("PERINGATAN:").bold = True
    p.runs[0].font.size = Pt(8.5)
    pi = cell_c1.add_paragraph()
    pi.paragraph_format.space_before = Pt(0)
    pi.paragraph_format.space_after = Pt(1)
    r = pi.add_run("Apabila berkas SPJ tidak lengkap atau tidak memenuhi standar biaya, berkas dikembalikan melalui sistem untuk direvisi. Keterlambatan revisi akan menunda jadwal pencairan anggaran.")
    r.font.size = Pt(8)

    cell_c2 = desc_table.cell(2, 1)
    cell_c2.width = col_widths_desc[1]
    set_cell_margins(cell_c2, top=80, bottom=80, left=120, right=120)
    set_cell_background(cell_c2, "FAFAFA")
    p = cell_c2.paragraphs[0]
    p.add_run("PENCATATAN DAN PENDATAAN:").bold = True
    p.runs[0].font.size = Pt(8.5)
    pi = cell_c2.add_paragraph()
    pi.paragraph_format.space_before = Pt(0)
    pi.paragraph_format.space_after = Pt(1)
    r = pi.add_run("Seluruh riwayat proses, waktu tahapan, catatan koreksi, nomor SPP/SPM/SP2D, dan kuitansi pembayaran tersimpan permanen secara digital dalam basis data SiMoncer.")
    r.font.size = Pt(8)

    # Page break to start flowchart table cleanly on next page (Standard government document practice)
    doc.add_page_break()

    # =========================================================
    # 3. TABEL MATRIKS FLOWCHART SOP (Tabel Utama)
    # =========================================================
    p_title = doc.add_paragraph()
    p_title.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p_title.paragraph_format.space_before = Pt(0)
    p_title.paragraph_format.space_after = Pt(6)
    r_tit = p_title.add_run("TABEL MATRIKS STANDAR OPERASIONAL PROSEDUR (SOP) PENCAIRAN SPJ SIMONCER")
    r_tit.bold = True
    r_tit.font.size = Pt(11)
    r_tit.font.color.rgb = RGBColor(0x1B, 0x36, 0x5D)

    # Temporary directory for generated flowchart step images
    temp_dir = os.path.join(os.path.dirname(output_filename), ".tmp_flow_images")
    step_images = generate_step_images(temp_dir)

    # Table layout:
    # Col 0: No (0.8 cm)
    # Col 1: Aktivitas (5.7 cm)
    # Col 2: Pelaksana (Merged in row data: 10.8 cm; in header: 6 sub-columns of 1.8 cm)
    # Col 3: Persyaratan/Kelengkapan (3.7 cm)
    # Col 4: Waktu (1.2 cm)
    # Col 5: Output (3.0 cm)
    # Col 6: Keterangan (1.5 cm)
    # Total width = 0.8 + 5.7 + 10.8 + 3.7 + 1.2 + 3.0 + 1.5 = 26.7 cm (exact printable width)

    # Data steps definition
    steps_data = [
        {
            "no": "1",
            "aktivitas": "Pegawai (Tim Kerja) menyiapkan berkas SPJ dan menginput usulan pengajuan SPJ atas nama Tim Kerja pada sistem SiMoncer (mengisi perihal, bulan kegiatan, rincian daftar penerima & besaran nominal honor/uang, serta mengunggah berkas bukti dukung SPJ).",
            "syarat": "Berkas bukti dukung kegiatan, daftar usulan penerima, kuitansi awal",
            "waktu": "1 hari",
            "output": "Pengajuan tersimpan di sistem SiMoncer (Status: DIAJUKAN)",
            "ket": "Notifikasi WA terkirim otomatis ke Verifikator 1"
        },
        {
            "no": "2",
            "aktivitas": "Verifikator 1 memeriksa kelengkapan administrasi berkas SPJ, kebenaran rincian penerima, dan bukti dukung pada aplikasi SiMoncer.",
            "syarat": "Berkas digital SPJ & rincian daftar penerima di sistem",
            "waktu": "1 hari",
            "output": "Hasil telaah dan checklist administrasi SPJ tahap 1",
            "ket": "Pemeriksaan kelengkapan dokumen dasar"
        },
        {
            "no": "3",
            "aktivitas": "Verifikator 1 menentukan hasil verifikasi tahap 1:\n• Jika tidak lengkap/salah, dikembalikan ke Pegawai (status REVISI atau DITOLAK).\n• Jika disetujui (ACC), pengajuan otomatis diteruskan ke Verifikator 2.",
            "syarat": "Catatan hasil verifikasi tahap 1",
            "waktu": "1 hari",
            "output": "Status pengajuan: REVISI (kembali ke Pegawai) atau VERIFIKASI_2",
            "ket": "Pengaju wajib memperbaiki SPJ jika ada catatan"
        },
        {
            "no": "4",
            "aktivitas": "Verifikator 2 melakukan pengujian kepatuhan peraturan perbendaharaan, kesesuaian standar biaya masukan (SBM), dan keabsahan berkas tahap kedua pada aplikasi SiMoncer.",
            "syarat": "Berkas SPJ yang telah lolos verifikasi tahap 1",
            "waktu": "1 hari",
            "output": "Hasil telaah dan pengujian kepatuhan tahap 2",
            "ket": "Pemeriksaan kepatuhan SBM dan substansi"
        },
        {
            "no": "5",
            "aktivitas": "Verifikator 2 menentukan keputusan verifikasi tahap 2:\n• Jika terdapat ketidaksesuaian, dikembalikan ke Pegawai untuk direvisi (status REVISI).\n• Jika disetujui (ACC), diteruskan ke PPK untuk verifikasi ketersediaan dana.",
            "syarat": "Lembar persetujuan verifikasi tahap 2",
            "waktu": "1 hari",
            "output": "Status pengajuan: REVISI atau VERIFIKASI_PPK",
            "ket": "Notifikasi WA terkirim otomatis ke PPK"
        },
        {
            "no": "6",
            "aktivitas": "Pejabat Pembuat Komitmen (PPK) melakukan verifikasi ketersediaan pagu dana anggaran kegiatan pada DIPA/POK melalui aplikasi SiMoncer.",
            "syarat": "DIPA / POK BPS & data usulan pengajuan SPJ",
            "waktu": "1 hari",
            "output": "Lembar konfirmasi alokasi dana kegiatan",
            "ket": "Memastikan alokasi belanja tersedia"
        },
        {
            "no": "7",
            "aktivitas": "PPK menentukan keputusan ketersediaan dana:\n• Dana Tersedia (ACC): Diteruskan ke Bendahara (MENUNGGU_PENCAIRAN).\n• Dana Belum Tersedia: Status diubah menjadi DANA_TERTUNDA sampai anggaran siap.\n• Tolak: Pengajuan ditolak permanen (DITOLAK).",
            "syarat": "Rekomendasi persetujuan dana dari PPK",
            "waktu": "1 hari",
            "output": "Status pengajuan: MENUNGGU_PENCAIRAN atau DANA_TERTUNDA",
            "ket": "Notifikasi WA terkirim otomatis ke Bendahara"
        },
        {
            "no": "8",
            "aktivitas": "Bendahara Pengeluaran memeriksa berkas dan menentukan metode pembayaran:\n• Jalur UP/TUP: Bendahara mencairkan uang langsung (penuh/parsial) secara transfer/tunai, input kuitansi/transfer -> SELESAI.\n• Jalur LS: Bendahara menerbitkan Surat Perintah Pembayaran (SPP), menginput No. SPP & Tgl. SPP, lalu meneruskan ke PPK.",
            "syarat": "Berkas SPJ & pilihan metode pencairan (UP/TUP atau LS)",
            "waktu": "1-2 hari",
            "output": "Bukti transfer/kuitansi (UP/TUP SELESAI) atau Dokumen SPP terbit (Jalur LS)",
            "ket": "Jalur UP/TUP langsung cair; Jalur LS lanjut ke PPK & PPSPM"
        },
        {
            "no": "9",
            "aktivitas": "[Khusus Jalur LS] PPK memverifikasi berkas dokumen SPP yang diajukan Bendahara, menyetujui SPP, dan meneruskan berkas ke PPSPM melalui aplikasi SiMoncer.",
            "syarat": "Dokumen SPP yang diajukan Bendahara",
            "waktu": "1 hari",
            "output": "Dokumen SPP disetujui PPK (Status: PROSES_PPSPM)",
            "ket": "Dokumen yang diproses PPK adalah SPP (bukan SPM)"
        },
        {
            "no": "10",
            "aktivitas": "[Khusus Jalur LS] PPSPM memeriksa kelengkapan dokumen SPP yang telah disetujui PPK dan mengambil keputusan:\n• Setujui (ACC): PPSPM menerbitkan Surat Perintah Membayar (SPM) dan mengajukan ke KPPN (PROSES_KPPN).\n• Minta Revisi: Dikembalikan ke Pegawai (setelah direvisi pengaju, akan diperiksa kembali oleh PPK).",
            "syarat": "Dokumen SPP disetujui PPK & checklist SPM",
            "waktu": "1 hari",
            "output": "Dokumen SPM diterbitkan (Status: PROSES_KPPN) atau REVISI",
            "ket": "Jika revisi PPSPM, perbaikan pengaju kembali ke PPK"
        },
        {
            "no": "11",
            "aktivitas": "[Khusus Jalur LS] PPSPM memantau status pemrosesan SPM di KPPN melalui fitur Pantau Status KPPN pada sistem SiMoncer:\n• ACC KPPN: KPPN menerbitkan SP2D. PPSPM mencatat No. SP2D & Tgl. SP2D -> Pengajuan SELESAI.\n• Revisi KPPN: KPPN mengembalikan berkas. PPSPM mencatat alasan revisi KPPN -> REVISI (kembali ke Pegawai & PPK).",
            "syarat": "Berkas SPM di KPPN & portal SPAN/OM-SPAN",
            "waktu": "1-2 hari",
            "output": "Dokumen SP2D terbit (Pengajuan SELESAI) atau Catatan Revisi KPPN",
            "ket": "Dana ditransfer langsung dari Rekening Kas Negara"
        },
        {
            "no": "12",
            "aktivitas": "Pegawai (Penerima/Tim Kerja) menerima notifikasi otomatis (melalui sistem & WhatsApp) bahwa pembayaran SPJ telah selesai, serta menerima transfer dana pada rekening masing-masing penerima.",
            "syarat": "Bukti transfer / SP2D terbit",
            "waktu": "1 hari",
            "output": "Dana SPJ berhasil diterima penuh (Status: SELESAI)",
            "ket": "Seluruh alur pencairan tuntas 100%"
        }
    ]

    # Create table with 2 header rows + 12 data rows = 14 rows, and 12 columns
    # Col mapping:
    # 0: No
    # 1: Aktivitas
    # 2..7: Pelaksana (Pegawai, Verifikator, PPK, Bendahara, PPSPM, KPPN)
    # 8: Persyaratan
    # 9: Waktu
    # 10: Output
    # 11: Keterangan
    table = doc.add_table(rows=2 + len(steps_data), cols=12)
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(table, color="222222", sz="6")

    # Column widths in cm
    col_w = [
        Cm(0.8),   # 0: No
        Cm(5.7),   # 1: Aktivitas
        Cm(1.8),   # 2: Pegawai
        Cm(1.8),   # 3: Verifikator
        Cm(1.8),   # 4: PPK
        Cm(1.8),   # 5: Bendahara
        Cm(1.8),   # 6: PPSPM
        Cm(1.8),   # 7: KPPN
        Cm(3.7),   # 8: Persyaratan
        Cm(1.2),   # 9: Waktu
        Cm(3.0),   # 10: Output
        Cm(1.5)    # 11: Keterangan
    ]

    for row in table.rows:
        for idx, w in enumerate(col_w):
            row.cells[idx].width = w

    # Configure Header Rows:
    # Row 0:
    hdr_0 = table.rows[0]
    hdr_1 = table.rows[1]

    # Repeat header on every page in Word
    trPr = hdr_0._tr.get_or_add_trPr()
    trPr.append(parse_xml(f'<w:tblHeader {nsdecls("w")}/>'))
    trPr1 = hdr_1._tr.get_or_add_trPr()
    trPr1.append(parse_xml(f'<w:tblHeader {nsdecls("w")}/>'))

    # Merge Row 0 and Row 1 for No, Aktivitas, Persyaratan, Waktu, Output, Keterangan
    hdr_0.cells[0].merge(hdr_1.cells[0]) # No
    hdr_0.cells[1].merge(hdr_1.cells[1]) # Aktivitas
    hdr_0.cells[8].merge(hdr_1.cells[8]) # Persyaratan
    hdr_0.cells[9].merge(hdr_1.cells[9]) # Waktu
    hdr_0.cells[10].merge(hdr_1.cells[10]) # Output
    hdr_0.cells[11].merge(hdr_1.cells[11]) # Keterangan

    # Merge Pelaksana in Row 0 (cols 2 to 7)
    hdr_pelaksana = hdr_0.cells[2]
    for c in range(3, 8):
        hdr_pelaksana.merge(hdr_0.cells[c])

    # Text & styling for Header Row 0
    headers_0_text = {
        0: "No",
        1: "Aktivitas",
        2: "Pelaksana",
        8: "Persyaratan / Kelengkapan",
        9: "Waktu",
        10: "Output",
        11: "Ket."
    }

    for col_idx, text in headers_0_text.items():
        cell = hdr_0.cells[col_idx]
        set_cell_background(cell, "EAECEF")
        set_cell_margins(cell, top=100, bottom=100, left=80, right=80)
        make_cell_vertical_center(cell)
        p = cell.paragraphs[0]
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        p.paragraph_format.space_before = Pt(0)
        p.paragraph_format.space_after = Pt(0)
        r = p.add_run(text)
        r.bold = True
        r.font.size = Pt(9)
        r.font.color.rgb = RGBColor(0x1B, 0x36, 0x5D)

    # Sub-headers for Pelaksana in Row 1 (cols 2 to 7)
    pelaksana_sub = {
        2: "Pegawai\n(Pengaju)",
        3: "Verifikator\n(1 & 2)",
        4: "PPK",
        5: "Bendahara",
        6: "PPSPM",
        7: "KPPN"
    }

    for col_idx, text in pelaksana_sub.items():
        cell = hdr_1.cells[col_idx]
        set_cell_background(cell, "E2E6EA")
        set_cell_margins(cell, top=80, bottom=80, left=40, right=40)
        make_cell_vertical_center(cell)
        p = cell.paragraphs[0]
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        p.paragraph_format.space_before = Pt(0)
        p.paragraph_format.space_after = Pt(0)
        r = p.add_run(text)
        r.bold = True
        r.font.size = Pt(8)
        r.font.color.rgb = RGBColor(0x11, 0x11, 0x11)

    # Populate Data Rows
    for row_idx, step in enumerate(steps_data):
        actual_row = table.rows[2 + row_idx]

        # Prevent row splitting across pages
        r_trPr = actual_row._tr.get_or_add_trPr()
        r_trPr.append(parse_xml(f'<w:cantSplit {nsdecls("w")}/>'))

        # Set background (alternate light zebra)
        row_bg = "FFFFFF" if row_idx % 2 == 0 else "FDFDFD"

        # Col 0: No
        c_no = actual_row.cells[0]
        set_cell_background(c_no, row_bg)
        set_cell_margins(c_no, top=80, bottom=80, left=40, right=40)
        make_cell_vertical_center(c_no)
        p = c_no.paragraphs[0]
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        p.paragraph_format.space_before = Pt(0)
        p.paragraph_format.space_after = Pt(0)
        r = p.add_run(step["no"])
        r.bold = True
        r.font.size = Pt(9)

        # Col 1: Aktivitas
        c_akt = actual_row.cells[1]
        set_cell_background(c_akt, row_bg)
        set_cell_margins(c_akt, top=80, bottom=80, left=80, right=80)
        make_cell_vertical_center(c_akt)
        p = c_akt.paragraphs[0]
        p.alignment = WD_ALIGN_PARAGRAPH.LEFT
        p.paragraph_format.space_before = Pt(0)
        p.paragraph_format.space_after = Pt(0)
        r = p.add_run(step["aktivitas"])
        r.font.size = Pt(8.5)

        # Cols 2 to 7: Merge for Flowchart Graphic
        c_flow = actual_row.cells[2]
        for c in range(3, 8):
            c_flow.merge(actual_row.cells[c])
        set_cell_background(c_flow, "FFFFFF")
        set_cell_margins(c_flow, top=40, bottom=40, left=0, right=0)
        make_cell_vertical_center(c_flow)
        p_fl = c_flow.paragraphs[0]
        p_fl.alignment = WD_ALIGN_PARAGRAPH.CENTER
        p_fl.paragraph_format.space_before = Pt(0)
        p_fl.paragraph_format.space_after = Pt(0)
        
        # Add generated flowchart image (10.8 cm width)
        img_path = step_images[row_idx]
        run_img = p_fl.add_run()
        run_img.add_picture(img_path, width=Cm(10.8))

        # Col 8: Persyaratan / Kelengkapan
        c_syr = actual_row.cells[8]
        set_cell_background(c_syr, row_bg)
        set_cell_margins(c_syr, top=80, bottom=80, left=60, right=60)
        make_cell_vertical_center(c_syr)
        p = c_syr.paragraphs[0]
        p.alignment = WD_ALIGN_PARAGRAPH.LEFT
        p.paragraph_format.space_before = Pt(0)
        p.paragraph_format.space_after = Pt(0)
        r = p.add_run(step["syarat"])
        r.font.size = Pt(8)

        # Col 9: Waktu
        c_wkt = actual_row.cells[9]
        set_cell_background(c_wkt, row_bg)
        set_cell_margins(c_wkt, top=80, bottom=80, left=40, right=40)
        make_cell_vertical_center(c_wkt)
        p = c_wkt.paragraphs[0]
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        p.paragraph_format.space_before = Pt(0)
        p.paragraph_format.space_after = Pt(0)
        r = p.add_run(step["waktu"])
        r.font.size = Pt(8)

        # Col 10: Output
        c_out = actual_row.cells[10]
        set_cell_background(c_out, row_bg)
        set_cell_margins(c_out, top=80, bottom=80, left=60, right=60)
        make_cell_vertical_center(c_out)
        p = c_out.paragraphs[0]
        p.alignment = WD_ALIGN_PARAGRAPH.LEFT
        p.paragraph_format.space_before = Pt(0)
        p.paragraph_format.space_after = Pt(0)
        r = p.add_run(step["output"])
        r.font.size = Pt(8)

        # Col 11: Keterangan
        c_ket = actual_row.cells[11]
        set_cell_background(c_ket, row_bg)
        set_cell_margins(c_ket, top=80, bottom=80, left=40, right=40)
        make_cell_vertical_center(c_ket)
        p = c_ket.paragraphs[0]
        p.alignment = WD_ALIGN_PARAGRAPH.LEFT
        p.paragraph_format.space_before = Pt(0)
        p.paragraph_format.space_after = Pt(0)
        r = p.add_run(step["ket"])
        r.font.size = Pt(7.5)

    # =========================================================
    # 4. LEMBAR PENGESAHAN / TANDA TANGAN (Bawah SOP)
    # =========================================================
    p_sp2 = doc.add_paragraph()
    p_sp2.paragraph_format.space_before = Pt(12)
    p_sp2.paragraph_format.space_after = Pt(0)

    ttd_table = doc.add_table(rows=1, cols=2)
    ttd_table.alignment = WD_TABLE_ALIGNMENT.CENTER
    # no visible border for signature block
    for row in ttd_table.rows:
        row.cells[0].width = Cm(16.0)
        row.cells[1].width = Cm(10.7)

    c_ttd_r = ttd_table.cell(0, 1)
    p_ttd = c_ttd_r.paragraphs[0]
    p_ttd.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p_ttd.paragraph_format.space_before = Pt(0)
    p_ttd.paragraph_format.space_after = Pt(0)
    p_ttd.add_run("Muara Bulian, 24 November 2026\n").font.size = Pt(9.5)
    p_ttd.add_run("Disahkan oleh:\n").font.size = Pt(9.5)
    p_ttd.add_run("Kepala Badan Pusat Statistik\nKabupaten Batang Hari\n\n\n\n").bold = True
    r_nm = p_ttd.add_run("( .............................................................. )\n")
    r_nm.bold = True
    r_nm.font.size = Pt(9.5)
    r_nip = p_ttd.add_run("NIP. .....................................................")
    r_nip.font.size = Pt(9)

    # Save docx
    doc.save(output_filename)
    print(f"Document successfully created at: {output_filename}")

    # Clean up temporary images
    for p in step_images:
        try:
            os.remove(p)
        except:
            pass
    try:
        os.rmdir(temp_dir)
    except:
        pass

if __name__ == "__main__":
    out_path = r"D:\ProjekNaksPrakom\spj_monitoring_BPS\SOP_Monitoring_Pencairan_SPJ_SiMoncer.docx"
    build_sop_docx(out_path)
