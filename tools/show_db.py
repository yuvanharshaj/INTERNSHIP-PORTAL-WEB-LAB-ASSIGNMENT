#!/usr/bin/env python3
"""
tools/show_db.py
Read-only terminal viewer for database/internlaunch.sqlite (Python 3 stdlib only).

WHY open SQLite with `mode=ro` URI?
Opening strictly read-only guarantees you can NEVER accidentally edit, lock, or
corrupt your live submission database while demonstrating it during a viva.
"""

import os
import re
import sqlite3
import sys
import time
from pathlib import Path
from urllib.parse import quote

# Resolve project root relative to this script so it works from any directory
PROJECT_ROOT = Path(__file__).resolve().parent.parent
DB_PATH = PROJECT_ROOT / "database" / "internlaunch.sqlite"
FRIENDLY_EMPTY_MSG = "No submissions yet. Open the site and submit the form first."


def connect_readonly() -> sqlite3.Connection:
    """Open the SQLite database using a strict read-only URI (`?mode=ro`)."""
    if not DB_PATH.is_file():
        print(FRIENDLY_EMPTY_MSG)
        sys.exit(0)

    # Convert Windows backslashes to forward slashes and URL-encode spaces safely
    posix_path = DB_PATH.resolve().as_posix()
    uri = f"file:{quote(posix_path, safe='/:')}?mode=ro"
    conn = sqlite3.connect(uri, uri=True)
    conn.row_factory = sqlite3.Row
    return conn


def truncate(value: object, max_len: int, full: bool = False) -> str:
    """Clean newlines and shorten long text so ASCII tables align neatly."""
    text = "" if value is None else str(value).replace("\r", " ").replace("\n", " ")
    if full or max_len <= 0 or len(text) <= max_len:
        return text
    return text[: max(1, max_len - 3)] + "..."


def print_table(headers: list[str], rows: list[list[object]], max_col: int = 32, full: bool = False) -> None:
    """Render an aligned plain-ASCII table that looks crisp in every terminal."""
    if not rows:
        print("(0 rows)")
        return

    formatted = [[truncate(cell, max_col, full=full) for cell in row] for row in rows]
    widths = [len(h) for h in headers]
    for r in formatted:
        for idx, cell in enumerate(r):
            if len(cell) > widths[idx]:
                widths[idx] = len(cell)

    sep = "+" + "+".join("-" * (w + 2) for w in widths) + "+"
    head = "|" + "|".join(f" {headers[i].ljust(widths[i])} " for i in range(len(headers))) + "|"
    print(sep)
    print(head)
    print(sep)
    for r in formatted:
        print("|" + "|".join(f" {r[i].ljust(widths[i])} " for i in range(len(headers))) + "|")
    print(sep)
    print(f"({len(rows)} row{'s' if len(rows) != 1 else ''})")


def cmd_overview(conn: sqlite3.Connection) -> None:
    """Default command: DB file path, size, and table row counts."""
    size_bytes = DB_PATH.stat().st_size
    print(f"Database file : {DB_PATH}")
    print(f"File size     : {size_bytes:,} bytes ({size_bytes / 1024:.1f} KB)")
    print("Mode          : READ-ONLY (mode=ro)\n")

    tables = conn.execute(
        "SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name"
    ).fetchall()
    if not tables:
        print("No tables found yet.")
        return

    rows = []
    for t in tables:
        name = t["name"]
        # Table names come strictly from sqlite_master above, never user input
        cnt = conn.execute(f'SELECT COUNT(*) FROM "{name}"').fetchone()[0]
        rows.append([name, cnt])
    print_table(["Table", "Rows"], rows)


def cmd_schema(conn: sqlite3.Connection) -> None:
    """Show CREATE TABLE DDL, column definitions, and foreign keys."""
    tables = conn.execute(
        "SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name"
    ).fetchall()
    if not tables:
        print("No tables found.")
        return

    for t in tables:
        name = t["name"]
        print(f"=== TABLE: {name} ===")
        print(t["sql"] or "(no DDL)")
        print()

        cols = conn.execute(f'PRAGMA table_info("{name}")').fetchall()
        col_rows = [
            [c["name"], c["type"], "YES" if c["notnull"] else "NO", "YES" if c["pk"] else "NO"]
            for c in cols
        ]
        print_table(["Column", "Type", "Not Null", "Primary Key"], col_rows, max_col=40, full=True)

        fks = conn.execute(f'PRAGMA foreign_key_list("{name}")').fetchall()
        if fks:
            print("\nForeign Keys:")
            fk_rows = [[fk["from"], fk["table"], fk["to"], fk["on_delete"]] for fk in fks]
            print_table(["Column", "References Table", "Ref Column", "On Delete"], fk_rows, full=True)
        print()


