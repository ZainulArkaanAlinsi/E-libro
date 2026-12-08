"""CLI: python -m app.cli import --limit 30 --subjects fiction,science"""

import argparse

import httpx

from .db import get_engine
from .importer import DEFAULT_SUBJECTS, import_books


def main() -> None:
    parser = argparse.ArgumentParser(description="E-libro Python tools")
    sub = parser.add_subparsers(dest="command", required=True)
    imp = sub.add_parser("import", help="Import books from Open Library")
    imp.add_argument("--subjects", default=",".join(DEFAULT_SUBJECTS))
    imp.add_argument("--limit", type=int, default=30)
    args = parser.parse_args()

    if args.command == "import":
        subjects = [s.strip() for s in args.subjects.split(",") if s.strip()]
        with get_engine().begin() as conn, httpx.Client(timeout=20, follow_redirects=True) as client:
            result = import_books(conn, subjects, args.limit, client)
        print(f"Imported {result['created']} books, skipped {result['skipped']}, "
              f"failed subjects: {result['failed_subjects'] or '-'}")


if __name__ == "__main__":
    main()
