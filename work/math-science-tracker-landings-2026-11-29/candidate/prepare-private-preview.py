#!/usr/bin/env python3
"""Build request-isolated preview PHP outside the public document root."""
import argparse
import json
from pathlib import Path
import shutil
import re

parser = argparse.ArgumentParser()
parser.add_argument('destination', type=Path)
parser.add_argument('--plugin-source', required=True, help='Exact active production plugin PHP path, for unchanged archive asset URLs')
args = parser.parse_args()
source = Path(__file__).resolve().parent
dest = args.destination.resolve()
if dest == source or 'public_html' in dest.parts:
    raise SystemExit('Preview destination must be private and separate from candidate sources.')
(dest / 'data').mkdir(parents=True, exist_ok=True)
names = ['breakthrough-records.php', 'breakthrough-landings.php', 'kingy-breakthrough-watch.php', 'template-breakthrough-record.php', 'page-kingy-tracker-preview.php']
for name in names:
    content = (source / name).read_text()
    if name == 'kingy-breakthrough-watch.php':
        content = re.sub(r"(['\"])(kingy_breakthrough_watch_[a-z_]+)\1", lambda m: m[1] + 'KingyTrackerCandidate\\\\' + m[2] + m[1], content)
        content = re.sub(r"define\(\s*'([A-Z_]+)',\s*([^;\n]+)\);", r'const \1 = \2;', content)
        content = content.replace("plugins_url( 'assets/breakthrough-status-2026-08-01.png', __FILE__ )", "\\plugins_url( 'assets/breakthrough-status-2026-08-01.png', " + repr(args.plugin_source) + ' )')
        content = content.replace("plugins_url( 'assets/breakthrough-status-2026-08-01.svg', __FILE__ )", "\\plugins_url( 'assets/breakthrough-status-2026-08-01.svg', " + repr(args.plugin_source) + ' )')
    namespace = '<?php\nnamespace KingyTrackerCandidate;\nuse \\WP_Post;\nuse \\WP_Query;\nuse \\WP_REST_Server;\nuse \\WP_REST_Request;\n'
    if name == 'breakthrough-records.php':
        namespace += 'function get_stylesheet_directory() { return __DIR__; }\n'
        namespace += "function function_exists($name) { return \\function_exists(__NAMESPACE__ . '\\\\' . $name) || \\function_exists($name); }\n"
    (dest / name).write_text(content.replace('<?php', namespace, 1))
for name in ['breakthrough-records-v1.json', 'breakthrough-landings-v1.json']:
    shutil.copyfile(source / name, dest / 'data' / name)
print(json.dumps({'private_preview_directory': str(dest), 'php_files': names}))
