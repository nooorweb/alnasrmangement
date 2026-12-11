"""Exercise Git synchronization using disposable local repositories."""
import os
from pathlib import Path
import shutil
import subprocess
import tempfile
import unittest

BASH = 'C:/Program Files/Git/bin/bash.exe' if os.name == 'nt' else shutil.which('bash')


@unittest.skipUnless(BASH and shutil.which('git'), 'Git and Bash are required')
class SyncTests(unittest.TestCase):
    def test_unchanged_commits_are_skipped_and_failed_deployments_retry(self):
        script = Path(__file__).resolve().parents[1] / 'backend/sync.sh'
        with tempfile.TemporaryDirectory(prefix='deploy test ') as directory:
            root = Path(directory)
            source, remote, production, home = (root / name for name in ('source', 'remote.git', 'production', 'home'))
            home.mkdir()

            def git(*args, cwd=source):
                return subprocess.run(['git', *args], cwd=cwd, check=True, capture_output=True, text=True).stdout.strip()

            git('init', '--bare', str(remote), cwd=root)
            source.mkdir()
            git('init', '--initial-branch=backend-deploy')
            git('config', 'user.name', 'Deployment test')
            git('config', 'user.email', 'deployment@example.invalid')
            git('config', 'core.autocrlf', 'false')
            shutil.copyfile(script, source / 'sync.sh')
            (source / 'deploy.sh').write_text('echo run >> "$HOME/runs"\n', newline='\n')
            git('add', '.')
            git('commit', '-m', 'Initial backend')
            git('remote', 'add', 'origin', str(remote))
            git('push', '-u', 'origin', 'backend-deploy')
            git('-c', 'core.autocrlf=false', 'clone', '--branch', 'backend-deploy', str(remote), str(production), cwd=root)
            env = {**os.environ, 'HOME': home.as_posix()}

            def sync():
                command = [BASH, str(production / 'sync.sh')]
                if os.name == 'nt':
                    # Git Bash lacks flock; Linux CI exercises the real lock.
                    command = [BASH, '-c', 'flock() { return 0; }; export -f flock; exec /bin/bash "$1"', 'sync-test', (production / 'sync.sh').as_posix()]
                return subprocess.run(command, env=env, capture_output=True, text=True)

            first = sync()
            self.assertEqual(first.returncode, 0, first.stderr)
            self.assertTrue((home / 'runs').exists(), first.stdout + first.stderr)
            self.assertEqual(sync().returncode, 0)
            self.assertEqual((home / 'runs').read_text().splitlines(), ['run'])
            previous = (home / '.alnasr-deployed-commit').read_text()
            (source / 'deploy.sh').write_text('echo run >> "$HOME/runs"\nexit 1\n', newline='\n')
            git('add', 'deploy.sh')
            git('commit', '-m', 'Failing migration fixture')
            git('push')
            self.assertNotEqual(sync().returncode, 0)
            self.assertNotEqual(sync().returncode, 0)
            self.assertEqual((home / '.alnasr-deployed-commit').read_text(), previous)
            self.assertEqual(len((home / 'runs').read_text().splitlines()), 3)


if __name__ == '__main__':
    unittest.main()