def cmd_applications(conn: sqlite3.Connection, full: bool = False) -> None:
    """List all applications."""
    rows = conn.execute(
        """
        SELECT application_code, full_name, email, preferred_role,
               score_type, score_value, created_at
        FROM applications
        ORDER BY id DESC
        """
    ).fetchall()
    display = [
        [
            r["application_code"],
            r["full_name"],
            r["email"],
            r["preferred_role"],
            f"{r['score_value']} ({r['score_type']})",
            r["created_at"],
        ]
        for r in rows
    ]
    print_table(
        ["Code", "Name", "Email", "Role", "Score", "Created At (UTC)"],
        display,
        max_col=28,
        full=full,
    )


def cmd_projects(conn: sqlite3.Connection) -> None:
    """List all projects with their parent application code."""
    rows = conn.execute(
        """
        SELECT a.application_code, p.id, p.title, p.tech_stack, p.project_url
        FROM application_projects p
        INNER JOIN applications a ON a.id = p.application_id
        ORDER BY a.id DESC, p.id ASC
        """
    ).fetchall()
    display = [[r["application_code"], r["id"], r["title"], r["tech_stack"], r["project_url"]] for r in rows]
    print_table(["App Code", "Proj ID", "Title", "Tech Stack", "URL"], display, max_col=30)


def cmd_join(conn: sqlite3.Connection) -> None:
    """Show applications JOIN application_projects to demonstrate the foreign key."""
    rows = conn.execute(
        """
        SELECT a.application_code, a.full_name, a.preferred_role, p.title, p.tech_stack
        FROM applications a
        INNER JOIN application_projects p ON a.id = p.application_id
        ORDER BY a.id DESC, p.id ASC
        """
    ).fetchall()
    display = [[r["application_code"], r["full_name"], r["preferred_role"], r["title"], r["tech_stack"]] for r in rows]
    print_table(["App Code", "Applicant", "Role", "Project Title", "Tech Stack"], display, max_col=28)


def cmd_latest(conn: sqlite3.Connection, count: int) -> None:
    """Show the newest N applications with all fields, one record per block."""
    rows = conn.execute("SELECT * FROM applications ORDER BY id DESC LIMIT ?", (count,)).fetchall()
    if not rows:
        print(FRIENDLY_EMPTY_MSG)
        return

    for r in rows:
        print("=" * 64)
        print(f"Application: {r['application_code']}  (row id={r['id']})")
        print("-" * 64)
        for key in r.keys():
            if key in ("id", "application_code"):
                continue
            print(f"  {key:<21}: {r[key]}")
        projs = conn.execute(
            "SELECT title, tech_stack, description, project_url FROM application_projects WHERE application_id = ? ORDER BY id ASC",
            (r["id"],),
        ).fetchall()
        print(f"  projects ({len(projs)})          :")
        for idx, p in enumerate(projs, 1):
            print(f"    {idx}. {p['title']} [{p['tech_stack']}]")
            print(f"       {p['description']}")
            if p["project_url"]:
                print(f"       URL: {p['project_url']}")
    print("=" * 64)


def cmd_count(conn: sqlite3.Connection) -> None:
    """Print total applications, total projects, and breakdown per role."""
    total_apps = conn.execute("SELECT COUNT(*) FROM applications").fetchone()[0]
    total_projs = conn.execute("SELECT COUNT(*) FROM application_projects").fetchone()[0]
    print(f"Total Applications : {total_apps}")
    print(f"Total Projects     : {total_projs}\n")
    per_role = conn.execute(
        """
        SELECT preferred_role, COUNT(*) AS cnt
        FROM applications
        GROUP BY preferred_role
        ORDER BY cnt DESC, preferred_role ASC
        """
    ).fetchall()
    print_table(["Preferred Role", "Applications"], [[r["preferred_role"], r["cnt"]] for r in per_role], full=True)


