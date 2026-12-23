"""Integration smoke test for the C portal and its development adapter."""
import base64
from http.client import HTTPConnection
import os
from pathlib import Path
import re
import subprocess
import sys
import tempfile
import unittest
from urllib.parse import urlencode

HERE = Path(__file__).resolve().parent


class PortalTest(unittest.TestCase):
    def test_workflow(self):
        with tempfile.TemporaryDirectory() as tmp, subprocess.Popen(
            [sys.executable, str(HERE / 'serve.py'), '--port', '0', '--db', str(Path(tmp) / 'test.db'), '--demo'],
            env={**os.environ, 'PORTAL_PASSWORD': 'test-only'}, stdout=subprocess.PIPE,
            stderr=subprocess.DEVNULL, text=True,
        ) as server:
            try:
                port = int(server.stdout.readline().split()[-1])
                auth = 'Basic ' + base64.b64encode(b'coordinator:test-only').decode()

                def request(path, fields=None, manager=False):
                    conn = HTTPConnection('127.0.0.1', port, timeout=5)
                    headers = {'Authorization': auth} if manager else {}
                    if fields is not None:
                        headers['Content-Type'] = 'application/x-www-form-urlencoded'
                    try:
                        conn.request('POST' if fields is not None else 'GET', path,
                                     urlencode(fields) if fields is not None else None, headers)
                        response = conn.getresponse()
                        return response.status, response.read().decode()
                    finally:
                        conn.close()

                self.assertIn('CSE Student Portal', request('/')[1])
                self.assertIn('Welcome to the CSE portal', request('/notices')[1])
                self.assertIn('Programming Fundamentals', request('/timetable')[1])
                self.assertEqual(request('/assets/css/app.css')[0], 200)
                for private in ('/students', '/attendance', '/marks', '/fees', '/coordinator'):
                    self.assertEqual(request(private)[0], 401)
                status, page = request('/students', manager=True)
                self.assertEqual(status, 200)
                token = re.search(r'name="csrf" value="([^"]+)"', page)[1]

                def save(path, *values, csrf=token, manager=True):
                    return request(path, {'csrf': csrf, **{f'f{i}': v for i, v in enumerate(values)}}, manager)[0]

                self.assertEqual(save('/students', '42', '<Example>', '2', 'B', csrf='wrong'), 403)
                self.assertEqual(save('/notices', 'Unauthenticated', 'Test', manager=False), 401)
                self.assertEqual(save('/students', '42', '<Example>', '2', 'B'), 303)
                self.assertIn('&lt;Example&gt;', request('/students', manager=True)[1])
                self.assertEqual(save('/attendance', '42', '2026-02-30', 'Present'), 400)
                self.assertEqual(save('/attendance', 'missing', '2026-02-28', 'Present'), 400)
                self.assertEqual(save('/attendance', '42', '2026-02-28', 'Late'), 303)
                self.assertEqual(save('/marks', '42', 'CSE201', '41', '52'), 400)
                self.assertEqual(save('/marks', '42', 'CSE201', '33', '55'), 303)
                self.assertIn('<td>88</td>', request('/marks', manager=True)[1])
                self.assertEqual(save('/fees', '42', 'Fall', '1000', '400'), 303)
                self.assertEqual(save('/fees', '42', 'Fall', '1000', '700'), 303)
                self.assertIn('<td>300</td>', request('/fees', manager=True)[1])
                self.assertEqual(save('/timetable', 'Year 2', 'Monday', '1', 'CSE201', 'Room 3'), 303)
                self.assertIn('Room 3', request('/timetable')[1])
                self.assertEqual(save('/notices', 'Test notice', 'Test body'), 303)
                self.assertIn('Test notice', request('/')[1])
                self.assertEqual(request('/does-not-exist')[0], 404)
            finally:
                server.terminate()


if __name__ == '__main__':
    unittest.main()
