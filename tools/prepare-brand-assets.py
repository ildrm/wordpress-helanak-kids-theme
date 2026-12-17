"""Convert approved Illustrator vectors and existing site fonts into web logos."""

import argparse
import copy
import hashlib
import io
import json
import shutil
import subprocess
import xml.etree.ElementTree as ET
from pathlib import Path

import fontTools.ttLib.woff2 as woff2
import pymupdf
import uharfbuzz as hb
from fontTools.pens.boundsPen import BoundsPen
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.ttLib import TTFont
from fontTools.varLib.instancer import instantiateVariableFont
from PIL import Image


ROOT = Path(__file__).resolve().parents[1]
DESTINATION = ROOT / 'wp-helanak-kids-theme/assets/images/brand'
ORIGINALS = ROOT / 'assets/brand/originals/2026-12-08'
AUDIT = ROOT / '.local/audit/brand-2026-12-08'
FONTS = ROOT / 'wp-helanak-kids-theme/assets/fonts'
SVG_NS = 'http://www.w3.org/2000/svg'
ORANGE = '#ff4e00'
CREAM = '#faf1de'
TAGLINES = {'fa': 'برای شروع قشنگ‌ترین قصه زندگی...', 'en': "Life's Sweetest Beginning..."}
ET.register_namespace('', SVG_NS)


class NativeBrotli:
    """Use the already-installed Node runtime without installing dependencies."""
    @staticmethod
    def decompress(data):
        return subprocess.run(
            ['node', '-e', "process.stdout.write(require('node:zlib').brotliDecompressSync(require('node:fs').readFileSync(0)))"],
            input=data, capture_output=True, check=True, timeout=15,
        ).stdout


def font_for(*, language, weight):
    if not woff2.haveBrotli:
        woff2.brotli = NativeBrotli
        woff2.haveBrotli = True
    font = TTFont(FONTS / ('vazirmatn-1.woff2' if language == 'fa' else 'poppins-3.woff2'))
    if 'fvar' in font:
        font = instantiateVariableFont(font, {'wght': weight}, inplace=False)
    font.flavor = None
    data = io.BytesIO()
    font.save(data)
    return font, data.getvalue()


def outlined_text(*, text, language, weight=400):
    font, data = font_for(language=language, weight=weight)
    face = hb.Face(data)
    shaped_font = hb.Font(face)
    shaped_font.scale = (face.upem, face.upem)
    hb.ot_font_set_funcs(shaped_font)
    buffer = hb.Buffer()
    buffer.add_str(text)
    buffer.guess_segment_properties()
    buffer.direction = 'rtl' if language == 'fa' else 'ltr'
    buffer.language = language
    hb.shape(shaped_font, buffer)
    glyphs = font.getGlyphSet()
    order = font.getGlyphOrder()
    group = ET.Element('g', {'fill': ORANGE, 'aria-label': text})
    bounds = pymupdf.Rect()
    cursor_x = cursor_y = 0
    for info, position in zip(buffer.glyph_infos, buffer.glyph_positions):
        if info.codepoint == 0:
            raise RuntimeError('Missing glyph in the existing site font: ' + text)
        glyph = glyphs[order[info.codepoint]]
        transform = (1, 0, 0, -1, cursor_x + position.x_offset, -cursor_y - position.y_offset)
        pen = SVGPathPen(glyphs)
        glyph.draw(TransformPen(pen, transform))
        if pen.getCommands():
            ET.SubElement(group, 'path', {'d': pen.getCommands()})
            box = BoundsPen(glyphs)
            glyph.draw(TransformPen(box, transform))
            if box.bounds:
                bounds |= pymupdf.Rect(box.bounds)
        cursor_x += position.x_advance
        cursor_y += position.y_advance
    return group, bounds, face.upem


def svg_document(*, title, width, height, children):
    root = ET.Element('{' + SVG_NS + '}svg', {'viewBox': f'0 0 {width:.6f} {height:.6f}',
                              'width': str(round(width)), 'height': str(round(height))})
    ET.SubElement(root, 'title').text = title
    root.extend(children)
    return ET.tostring(root, encoding='unicode')