def is_single_safe_select(query: str) -> bool:
    """Allow strictly ONE read-only SELECT statement (defense-in-depth over mode=ro)."""
    stripped = query.strip()
    if not stripped:
        return False
    # Strip at most one trailing semicolon; reject multiple statements
    if stripped.endswith(";"):
        stripped = stripped[:-1].strip()
    if ";" in stripped:
        return False
    if not re.match(r"^SELECT\b", stripped, flags=re.IGNORECASE):
        return False
    # Reject SQL comments and mutating keywords
    if "--" in stripped or "/*" in stripped:
        return False
    forbidden = r"\b(INSERT|UPDATE|DELETE|DROP|ALTER|CREATE|REPLACE|TRUNCATE|ATTACH|DETACH|PRAGMA|VACUUM)\b"
    if re.search(forbidden, stripped, flags=re.IGNORECASE):
        return False
    return True


def cmd_sql(conn: sqlite3.Connection, query: str) -> None:
    """Run one safe read-only SELECT query."""
    if not is_single_safe_select(query):
        print("Error: Only a single read-only SELECT statement is allowed.")
        sys.exit(1)
    try:
        cur = conn.execute(query)
        rows = cur.fetchall()
        headers = [desc[0] for desc in (cur.description or [])]
        print_table(headers, [list(r) for r in rows], max_col=36)
    except sqlite3.Error as exc:
        print(f"SQL Error: {exc}")
        sys.exit(1)


def cmd_watch() -> None:
    """Refresh the applications table every 2 seconds to watch new submissions live."""
    try:
        while True:
            os.system("cls" if os.name == "nt" else "clear")
            print(f"InternLaunch Live Watch (Ctrl+C to stop) — {time.strftime('%H:%M:%S')}\n")
            if not DB_PATH.is_file():
                print(FRIENDLY_EMPTY_MSG)
            else:
                with connect_readonly() as conn:
                    cmd_applications(conn)
            time.sleep(2)
    except KeyboardInterrupt:
        print("\nStopped watching.")


def print_usage() -> None:
    print(
        """Usage:
  python tools/show_db.py                   Overview (file path, size, table row counts)
  python tools/show_db.py schema            CREATE TABLE DDL, columns, foreign keys
  python tools/show_db.py applications [--full]  List all applications
  python tools/show_db.py projects          List all projects with application code
  python tools/show_db.py join              Applications JOIN projects (FK demo)
  python tools/show_db.py latest [N]        Show newest N applications in full (default 1)
  python tools/show_db.py count             Totals and applications per role
  python tools/show_db.py sql "SELECT ..."  Run one read-only SELECT query
  python tools/show_db.py watch             Live refresh applications every 2 seconds"""
    )


def main() -> None:
    args = sys.argv[1:]
    if not args:
        with connect_readonly() as conn:
            cmd_overview(conn)
        return

    sub = args[0].lower()
    if sub in ("-h", "--help", "help"):
        print_usage()
    elif sub == "watch":
        cmd_watch()
    elif sub == "schema":
        with connect_readonly() as conn:
            cmd_schema(conn)
    elif sub == "applications":
        full = ("--full" in args[1:])
        with connect_readonly() as conn:
            cmd_applications(conn, full=full)
    elif sub == "projects":
        with connect_readonly() as conn:
            cmd_projects(conn)
    elif sub == "join":
        with connect_readonly() as conn:
            cmd_join(conn)
    elif sub == "latest":
        n = 1
        if len(args) > 1:
            try:
                n = max(1, int(args[1]))
            except ValueError:
                print("Error: N must be a positive integer.")
                sys.exit(1)
        with connect_readonly() as conn:
            cmd_latest(conn, n)
    elif sub == "count":
        with connect_readonly() as conn:
            cmd_count(conn)
    elif sub == "sql":
        if len(args) < 2:
            print('Error: Provide a SELECT query, e.g. python tools/show_db.py sql "SELECT COUNT(*) FROM applications"')
            sys.exit(1)
        with connect_readonly() as conn:
            cmd_sql(conn, args[1])
    else:
        print(f"Unknown subcommand: {sub}\n")
        print_usage()
        sys.exit(1)


if __name__ == "__main__":
    main()
