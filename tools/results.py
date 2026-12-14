import csv, json, statistics, sys
import xml.etree.ElementTree as ET
from pathlib import Path
p = Path(sys.argv[1])
def read(name):
    return json.loads((p / name).read_text())
cog, mi = read('cognitive.json'), read('mi.json')
xml = ET.parse(p / 'cc.xml')
coverage = ET.parse(p / 'coverage.xml')
print((p/'revision.txt').read_text().strip())
print('Metodas                   CC  CC2  Kogn.  Eilutės  Nepasiektos')
total = hit = 0
for cls, names in [('DateParser', ['getValidDate','format']), ('DateHelper',['age','date'])]:
    node = xml.find(f".//class[@name='{cls}']")
    file = next(f for f in coverage.iter('file') if f.get('name').endswith('/'+cls+'.php'))
    for name in names:
        m = node.find(f"method[@name='{name}']").attrib
        lines = {int(l.get('num')): int(l.get('count')) for l in file.findall('line') if l.get('type')=='stmt' and int(m['start'])<=int(l.get('num'))<=int(m['end'])}
        missing = [k for k,v in lines.items() if not v]
        num = len(lines)-len(missing)
        hit += num
        total += len(lines)
        print(f"{cls+'.'+name:<26} {m['ccn']:>1} {m['ccn2']:>4} {cog[cls][name]:>6} {num:>5}/{len(lines):<4} {missing or '–'}")
print(f'4 metodai: {hit}/{total} ({hit/total:.2%})')
for key,v in mi.items():
    if 'mi' in v:
        print(key, ' '.join(f'{k}={v[k]}' for k in ('mi','mIwoC','wmc','lcom','nbMethods')))
with (p/'app.csv').open() as f:
    rows = list(csv.DictReader(f))
values = [float(r['mi']) for r in rows if r['mi']!='N/A' and int(r['nbMethods'])>0]
print(f'app/ MI, klasės su metodais: n={len(values)}, vidurkis={statistics.mean(values):.2f}, mediana={statistics.median(values):.2f}')
print('PHPMD:',sum('.php:' in s for s in (p/'phpmd.txt').read_text().splitlines()), 'PHPCS:',read('phpcs.json')['totals'])
