"""Development HTTP adapter. Routing, HTML, validation and writes live in C."""
import argparse
import base64
import binascii
import os
from pathlib import Path
import secrets
import sqlite3
import subprocess
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import urlsplit

HERE = Path(__file__).resolve().parent
ASSETS = {
    '/assets/css/app.css': 'text/css; charset=utf-8',
    '/assets/css/branding.css': 'text/css; charset=utf-8',
    '/assets/images/city-university-bangladesh.png': 'image/png',
}


class Handler(BaseHTTPRequestHandler):
    def setup(self):
        super().setup()
        self.connection.settimeout(10)

    def reply(self, status, content, mime='text/plain; charset=utf-8', headers=()):
        self.send_response(status)
        self.send_header('Content-Type', mime)
        self.send_header('Content-Length', str(len(content)))
        self.send_header('Cache-Control', 'no-store')
        self.send_header('X-Content-Type-Options', 'nosniff')
        self.send_header('Content-Security-Policy', "default-src 'self'; base-uri 'none'; form-action 'self'; object-src 'none'")
        for key, value in headers:
            self.send_header(key, value)
        self.end_headers()
        self.wfile.write(content)

    def authenticated(self):
        password = self.server.password
        scheme, _, value = self.headers.get('Authorization', '').partition(' ')
        if not password or scheme.lower() != 'basic':
            return False
        try:
            supplied = base64.b64decode(value, validate=True)
        except (ValueError, binascii.Error):
            return False
        return secrets.compare_digest(supplied, b'coordinator:' + password)

    def dispatch(self):
        try:
            path = urlsplit(self.path).path
        except ValueError:
            return self.reply(400, b'Invalid URL.')
        if path in ASSETS and self.command == 'GET':
            return self.reply(200, (HERE.parent / path.lstrip('/')).read_bytes(), ASSETS[path])
        data = b''
        if self.command == 'POST':
            if self.headers.get_content_type() != 'application/x-www-form-urlencoded':
                return self.reply(415, b'Expected a URL-encoded form.')
            length = self.headers.get('Content-Length', '')
            if not length.isascii() or not length.isdecimal() or len(length) > 5:
                return self.reply(400, b'Invalid Content-Length.')
            if int(length) > 16384:
                return self.reply(413, b'Form is too large.')
            data = self.rfile.read(int(length))
            if len(data) != int(length):
                return self.reply(400, b'Incomplete form.')
        manager = self.authenticated()
        try:
            output = subprocess.run(
                [str(HERE / 'portal')], input=data, capture_output=True, check=True, timeout=10,
                env={'PATH_INFO': path, 'REQUEST_METHOD': self.command,
                     'REMOTE_USER': 'coordinator' if manager else '',
                     'PORTAL_DB': str(self.server.database),
                     'PORTAL_CSRF': self.server.csrf if manager else ''},
            ).stdout
            raw, body = output.split(b'\n\n', 1)
            headers = dict(line.decode('ascii').split(': ', 1) for line in raw.splitlines())
            status = int(headers['Status'].split()[0])
            forward = [(k, headers[k]) for k in ('Location', 'WWW-Authenticate') if k in headers]
        except (subprocess.SubprocessError, OSError, ValueError, KeyError):
            return self.reply(500, b'Portal backend unavailable.')
        self.reply(status, body, headers.get('Content-Type', 'text/plain; charset=utf-8'), forward)

    do_GET = dispatch
    do_POST = dispatch


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--port', type=int, default=8080)
    parser.add_argument('--db', type=Path, default=HERE / 'portal.db')
    parser.add_argument('--demo', action='store_true', help='Load fictional sample records into a new database')
    args = parser.parse_args()
    if not (HERE / 'portal').is_file():
        parser.error('Build the C program with make -C standalone first.')
    os.umask(0o077)
    with sqlite3.connect(args.db) as db:
        db.executescript((HERE / 'schema.sql').read_text())
        if args.demo:
            db.executescript((HERE / 'demo.sql').read_text())
    with ThreadingHTTPServer(('0.0.0.0', args.port), Handler) as server:
        server.database = args.db.resolve()
        server.password = os.environ.get('PORTAL_PASSWORD', '').encode()
        server.csrf = secrets.token_urlsafe(32)
        print(f'CityU C portal listening on port {server.server_port}', flush=True)
        if not server.password:
            print('Public preview only. Set PORTAL_PASSWORD to enable coordinator access.', flush=True)
        server.serve_forever()


if __name__ == '__main__':
    main()