def artwork_group(*, paths, box, width):
    scale = width / box.width
    group = ET.Element('g', {'transform': f'scale({scale:.9f}) translate({-box.x0:.9f} {-box.y0:.9f})'})
    group.extend(copy.deepcopy(paths))
    return group


def png(*, svg, width, destination):
    document = pymupdf.open(stream=svg.encode(), filetype='svg')
    page = document[0]
    scale = width / page.rect.width
    pixmap = page.get_pixmap(matrix=pymupdf.Matrix(scale * 2, scale * 2), alpha=True)
    image = Image.open(io.BytesIO(pixmap.tobytes('png'))).convert('RGBA')
    height = round(width * page.rect.height / page.rect.width)
    image = image.resize((width, height), Image.Resampling.LANCZOS)
    image.save(destination, optimize=True)
    return {'file': destination.name, 'width': image.width, 'height': image.height}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--source', type=Path, default=Path('C:/Users/Mato/Downloads/Telegram Desktop/helanak ok final copy.ai'))
    args = parser.parse_args()
    for folder in (DESTINATION, ORIGINALS, AUDIT):
        folder.mkdir(parents=True, exist_ok=True)
    source = args.source.read_bytes()
    if not source.startswith(b'%PDF-'):
        raise RuntimeError('A PDF-compatible Illustrator source is required.')
    shutil.copyfile(args.source, ORIGINALS / 'helanak-final.ai')
    document = pymupdf.open(stream=source, filetype='pdf')
    page = document[0]
    drawings = page.get_drawings()
    tree = ET.fromstring(page.get_svg_image(text_as_path=True))
    paths = [item for item in tree.iter() if item.tag == '{' + SVG_NS + '}path' and 'fill' in item.attrib]
    if len(paths) != 29 or len(drawings) != 29 or any(path.attrib['fill'].lower() != ORANGE for path in paths):
        raise RuntimeError('The Illustrator artboard differs from the reviewed vector layout.')
    # First path: approved symbol. Next seven paths: original HELANAK lettering.
    # Remaining paths spell the obsolete slogan, replaced with the requested copy.
    approved = paths[:8]
    symbol_box = pymupdf.Rect(drawings[0]['rect'])
    symbol_box += (-0.5, -0.5, 0.5, 0.5)
    lockup_box = pymupdf.Rect()
    for drawing in drawings[:8]:
        lockup_box |= drawing['rect']
    lockup_box += (-0.5, -0.5, 0.5, 0.5)
    width = 720
    height = lockup_box.height * width / lockup_box.width
    symbol_height = symbol_box.height * 512 / symbol_box.width
    symbols = [artwork_group(paths=approved[:1], box=symbol_box, width=512)]
    lockup = [artwork_group(paths=approved, box=lockup_box, width=width)]
    assets = {
        'helanak-symbol.svg': svg_document(title='Helanak symbol', width=512, height=symbol_height, children=symbols),
        'helanak-logo-no-tagline.svg': svg_document(title='HELANAK', width=width, height=height, children=lockup),
    }
    # Additional Persian typography uses the site's own Vazirmatn font.
    persian_name, name_box, _ = outlined_text(text='هلانک', language='fa', weight=700)
    name_scale = 300 / name_box.width
    symbol_width = 475
    symbol_height_fa = symbol_box.height * symbol_width / symbol_box.width
    persian_symbol = ET.Element('g', {'transform': 'translate(122.5 0)'})
    persian_symbol.append(artwork_group(paths=approved[:1], box=symbol_box, width=symbol_width))
    persian_name.set('transform', f'translate(210 {symbol_height_fa + 36:.6f}) scale({name_scale:.9f}) translate({-name_box.x0:.6f} {-name_box.y0:.6f})')
    persian_height = symbol_height_fa + 36 + name_box.height * name_scale
    persian_lockup = [persian_symbol, persian_name]
    assets['helanak-logo-fa-no-tagline.svg'] = svg_document(title='هلانک', width=width, height=persian_height, children=copy.deepcopy(persian_lockup))
    for language in ('fa', 'en'):
        slogan, text_box, em = outlined_text(text=TAGLINES[language], language=language)
        scale = min(42 / em, 690 / text_box.width)
        slogan.set('transform', f'translate({(width - text_box.width * scale) / 2:.6f} {height + 40:.6f}) scale({scale:.9f}) translate({-text_box.x0:.6f} {-text_box.y0:.6f})')
        name = 'helanak-logo-with-name-and-tagline.svg' if language == 'en' else 'helanak-logo-persian-tagline.svg'
        assets[name] = svg_document(title='Helanak — ' + TAGLINES[language], width=width,
            height=height + 40 + text_box.height * scale, children=copy.deepcopy(lockup) + [slogan])
        if language == 'fa':
            fa_slogan = copy.deepcopy(slogan)
            fa_slogan.set('transform', f'translate({(width - text_box.width * scale) / 2:.6f} {persian_height + 40:.6f}) scale({scale:.9f}) translate({-text_box.x0:.6f} {-text_box.y0:.6f})')
            assets['helanak-logo-fa-with-tagline.svg'] = svg_document(title='هلانک — ' + TAGLINES['fa'], width=width,
                height=persian_height + 40 + text_box.height * scale, children=copy.deepcopy(persian_lockup) + [fa_slogan])
    icon_width = 440
    icon_height = icon_width * symbol_box.height / symbol_box.width
    icon = ET.Element('g', {'transform': f'translate(36 {(512 - icon_height) / 2:.6f})'})
    icon.append(artwork_group(paths=approved[:1], box=symbol_box, width=icon_width))
    assets['helanak-favicon.svg'] = svg_document(title='Helanak', width=512, height=512,
        children=[ET.Element('rect', {'width': '512', 'height': '512', 'fill': CREAM}), icon])
    exports = []
    for name, svg in assets.items():
        root = ET.fromstring(svg)
        if any(element.tag.rsplit('}', 1)[-1] not in ('svg', 'title', 'g', 'path', 'rect') for element in root.iter()):
            raise RuntimeError('Unexpected SVG element.')
        (DESTINATION / name).write_text(svg, encoding='utf-8')
    for size in (16, 32, 48, 180, 192, 270, 512):
        exports.append(png(svg=assets['helanak-favicon.svg'], width=size, destination=DESTINATION / f'helanak-icon-{size}.png'))
    for name, size in (('helanak-symbol', 104), ('helanak-logo-no-tagline', 360),
                       ('helanak-logo-with-name-and-tagline', 560), ('helanak-logo-persian-tagline', 560),
                       ('helanak-logo-fa-no-tagline', 360), ('helanak-logo-fa-with-tagline', 560)):
        exports.append(png(svg=assets[name + '.svg'], width=size, destination=DESTINATION / f'{name}-{size}.png'))
    Image.open(DESTINATION / 'helanak-icon-512.png').save(DESTINATION / 'helanak-favicon.ico', sizes=[(16, 16), (32, 32), (48, 48)])
    manifest = {'source': 'originals/2026-12-08/helanak-final.ai', 'source_sha256': hashlib.sha256(source).hexdigest(),
        'artboards_reviewed': len(document), 'approved_vector_paths': 8, 'color': ORANGE,
        'taglines': TAGLINES, 'fonts': ['Vazirmatn', 'Poppins'], 'exports': exports,
        'files': {path.name: hashlib.sha256(path.read_bytes()).hexdigest() for path in sorted(DESTINATION.iterdir()) if path.is_file()}}
    (ROOT / 'assets/brand/manifest.json').write_text(json.dumps(manifest, ensure_ascii=False, indent=2), encoding='utf-8')
    print(json.dumps({'source_sha256': manifest['source_sha256'], 'svg_files': len(assets), 'png_files': len(exports)}, indent=2))


if __name__ == '__main__':
    main()
