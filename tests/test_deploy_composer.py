"""Check that deployment never runs an unverified Composer installer."""
import hashlib
from pathlib import Path
import re
import shutil
import subprocess
import tempfile
import unittest


@unittest.skipUnless(shutil.which('php'), 'PHP CLI is required')
class ComposerInstallerTests(unittest.TestCase):
    def test_installer_requires_matching_signature(self):
        root = Path(__file__).resolve().parents[1]
        script = (root / 'backend/deploy.sh').read_text()
        code = re.search(r'"\$php_bin" -r \'\n(.*?)\n    \' "\$composer_setup"', script, re.S).group(1)
        with tempfile.TemporaryDirectory(prefix='composer test ') as directory:
            folder = Path(directory)
            installer = folder / 'installer.txt'
            installer.write_bytes(b'<?php echo "fixture";')
            signature = folder / 'signature.txt'
            output = folder / 'verified.php'
            program = folder / 'check.php'
            program.write_text('<?php\n' + code.replace('https://composer.github.io/installer.sig', signature.as_posix()).replace('https://getcomposer.org/installer', installer.as_posix()))
            signature.write_text('invalid')
            result = subprocess.run(['php', str(program), str(output)], capture_output=True)
            self.assertNotEqual(result.returncode, 0)
            self.assertFalse(output.exists())
            signature.write_text(hashlib.sha384(installer.read_bytes()).hexdigest())
            result = subprocess.run(['php', str(program), str(output)], capture_output=True)
            self.assertEqual(result.returncode, 0, result.stderr.decode())
            self.assertEqual(output.read_bytes(), installer.read_bytes())


if __name__ == '__main__':
    unittest.main()
