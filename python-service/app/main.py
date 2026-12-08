"""E-libro Python service (FastAPI).

Endpoint:
- GET  /health                     cek service + database
- GET  /books/{id}/recommendations rekomendasi buku mirip (TF-IDF)
- GET  /search?q=...               pencarian berperingkat
- GET  /stats                      statistik perpustakaan
- POST /import                     import buku dari Open Library (butuh X-Service-Token)
"""

import hmac
from collections.abc import Iterator

import httpx
from fastapi import Depends, FastAPI, Header, HTTPException, Query
from pydantic import BaseModel, Field
from sqlalchemy import Connection, select, text

from . import recommender
from .config import service_token
from .db import books, get_engine
from .importer import DEFAULT_SUBJECTS, import_books
from .stats import library_stats

app = FastAPI(title="E-libro Python Service", version="1.0.0")

BOOK_FIELDS = (books.c.id, books.c.title, books.c.slug, books.c.author, books.c.description,
               books.c.image, books.c.status, books.c.published_year)


def get_conn() -> Iterator[Connection]:
    with get_engine().connect() as conn:
        yield conn


def get_write_conn() -> Iterator[Connection]:
    with get_engine().begin() as conn:
        yield conn


def require_token(x_service_token: str = Header(default="")) -> None:
    expected = service_token()
    if not expected or not hmac.compare_digest(x_service_token, expected):
        raise HTTPException(status_code=401, detail="Invalid service token")


def load_books(conn: Connection) -> list[dict]:
    return [dict(row._mapping) for row in conn.execute(select(*BOOK_FIELDS))]


def public_book(book: dict) -> dict:
    """Field yang dikirim ke klien (tanpa deskripsi panjang)."""
    keys = ("id", "title", "slug", "author", "image", "status", "published_year", "score")
    return {k: book[k] for k in keys if k in book}


@app.get("/health")
def health(conn: Connection = Depends(get_conn)) -> dict:
    conn.execute(text("select 1"))
    return {"status": "ok"}


@app.get("/books/{book_id}/recommendations")
def recommendations(book_id: int, limit: int = Query(6, ge=1, le=20), conn: Connection = Depends(get_conn)) -> dict:
    all_books = load_books(conn)
    if not any(b["id"] == book_id for b in all_books):
        raise HTTPException(status_code=404, detail="Book not found")
    items = recommender.recommend(book_id, all_books, limit)
    return {"book_id": book_id, "items": [public_book(b) for b in items]}


@app.get("/search")
def search(q: str = Query(..., min_length=2, max_length=100), limit: int = Query(20, ge=1, le=50),
           conn: Connection = Depends(get_conn)) -> dict:
    items = recommender.search(q, load_books(conn), limit)
    return {"query": q, "items": [public_book(b) for b in items]}


@app.get("/stats")
def stats(conn: Connection = Depends(get_conn)) -> dict:
    return library_stats(conn)


class ImportRequest(BaseModel):
    subjects: list[str] = Field(default_factory=lambda: list(DEFAULT_SUBJECTS), max_length=20)
    limit: int = Field(30, ge=1, le=100)


@app.post("/import", dependencies=[Depends(require_token)])
def run_import(payload: ImportRequest, conn: Connection = Depends(get_write_conn)) -> dict:
    with httpx.Client(timeout=20, follow_redirects=True) as client:
        return import_books(conn, payload.subjects, payload.limit, client)
