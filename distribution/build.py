#!/usr/bin/env python3
"""Build clean WordPress.org and updater-enabled direct distributions."""
import argparse
import hashlib
import json
from pathlib import Path
import re
import shutil
import subprocess
import sys
import tempfile
import zipfile

def header(source, name):
    match = re.search(r'^'+re.escape(name)+r':\s*(.+)$', source, re.M)
    if not match:
        raise ValueError('Missing '+name)
    return match[1].strip()

def main():
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--channel',choices=['wordpress-org','direct','all'],default='wordpress-org')
    parser.add_argument('--root',type=Path,default=Path(__file__).resolve().parents[1])
    parser.add_argument('--allow-dirty',action='store_true',help='Allow building with uncommitted changes in the git working tree')
    args=parser.parse_args()
    root=args.root.resolve(); source=root/'theme';slug=header((source/'style.css').read_text(),'Text Domain')
    style=(source/'style.css').read_text();version=header(style,'Version')
    assert re.fullmatch(r'[a-z0-9]+(?:-[a-z0-9]+)*',slug)
    assert re.fullmatch(r'\d+(?:\.\d+){1,3}(?:-(?:alpha|beta|rc)\.\d+)?',version)  # 1.8.0 or a pre-release such as 1.8.0-beta.1
    functions_match=re.search(r"define\(\s*['\"]STACKLESS_THEME_VERSION['\"]\s*,\s*['\"]([^'\"]+)['\"]\s*\)",(source/'functions.php').read_text())
    assert functions_match and functions_match[1]==version, f'STACKLESS_THEME_VERSION ({functions_match[1] if functions_match else "missing"}) does not match style.css Version ({version})'
    stable_tag=header((source/'readme.txt').read_text(),'Stable tag')
    assert stable_tag==version, f'readme.txt Stable tag ({stable_tag}) does not match style.css Version ({version})'
    assert 'Update URI:' not in style and not (source/'inc/gt-theme-updater.php').exists() and not (source/'inc/gt-license.php').exists(), 'Canonical theme must remain updater-free'
    if (root/'.git').exists():
        status=subprocess.run(['git','-C',str(root),'status','--porcelain'],capture_output=True,text=True)
        if status.returncode==0 and status.stdout.strip():
            if not args.allow_dirty:
                raise SystemExit('Refusing to build from a dirty git working tree (pass --allow-dirty to override).')
            print('Warning: building from a dirty git working tree.',file=sys.stderr)
    php=shutil.which('php')
    assert php, 'php binary not found in PATH'
    for php_file in sorted(source.rglob('*.php')):
        lint=subprocess.run([php,'-l',str(php_file)],capture_output=True,text=True)
        if lint.returncode!=0:
            raise SystemExit((lint.stderr or lint.stdout).strip())
    subprocess.run([str(root/'scripts/minify.sh'),'--check'],check=True)  # minified assets must match their sources
    output=root/'build';output.mkdir(exist_ok=True)
    channels=['wordpress-org','direct'] if args.channel=='all' else [args.channel]
    manifest={}
    for channel in channels:
        with tempfile.TemporaryDirectory(prefix=slug+'-package-') as temp:
            staged=Path(temp)/slug
            shutil.copytree(source,staged,ignore=shutil.ignore_patterns('.DS_Store','.git','node_modules','*.map','__pycache__'))
            if channel=='direct':
                (staged/'inc').mkdir(exist_ok=True)
                shutil.copyfile(root/'distribution/gt-license.php',staged/'inc/gt-license.php')
                (staged/'style.css').write_text(style.replace('Version: '+version, 'Version: '+version+'\nUpdate URI: https://gauravtiwari.org/product/'+slug+'/#license'))
                functions=(staged/'functions.php').read_text()
                assert not functions.rstrip().endswith('?>')
                functions += "\n// License-gated updates for the direct-download distribution.\nrequire_once __DIR__ . '/inc/gt-license.php';\nStackless_Theme_License::boot();\n"
                (staged/'functions.php').write_text(functions)
                readme=(staged/'readme.txt').read_text()
                readme += '\n== Updates in this download ==\n\nThis direct-download build receives theme updates with a free license key. Get the key with the free checkout at https://gauravtiwari.org/product/'+slug+'/, then add it under Appearance > Stackless License. The key is lifetime and works on unlimited websites. Without a key the theme works fully and new versions still show under Dashboard > Updates; installing them needs the key.\n\nUpdate checks without a key send only the theme version to gauravtiwari.org. License checks send the license key, theme version and website address. Automatic installation follows your WordPress auto-update preference. A separate WordPress.org build omits the license client and uses the directory update channel.\n'
                (staged/'readme.txt').write_text(readme)
            target=output/(slug+'-'+version+'.zip') if channel=='wordpress-org' else output/'direct'/(slug+'-'+version+'-licensed.zip')
            target.parent.mkdir(exist_ok=True)
            with zipfile.ZipFile(target,'w',zipfile.ZIP_DEFLATED,compresslevel=9) as archive:
                for path in sorted(staged.rglob('*')):
                    if path.is_file():
                        info=zipfile.ZipInfo(str(path.relative_to(staged.parent)),(2026,1,1,0,0,0))
                        info.compress_type=zipfile.ZIP_DEFLATED; info.external_attr=0o100644<<16
                        archive.writestr(info,path.read_bytes())
            with zipfile.ZipFile(target) as archive:
                names=archive.namelist()
                assert {n.split('/')[0] for n in names}=={slug}
                for required in ['style.css','functions.php','theme.json','readme.txt','screenshot.png']:
                    assert slug+'/'+required in names
                assert slug+'/templates/index.html' in names or slug+'/index.php' in names
                assert header(archive.read(slug+'/style.css').decode(),'Version')==version
                has_updater=slug+'/inc/gt-license.php' in names
                assert slug+'/inc/gt-theme-updater.php' not in names
                assert has_updater==(channel=='direct')
                if channel=='wordpress-org':
                    assert b'Update URI:' not in archive.read(slug+'/style.css')
                    assert b'Stackless_Theme_License' not in archive.read(slug+'/functions.php')
            manifest[channel]={'path':str(target),'filename':target.name,'theme':slug,'version':version,'size':target.stat().st_size,'sha256':hashlib.sha256(target.read_bytes()).hexdigest(),'files':len(names),'requires':header(style,'Requires at least'),'requires_php':header(style,'Requires PHP'),'tested':header(style,'Tested up to')}
            print(json.dumps(manifest[channel]),flush=True)
    (output/('manifest-'+args.channel+'.json')).write_text(json.dumps(manifest,indent=2))

if __name__=='__main__': main()
