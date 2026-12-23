# CityU CSE Portal — standalone C edition

The C application renders HTML, validates forms and queries SQLite. The Python
standard-library adapter is a development HTTP server: it serves the shared
assets, initializes the database, checks coordinator credentials and forwards
requests to the C executable. WordPress, PHP and npm are not needed.

## Run on Linux

Install a C compiler, Make, Python 3 and the SQLite 3 runtime (`libsqlite3.so.0`).
From the repository root:

```sh
make -C standalone
python3 standalone/serve.py --demo
```

Open `http://localhost:8080/` on your machine, or open the live preview in Arena.
`--demo` adds fictional data once per database. Omit it for an empty portal.
Use `--db PATH` for a separate database and `--port PORT` for another port.

Without a password, only the landing page, notices and timetable are accessible.
For local coordinator access, restart with `PORTAL_PASSWORD` set to a strong
password. For example, in Bash (the password won't be echoed):

```sh
read -rsp 'Coordinator password: ' PORTAL_PASSWORD; printf '\n'
export PORTAL_PASSWORD
python3 standalone/serve.py --demo
```

Use **Coordinator login** and enter `coordinator` as the username. This preview
uses HTTP Basic authentication with one shared account. Use only fictional data
with the development server; it binds to all interfaces for previews and is not
intended for production. A real deployment needs HTTPS, individual accounts and
a production HTTP server. No WordPress data or accounts are migrated automatically.

The standalone edition supports student registration, daily attendance entries,
subject marks (with totals), timetable entries, publishing notices, and fee
balances in taka. Reenter the same identifying fields to update an existing
record. The original CSS, university logo, navigation and card styles are reused;
the module screens use simpler record tables and forms rather than reproducing
the WordPress profile pages, bulk registers, or timetable grid.

## Test

```sh
make -C standalone
python3 standalone/test_portal.py
```
