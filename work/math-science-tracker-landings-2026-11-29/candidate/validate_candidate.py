#!/usr/bin/env python3
"""Read-only candidate verification, apart from private temporary test fixtures."""
from pathlib import Path
import hashlib
import json
import subprocess
import xml.etree.ElementTree as ET
from bs4 import BeautifulSoup

root = Path(__file__).resolve().parent
baseline = root.parent / 'baseline'
old = json.loads((baseline / 'breakthrough-records-v1.json').read_text())
new = json.loads((root / 'breakthrough-records-v1.json').read_text())
checks = {}
checks['all_210_prior_rows_unchanged'] = new['records'][:210] == old['records']
checks['one_append_only_revision'] = len(new['records']) == 211 and new['records'][-1]['revision_id'] == 'math-kakeya-three-dimensions-2025.v2'
checks['scientific_hashes'] = all(r['content_sha256'] == hashlib.sha256(json.dumps({k:v for k,v in r.items() if k != 'content_sha256'}, ensure_ascii=False, sort_keys=True, separators=(',', ':')).encode()).hexdigest() for r in new['records'])
latest = {}
for r in new['records']:
    if r['record_id'] not in latest or r['revision'] > latest[r['record_id']]['revision']:
        latest[r['record_id']] = r
checks['stable_174_ids'] = len(latest) == 174 and set(latest) == {r['record_id'] for r in old['records']}
soup = BeautifulSoup((root / 'post-content.html').read_text(), 'html.parser')
base_soup = BeautifulSoup((baseline / 'post-content.html').read_text(), 'html.parser')
checks['all_cards_preserved'] = [x['id'] for x in soup.select('article.kmsbt-entry')] == [x['id'] for x in base_soup.select('article.kmsbt-entry')]
checks['filters_and_reset_preserved'] = [str(x) for x in soup.select('.kmsbt-controls')] == [str(x) for x in base_soup.select('.kmsbt-controls')]
checks['filter_script_preserved'] = [x.string for x in soup.select('script:not([type])')] == [x.string for x in base_soup.select('script:not([type])')]
checks['no_body_hero_or_h1'] = not soup.select('img, h1')
checks['schema_itemlist_preserved'] = [json.loads(x.string)['mainEntity'] for x in soup.select('script[type="application/ld+json"]')] == [json.loads(x.string)['mainEntity'] for x in base_soup.select('script[type="application/ld+json"]')]
def panel(text):
    return text.split('function kingy_breakthrough_watch_citation_panel() {',1)[1].split('return ob_get_clean();',1)[0]
checks['fixed_archive_panel_unchanged'] = panel((root / 'kingy-breakthrough-watch.php').read_text()) == panel((baseline / 'kingy-breakthrough-watch.php').read_text())
lint = [subprocess.run(['php', '-l', str(p)], capture_output=True, text=True) for p in root.glob('*.php')]
checks['php_lint'] = all(p.returncode == 0 for p in lint)
route = subprocess.run(['php', str(root / 'test_routes.php')], capture_output=True, text=True)
checks['php_route_tests'] = route.returncode == 0
sitemap = subprocess.run(['php', str(root / 'test_routes.php'), 'sitemap'], capture_output=True, text=True)
try:
    urls = [x.text for x in ET.fromstring(sitemap.stdout).iter('{http://www.sitemaps.org/schemas/sitemap/0.9}loc')]
    checks['exact_selected_sitemap'] = sitemap.returncode == 0 and len(urls) == 3 and set(urls) == {latest[i]['canonical_url'] for i in json.loads((root/'breakthrough-landings-v1.json').read_text())['records']}
except ET.ParseError:
    checks['exact_selected_sitemap'] = False
report = {'ok': all(checks.values()), 'checks': checks, 'route_test_stdout': route.stdout, 'route_test_stderr': route.stderr, 'sitemap_stderr': sitemap.stderr, 'hashes': {p.name: hashlib.sha256(p.read_bytes()).hexdigest() for p in root.iterdir() if p.is_file()}, 'limits': ['No CMS writes, browser rendering, source proof builds or live verification by this worker. Coordinator owns those checks.']}
print(json.dumps(report, indent=2))
raise SystemExit(0 if report['ok'] else 1)
