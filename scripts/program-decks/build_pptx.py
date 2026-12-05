import json, re, sys
from pptx import Presentation
from pptx.util import Emu, Pt
from pptx.dml.color import RGBColor
from pptx.enum.shapes import MSO_SHAPE
from pptx.enum.text import PP_ALIGN, MSO_ANCHOR

PX = 9525

def rgb(s):
    m = re.match(r'rgba?\(([\d.]+), ([\d.]+), ([\d.]+)(?:, ([\d.]+))?\)', s or '')
    if not m: return None
    if m.group(4) is not None and float(m.group(4)) == 0: return None
    return RGBColor(*(int(float(m.group(i))) for i in (1, 2, 3)))

def add_text(slide, it, text_lines, bullets=False):
    x, y, w, h = it['x'], it['y'], it['w'] * 1.03 + 4, it['h'] + 6
    single = not bullets and it['h'] < it['size'] * (it['lh'] or 1.2) * 1.5
    right = False
    if single:
        nw = it['w'] * 1.3 + 30
        if it['x'] > 900: right = True; x = it['x'] + it['w'] - nw
        w = nw
    text_lines = [t.replace('\u00a0', ' ') for t in text_lines]
    tb = slide.shapes.add_textbox(Emu(int(x * PX)), Emu(int(y * PX)), Emu(int(w * PX)), Emu(int(h * PX)))
    tf = tb.text_frame
    tf.word_wrap = True
    tf.margin_left = tf.margin_right = tf.margin_top = tf.margin_bottom = 0
    head = 'Baloo' in it['fam']
    for i, line in enumerate(text_lines):
        para = tf.paragraphs[0] if i == 0 else tf.add_paragraph()
        para.line_spacing = max(0.9, min(1.5, it['lh'] or 1.2))
        if bullets: para.space_after = Pt(6)
        if right: para.alignment = PP_ALIGN.RIGHT
        r = para.add_run()
        r.text = ('•  ' if bullets else '') + line
        f = r.font
        f.size = Pt(it['size'] * 0.75)
        f.bold = head or int(it['weight']) >= 700
        f.name = 'Segoe UI Semibold' if head else 'Segoe UI'
        c = rgb(it['color'])
        if c: f.color.rgb = c
    return tb

def build(key):
    data = json.load(open(f'/tmp/deck/{key}.json'))
    prs = Presentation()
    prs.slide_width, prs.slide_height = Emu(1280 * PX), Emu(720 * PX)
    blank = prs.slide_layouts[6]
    for items in data:
        s = prs.slides.add_slide(blank)
        for it in items:
            k = it['k']
            bg = rgb(it['bg'])
            if k == 'rect' or (k == 'text' and bg):
                shp = s.shapes.add_shape(MSO_SHAPE.ROUNDED_RECTANGLE if it['radius'] > 0 else MSO_SHAPE.RECTANGLE,
                                         Emu(int(it['x'] * PX)), Emu(int(it['y'] * PX)), Emu(int(it['w'] * PX)), Emu(int(it['h'] * PX)))
                if it['radius'] > 0:
                    shp.adjustments[0] = min(0.5, it['radius'] / min(it['w'], it['h']))
                shp.shadow.inherit = False
                st = shp._element.find('{http://schemas.openxmlformats.org/presentationml/2006/main}style')
                if st is not None: shp._element.remove(st)
                if bg: shp.fill.solid(); shp.fill.fore_color.rgb = bg
                else: shp.fill.background()
                bc = rgb(it['border']) if it['border'] else None
                if bc: shp.line.color.rgb = bc; shp.line.width = Emu(PX)
                else: shp.line.fill.background()
                if k == 'text':
                    tf = shp.text_frame
                    tf.margin_left = tf.margin_right = tf.margin_top = tf.margin_bottom = 0
                    tf.vertical_anchor = MSO_ANCHOR.MIDDLE
                    p = tf.paragraphs[0]; p.alignment = PP_ALIGN.CENTER
                    r = p.add_run(); r.text = it['text']; r.font.size = Pt(it['size'] * 0.75); r.font.bold = True; r.font.name = 'Segoe UI'
                    c = rgb(it['color'])
                    if c: r.font.color.rgb = c
            elif k == 'text':
                add_text(s, it, it['text'].split('\n'))
            elif k == 'list':
                add_text(s, it, it['items'], bullets=True)
            elif k == 'img':
                s.shapes.add_picture(it['src'], Emu(int(it['x'] * PX)), Emu(int(it['y'] * PX)), Emu(int(it['w'] * PX)), Emu(int(it['h'] * PX)))
    return prs

if __name__ == '__main__':
    for key, out in zip(sys.argv[1::2], sys.argv[2::2]):
        build(key).save(out)
        print('saved', out)
