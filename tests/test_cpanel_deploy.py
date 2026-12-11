import importlib.util
import io
import json
import os
from pathlib import Path
import unittest
from unittest.mock import patch

spec = importlib.util.spec_from_file_location('cpanel_deploy', Path(__file__).resolve().parents[1] / 'scripts/deploy-cpanel-api.py')
client = importlib.util.module_from_spec(spec)
spec.loader.exec_module(client)


class DeploymentTests(unittest.TestCase):
    def test_missing_credential_never_sends_a_request(self):
        with patch.dict(os.environ, {}, clear=True), patch.object(client, 'urlopen') as request:
            with self.assertRaises(RuntimeError):
                client.api('VersionControl', 'update')
            request.assert_not_called()

    def test_queue_acceptance_does_not_mean_success(self):
        self.assertFalse(client.deployment_complete({'timestamps': {'queued': '1'}}, 'a' * 40))

    def test_failed_task_and_wrong_commit_are_rejected(self):
        for deployment in (
            {'timestamps': {'failed': '1'}},
            {'timestamps': {'canceled': '1'}},
            {'timestamps': {'succeeded': '1'}, 'repository_state': {'identifier': 'b' * 40}},
        ):
            with self.subTest(deployment=deployment), self.assertRaises(RuntimeError):
                client.deployment_complete(deployment, 'a' * 40)

    def test_matching_success_is_accepted(self):
        self.assertTrue(client.deployment_complete({
            'timestamps': {'succeeded': '1'}, 'repository_state': {'identifier': 'a' * 40},
        }, 'a' * 40))

    def test_api_error_is_rejected_and_token_is_redacted(self):
        response = io.BytesIO(json.dumps({'result': {'status': 0, 'errors': ['failed test-secret']}}).encode())
        with patch.dict(os.environ, {'CPANEL_API_TOKEN': 'test-secret'}), patch.object(client, 'urlopen', return_value=response):
            with self.assertRaises(RuntimeError) as error:
                client.api('VersionControl', 'update')
            self.assertNotIn('test-secret', str(error.exception))

    def test_success_is_tracked_by_id_not_an_older_deployment(self):
        sha = 'a' * 40
        replies = [
            {},
            [{'repository_root': client.REPOSITORY, 'branch': 'backend-deploy', 'last_update': {'identifier': sha}}],
            {'deploy_id': 2},
            [{'deploy_id': 1, 'timestamps': {'succeeded': '1'}, 'repository_state': {'identifier': sha}},
             {'deploy_id': 2, 'timestamps': {'queued': '1'}}],
            [{'deploy_id': 2, 'timestamps': {'succeeded': '1'}, 'repository_state': {'identifier': sha}}],
        ]
        with patch.object(client, 'api', side_effect=replies) as api, patch.object(client.time, 'sleep'):
            client.deploy(sha)
        self.assertEqual(api.call_count, 5)

    def test_pull_timeout_never_starts_a_deployment(self):
        with patch.object(client, 'api', return_value=[]) as api, patch.object(client.time, 'monotonic', side_effect=[0, 601]):
            with self.assertRaises(TimeoutError):
                client.deploy('a' * 40)
        self.assertEqual(api.call_count, 1)


if __name__ == '__main__':
    unittest.main()
