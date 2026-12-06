"""Read and update only Helanak English translations through authenticated REST."""

import argparse
import getpass
import hashlib
import html
import http.cookiejar
import json
import re
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
BASES = {'local': 'http://localhost/wp', 'live': 'https://helanak.com'}


def sha(value):
    return hashlib.sha256(value.encode()).hexdigest()


class SameOriginRedirect(urllib.request.HTTPRedirectHandler):
    def __init__(self, *, base):
        super().__init__()
        self.origin = urllib.parse.urlsplit(base).netloc

    def redirect_request(self, *args, **kwargs):
        # urllib invokes its protocol callback positionally.
        target = args[5] if len(args) > 5 else kwargs['newurl']
        if urllib.parse.urlsplit(target).netloc != self.origin:
            raise RuntimeError('Off-site redirect refused.')
        return super().redirect_request(*args, **kwargs)


class Session:
    def __init__(self, *, base):
        self.base = base
        self.cookies = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.cookies), SameOriginRedirect(base=base))
        self.opener.addheaders = [('User-Agent', 'HelanakBilingualContent/1.0')]
        self.logout_url = None
        self.api = None

    def read(self, *, url, data=None, headers=None):
        request = urllib.request.Request(url, data=data, headers=headers or {})
        try:
            return self.opener.open(request, timeout=60)
        except urllib.error.HTTPError as error:
            body = error.read().decode('utf-8', errors='replace')
            raise RuntimeError('HTTP ' + str(error.code) + ': ' + body[:1500]) from None

    def login(self, *, username):
        with self.read(url=self.base + '/wp-login.php') as response:
            response.read()
        password = getpass.getpass('WordPress administrator password: ')
        data = urllib.parse.urlencode({'log': username, 'pwd': password, 'testcookie': '1', 'redirect_to': self.base + '/wp-admin/'}).encode()
        password = None
        with self.read(url=self.base + '/wp-login.php', data=data) as response:
            admin = response.read().decode('utf-8')
        if not any(cookie.name.startswith('wordpress_logged_in_') for cookie in self.cookies):
            raise RuntimeError('Administrator login was not accepted.')
        match = re.search(r'href=[\'\"]([^\'\"]*wp-login\.php\?action=logout[^\'\"]*)', admin)
        if not match:
            raise RuntimeError('Owned logout link was not found.')
        self.logout_url = html.unescape(match[1])
        with self.read(url=self.base + '/wp-admin/admin.php?page=helanak-translations') as response:
            markup = response.read().decode('utf-8')
        settings = re.search(r'var\s+wpApiSettings\s*=\s*(\{.*?\});', markup, re.DOTALL)
        if not settings:
            raise RuntimeError('Translation administration REST settings were not found.')
        self.api = json.loads(settings[1])
        if urllib.parse.urlsplit(self.api['root']).netloc != urllib.parse.urlsplit(self.base).netloc:
            raise RuntimeError('Unexpected REST API origin.')

    def export(self):
        records = []
        for kind in ('post', 'term', 'attribute'):
            page = 1
            while True:
                separator = '&' if '?' in self.api['root'] else '?'
                url = self.api['root'] + 'helanak/v1/translations' + separator + urllib.parse.urlencode({'kind': kind, 'page': page, 'per_page': 100})
                with self.read(url=url, headers={'X-WP-Nonce': self.api['nonce']}) as response:
                    records.extend(json.load(response))
                    total_pages = int(response.headers['X-WP-TotalPages'])
                if page >= total_pages:
                    break
                page += 1
        return records

    def state(self):
        host = urllib.parse.urlsplit(self.base).hostname
        cookies = [{'name': cookie.name, 'value': cookie.value, 'domain': host if host == 'localhost' else cookie.domain, 'path': cookie.path, 'secure': cookie.secure, 'httpOnly': any(key.lower() == 'httponly' for key in cookie._rest), 'sameSite': 'Lax', 'expires': cookie.expires or -1} for cookie in self.cookies]
        return {'cookies': cookies, 'origins': [], 'logout_url': self.logout_url}

    def logout(self):
        if self.logout_url:
            with self.read(url=self.logout_url) as response:
                response.read()
            with self.read(url=self.base + '/wp-admin/') as response:
                if 'wp-login.php' not in response.url:
                    raise RuntimeError('Owned verification login is still active.')


