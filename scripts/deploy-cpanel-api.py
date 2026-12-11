"""Deploy the backend through cPanel UAPI without SSH shell access."""
import json
import os
import time
from urllib.parse import urlencode
from urllib.request import Request, urlopen

BASE_URL = 'https://s13.hosterpk.com:2083/execute'
REPOSITORY = '/home4/globala6/api.alnasrenglishacademy.com/app'


def api(module, function, **parameters):
    token = os.environ.get('CPANEL_API_TOKEN')
    if not token:
        raise RuntimeError('CPANEL_API_TOKEN is required; store it as a GitHub repository secret.')
    request = Request(
        f'{BASE_URL}/{module}/{function}?{urlencode(parameters)}',
        headers={'Authorization': f'cpanel globala6:{token}', 'Accept': 'application/json'},
    )
    with urlopen(request, timeout=60) as response:
        result = json.load(response)['result']
    if result.get('status') != 1:
        detail = json.dumps(result.get('errors')).replace(token, '[redacted]')
        raise RuntimeError(f'{module}/{function} failed: {detail}')
    return result.get('data')


def deployment_complete(deployment, expected_commit):
    timestamps = deployment.get('timestamps', {})
    if timestamps.get('failed') or timestamps.get('canceled'):
        raise RuntimeError(f"Deployment failed; inspect cPanel log {deployment.get('log_path')}")
    if not timestamps.get('succeeded'):
        return False
    actual = deployment.get('repository_state', {}).get('identifier')
    if actual != expected_commit:
        raise RuntimeError(f'Deployed commit {actual} does not match requested commit {expected_commit}.')
    return True


def deploy(expected_commit):
    api('VersionControl', 'update', repository_root=REPOSITORY, branch='backend-deploy')
    deadline = time.monotonic() + 600
    while time.monotonic() < deadline:
        repositories = api('VersionControl', 'retrieve', fields='repository_root,branch,last_update,tasks,deployable')
        repository = next((item for item in repositories if item['repository_root'] == REPOSITORY), {})
        actual = (repository.get('last_update') or {}).get('identifier')
        if actual == expected_commit and repository.get('branch') == 'backend-deploy' and not repository.get('tasks'):
            break
        time.sleep(5)
    else:
        raise TimeoutError('cPanel did not pull the requested backend commit within ten minutes.')

    queued = api('VersionControlDeployment', 'create', repository_root=REPOSITORY)
    deploy_id = str(queued['deploy_id'])
    print(f'Deployment {deploy_id} queued; log: {queued.get("log_path")}', flush=True)
    deadline = time.monotonic() + 900
    while time.monotonic() < deadline:
        deployments = api('VersionControlDeployment', 'retrieve')
        deployment = next((item for item in deployments if str(item['deploy_id']) == deploy_id), None)
        if deployment and deployment_complete(deployment, expected_commit):
            print(f'Backend deployment and migrations succeeded for {expected_commit}.', flush=True)
            return
        time.sleep(5)
    raise TimeoutError('Deployment did not finish within fifteen minutes. Check its cPanel log before retrying.')


if __name__ == '__main__':
    commit = os.environ.get('DEPLOY_COMMIT', '')
    if len(commit) != 40 or any(character not in '0123456789abcdef' for character in commit):
        raise SystemExit('DEPLOY_COMMIT must be the full backend-deploy commit SHA.')
    deploy(commit)
