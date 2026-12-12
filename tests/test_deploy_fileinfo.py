"""Check that deployments reject PHP runtimes without image storage support."""
from pathlib import Path
import re
import shutil
import subprocess
import unittest


@unittest.skipUnless(shutil.which('php'), 'PHP CLI is required')
class FileinfoTests(unittest.TestCase):
    def test_missing_fileinfo_stops_deployment(self):
        root = Path(__file__).resolve().parents[1]
        script = (root / 'backend/deploy.sh').read_text()
        check = re.search(r'"\$php_bin" -r \'(if \(!extension_loaded\("fileinfo"\).*?)\'\n', script, re.S).group(1)
        missing = subprocess.run(['php', '-n', '-r', check], capture_output=True, text=True)
        self.assertNotEqual(missing.returncode, 0)
        self.assertIn('Enable the PHP Fileinfo extension', missing.stderr)
        available = subprocess.run(['php', '-r', check], capture_output=True, text=True)
        self.assertEqual(available.returncode, 0, available.stderr)
        handler = (root / 'scripts/cpanel-php84.htaccess').read_text()
        self.assertIn('application/x-httpd-ea-php84', handler)
        self.assertIn('/opt/cpanel/ea-php84/root/usr/bin/php', script)
