"""Konfigurasi service dari environment variable."""

import os
from pathlib import Path

BASE_DIR = Path(__file__).resolve().parent.parent
DEFAULT_SQLITE = BASE_DIR.parent / "database" / "database.sqlite"


def database_url() -> str:
    """URL database yang sama dengan Laravel.

    - Lokal: file SQLite milik Laravel (database/database.sqlite).
    - Render: DATABASE_URL Postgres (postgres://...) diubah ke driver psycopg.
    """
    url = os.getenv("DATABASE_URL", "").strip()
    if not url:
        return f"sqlite:///{DEFAULT_SQLITE.as_posix()}"
    if url.startswith("postgres://"):
        url = "postgresql+psycopg://" + url[len("postgres://"):]
    elif url.startswith("postgresql://"):
        url = "postgresql+psycopg://" + url[len("postgresql://"):]
    return url


def service_token() -> str:
    """Token rahasia untuk endpoint yang menulis data (import)."""
    return os.getenv("SERVICE_TOKEN", "")
