"""Palyginti dviejų paleidimų rezultatus, įskaitant testų failų tapatumą."""
import argparse
import json
import re
import xml.etree.ElementTree as ET
from pathlib import Path

parser = argparse.ArgumentParser()
parser.add_argument('folder', choices=['matavimai','rezultatai'], nargs='?', default='rezultatai')
root = Path(__file__).resolve().parent / parser.parse_args().folder
before, after = root/'pries', root/'po'
methods = {'DateParser':['getValidDate','format'], 'DateHelper':['age','date']}

def collect(p):
    def data(name):
        return json.loads((p/name).read_text())
    cc = ET.parse(p/'cc.xml')
    coverage = ET.parse(p/'coverage.xml')
    cog, mi = data('cognitive.json'), data('mi.json')
    values = {}
    seen = covered = 0
    for cls, names in methods.items():
        attr = next(v for k,v in mi.items() if k.endswith(chr(92)+cls))
        for field in ('mi','wmc','lcom'):
            values[cls+' '+field] = attr[field]
        node = cc.find(f".//class[@name='{cls}']")
        file = next(f for f in coverage.iter('file') if f.get('name').endswith('/'+cls+'.php'))
        for name in names:
            m = node.find(f"method[@name='{name}']").attrib
            for key in ('ccn','ccn2'):
                values[name+' '+key] = int(m[key])
            values[name+' kogn.'] = cog[cls][name]
            for line in file.findall('line'):
                if line.get('type')=='stmt' and int(m['start'])<=int(line.get('num'))<=int(m['end']):
                    seen += 1
                    covered += int(line.get('count'))>0
    values['4 metodų eilutės'] = f'{covered}/{seen}'
    metrics = coverage.find('./project/metrics')
    values['2 klasių eilutės'] = metrics.get('coveredstatements')+'/'+metrics.get('statements')
    values['PHPMD'] = sum('.php:' in line for line in (p/'phpmd.txt').read_text().splitlines())
    for key in ('errors','warnings'):
        values['PHPCS '+key] = data('phpcs.json')['totals'][key]
    run = re.search(r'OK \((\d+) tests, (\d+) assertions\)', (p/'run.txt').read_text())
    if not run:
        raise SystemExit('Nepatvirtintas sėkmingas testų vykdymas: '+str(p))
    values['Testai'],values['Patikros'] = run.groups()
    return values

def tests(p):
    return {file:sha for sha,file in (line.split() for line in (p/'sha256.txt').read_text().splitlines()) if file.startswith('tests/')}

if not all((p/'sha256.txt').is_file() for p in (before,after)):
    raise SystemExit('Pirma vykdykite bash matuoti.sh pries ir bash matuoti.sh po')
if tests(before)!=tests(after) or len(tests(before))!=3:
    raise SystemExit('Patikrinkite testų failų skirtumus.')
print('Visų trijų testų failų SHA-256 sutampa.')
a,b = collect(before),collect(after)
print(f'{"Rodiklis":<27} {"Prieš":>10} {"Po":>10}')
for k in a:
    print(f'{k:<27} {a[k]:>10} {b[k]:>10}')