def field_map(records):
    return {(record['kind'], record['id'], field['field']): field for record in records for field in record['fields']}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('action', choices=('export', 'apply', 'logout'))
    parser.add_argument('--site', choices=tuple(BASES), required=True)
    parser.add_argument('--directory', required=True)
    parser.add_argument('--pack')
    parser.add_argument('--state', help='Verified component release required before production writes.')
    parser.add_argument('--retain-browser-state', action='store_true')
    args = parser.parse_args()
    directory = Path(args.directory).resolve()
    if not directory.is_relative_to(ROOT / '.local'):
        raise RuntimeError('A private workspace audit directory is required.')
    directory.mkdir(parents=True, exist_ok=True)
    session_file = directory / (args.site + '-auth.json')
    client = Session(base=BASES[args.site])
    if args.action == 'logout':
        state = json.loads(session_file.read_text(encoding='utf-8'))
        client.logout_url = state['logout_url']
        host = urllib.parse.urlsplit(client.base).hostname
        if urllib.parse.urlsplit(client.logout_url).hostname != host:
            raise RuntimeError('Unexpected logout origin.')
        for item in state['cookies']:
            if item['domain'].lstrip('.') != host:
                raise RuntimeError('Unexpected cookie origin.')
            domain = 'localhost.local' if host == 'localhost' else item['domain']
            client.cookies.set_cookie(http.cookiejar.Cookie(version=0, name=item['name'], value=item['value'], port=None, port_specified=False, domain=domain, domain_specified=True, domain_initial_dot=domain.startswith('.'), path=item['path'], path_specified=True, secure=item['secure'], expires=item['expires'] if item['expires'] > 0 else None, discard=item['expires'] <= 0, comment=None, comment_url=None, rest={}, rfc2109=False))
        client.logout()
        session_file.unlink()
        (directory / (args.site + '-browser-state.json')).unlink(missing_ok=True)
        print(json.dumps({'owned_session_logged_out': True, 'temporary_auth_deleted': True}), flush=True)
        return
    retain = False
    try:
        client.login(username='admin' if args.site == 'local' else 'helanak_admin')
        current = client.export()
        (directory / (args.site + '-rest-current.json')).write_text(json.dumps(current, ensure_ascii=False, indent=2), encoding='utf-8')
        if args.action == 'apply':
            if not args.pack:
                raise RuntimeError('--pack is required.')
            if args.site == 'live':
                if not args.state:
                    raise RuntimeError('A verified production backup/release is required.')
                state_path = Path(args.state).resolve()
                if not state_path.is_relative_to(ROOT / '.local/deployments'):
                    raise RuntimeError('Unexpected release state path.')
                release = json.loads(state_path.read_text(encoding='utf-8'))
                if release['phase'] != 'verified' or release['components']['helanak-core-plugin']['version'] not in ('0.4.0', '0.4.1', '0.4.2', '0.4.3', '0.4.4', '0.4.5', '0.4.6'):
                    raise RuntimeError('Verify the new bilingual code release before importing English content.')
            pack = json.loads(Path(args.pack).read_text(encoding='utf-8'))
            existing = field_map(current)
            wanted = {(row['kind'], row['id'], row['field']): row for row in pack['entries']}
            pending = []
            conflicts = []
            for key, row in wanted.items():
                actual = existing.get(key)
                if not actual or actual['source_hash'] != row['source_hash']:
                    conflicts.append({'key': key, 'reason': 'source changed or field missing'})
                elif actual['value_hash'] == sha(row['value']):
                    continue
                elif actual['value_hash'] != row['value_hash']:
                    conflicts.append({'key': key, 'reason': 'English content changed'})
                else:
                    pending.append(row)
            missing = [{'key': key, 'source': field['source']} for key, field in existing.items() if args.site == 'live' and re.search('[\u0600-\u06ff]', field['source']) and not field['value'] and key not in wanted]
            if conflicts or missing:
                (directory / 'preflight-conflicts.json').write_text(json.dumps({'conflicts': conflicts, 'missing_translations': missing}, ensure_ascii=False, indent=2), encoding='utf-8')
                raise RuntimeError('Import preflight found ' + str(len(conflicts)) + ' conflicts and ' + str(len(missing)) + ' missing translations. No writes were made.')
            before = directory / (args.site + '-rest-before.json')
            if not before.exists():
                before.write_text(json.dumps(current, ensure_ascii=False, indent=2), encoding='utf-8')
            completed = []
            for start in range(0, len(pending), 50):
                entries = pending[start:start + 50]
                with client.read(url=client.api['root'] + 'helanak/v1/translations', data=json.dumps({'entries': entries}).encode(), headers={'X-WP-Nonce': client.api['nonce'], 'Content-Type': 'application/json'}) as response:
                    completed.extend(json.load(response)['updated'])
                (directory / (args.site + '-import-journal.json')).write_text(json.dumps(completed, indent=2), encoding='utf-8')
                print(json.dumps({'English_fields_updated': len(completed), 'pending_total': len(pending)}), flush=True)
            after = client.export()
            (directory / (args.site + '-rest-after.json')).write_text(json.dumps(after, ensure_ascii=False, indent=2), encoding='utf-8')
            values = field_map(after)
            mismatches = [key for key, row in wanted.items() if key not in values or values[key]['value_hash'] != sha(row['value'])]
            if mismatches:
                raise RuntimeError('Post-import verification mismatches: ' + str(mismatches[:10]))
            print(json.dumps({'verified_English_fields': len(wanted), 'original_content_fields_written': False, 'test_data_imported': False}), flush=True)
        print(json.dumps({'site': args.site, 'entities_exported': len(current), 'fields_exported': len(field_map(current))}), flush=True)
        if args.retain_browser_state:
            state = client.state()
            session_file.write_text(json.dumps(state), encoding='utf-8')
            (directory / (args.site + '-browser-state.json')).write_text(json.dumps({key: state[key] for key in ('cookies', 'origins')}), encoding='utf-8')
            retain = True
    finally:
        if not retain:
            client.logout()


if __name__ == '__main__':
    main()
