"""Preserve supplied logo artwork and render deterministic web-sized exports."""

import base64
import hashlib
import json
import shutil
import struct
import subprocess
import sys
import xml.etree.ElementTree as ET
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
SOURCE = Path('C:/Users/Mato/Downloads')
ORIGINALS = ROOT / 'assets/brand/originals'
DESTINATION = ROOT / 'wp-helanak-kids-theme/assets/images/brand'
AUDIT = ROOT / '.local/audit/brand-2026-12-06'
NAMES = ('helanak-symbol', 'helanak-logo-no-tagline', 'helanak-logo-with-name-and-tagline')


def browser(args):
    result = subprocess.run([sys.executable, '-X', 'utf8', str(ROOT / 'tools/helanak-browser.py'), '--session', 'helanak-brand-export', *args], capture_output=True, text=True, encoding='utf-8', timeout=100)
    if result.returncode:
        raise RuntimeError(result.stdout + result.stderr)
    return result.stdout


def main():
    for location in (ORIGINALS, DESTINATION, AUDIT):
        location.mkdir(parents=True, exist_ok=True)
    sources = {}
    for name in NAMES:
        for extension in ('svg', 'png'):
            path = SOURCE / (name + '.' + extension)
            shutil.copyfile(path, ORIGINALS / path.name)
            sources[path.name] = hashlib.sha256(path.read_bytes()).hexdigest()
        data = (SOURCE / (name + '.svg')).read_text(encoding='utf-8')
        tree = ET.fromstring(data)
        assert all(element.tag.rsplit('}', 1)[-1] in ('svg', 'g', 'title', 'path') for element in tree.iter())
        assert not any(key.startswith('on') or key.endswith('href') for element in tree.iter() for key in element.attrib)
        shutil.copyfile(SOURCE / (name + '.svg'), DESTINATION / (name + '.svg'))
    symbol = ET.fromstring((DESTINATION / 'helanak-symbol.svg').read_text(encoding='utf-8'))
    group = symbol.find('{http://www.w3.org/2000/svg}g')
    paths = ''.join(ET.tostring(child, encoding='unicode') for child in group)
    square = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" width="512" height="512"><title>Helanak</title><rect width="512" height="512" fill="#FAF1DE"/><svg x="36" y="110.196078" width="440" height="291.607843" viewBox="295 172 510 338" color="#FF4E00"><g fill="currentColor">' + paths + '</g></svg></svg>'
    (DESTINATION / 'helanak-favicon.svg').write_text(square, encoding='utf-8')
    exports = []
    for size in (16, 32, 48, 180, 192, 270, 512):
        exports.append({'name': 'helanak-icon-' + str(size) + '.png', 'width': size, 'height': size, 'svg': square})
    for name, width, height in (('helanak-symbol', 104, 69), ('helanak-logo-no-tagline', 360, 250), ('helanak-logo-with-name-and-tagline', 560, 445)):
        exports.append({'name': name + '-' + str(width) + '.png', 'width': width, 'height': height, 'svg': (DESTINATION / (name + '.svg')).read_text(encoding='utf-8')})
    script = '''(async function(){var exports=EXPORTS, result={};for(var item of exports){var image=new Image();image.src='data:image/svg+xml;base64,'+btoa(unescape(encodeURIComponent(item.svg)));await image.decode();var canvas=document.createElement('canvas');canvas.width=item.width;canvas.height=item.height;var scale=Math.min(item.width/image.naturalWidth,item.height/image.naturalHeight);var w=image.naturalWidth*scale,h=image.naturalHeight*scale;canvas.getContext('2d').drawImage(image,(item.width-w)/2,(item.height-h)/2,w,h);result[item.name]=canvas.toDataURL('image/png').split(',')[1];}return result;})();'''.replace('EXPORTS', json.dumps(exports))
    script_path = AUDIT / 'render-assets.js'
    script_path.write_text(script, encoding='utf-8')
    browser(['open', 'about:blank'])
    try:
        output = browser(['--eval-file', str(script_path)])
        images = json.loads(output[output.index('{'):])
        for name, data in images.items():
            (DESTINATION / name).write_bytes(base64.b64decode(data))
    finally:
        browser(['close'])
    frames = [(size, (DESTINATION / ('helanak-icon-' + str(size) + '.png')).read_bytes()) for size in (16, 32, 48)]
    offset = 6 + 16 * len(frames)
    entries = []
    for size, data in frames:
        entries.append(struct.pack('<BBBBHHII', size, size, 0, 0, 1, 32, len(data), offset))
        offset += len(data)
    (DESTINATION / 'helanak-favicon.ico').write_bytes(struct.pack('<HHH', 0, 1, len(frames)) + b''.join(entries) + b''.join(data for size, data in frames))
    manifest = {'originals_sha256': sources, 'exports': [{'file': item['name'], 'width': item['width'], 'height': item['height']} for item in exports], 'svg_artwork_unchanged': True, 'colors': {'logo': '#FF4E00', 'icon_canvas': '#FAF1DE'}}
    (ROOT / 'assets/brand/manifest.json').write_text(json.dumps(manifest, indent=2), encoding='utf-8')
    print(json.dumps({'originals_preserved': len(sources), 'web_assets': len(list(DESTINATION.iterdir())), 'raster_exports': len(images)}), flush=True)


if __name__ == '__main__':
    main()
