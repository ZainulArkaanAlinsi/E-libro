"""Import buku massal dari Open Library (gratis, tanpa API key)."""

import re
import unicodedata
from datetime import UTC, datetime

import httpx
from sqlalchemy import Connection, func, insert, select

from .db import books

SEARCH_URL = "https://openlibrary.org/search.json"
COVER_URL = "https://covers.openlibrary.org/b/id/{cover_id}-L.jpg"
FIELDS = "key,title,author_name,first_publish_year,number_of_pages_median,cover_i,first_sentence,subject"
DEFAULT_SUBJECTS = [
    "fiction", "science", "history", "fantasy", "romance",
    "biography", "business", "technology", "philosophy", "mystery",
]


def slugify(text: str) -> str:
    """Mirip Str::slug Laravel: huruf kecil, ASCII, dipisah '-'."""
    ascii_text = unicodedata.normalize("NFKD", text).encode("ascii", "ignore").decode()
    slug = re.sub(r"[^a-z0-9]+", "-", ascii_text.lower()).strip("-")
    return slug or "book"


def unique_slug(conn: Connection, title: str) -> str:
    base = slugify(title)
    slug, i = base, 2
    while conn.execute(select(books.c.id).where(books.c.slug == slug)).first():
        slug = f"{base}-{i}"
        i += 1
    return slug


def map_doc(doc: dict, subject: str) -> dict | None:
    """Ubah satu hasil Open Library jadi baris tabel books; None bila datanya kurang."""
    title = (doc.get("title") or "").strip()[:250]
    year = int(doc.get("first_publish_year") or 0)
    cover_id = doc.get("cover_i")

    # Wajib judul, cover, dan tahun dalam rentang kolom YEAR MySQL (1901-2155).
    if len(title) < 3 or not cover_id or not 1901 <= year <= 2155:
        return None

    author = ", ".join((doc.get("author_name") or ["Unknown Author"])[:3])[:250]
    first_sentence = doc.get("first_sentence")
    first_sentence = first_sentence[0] if isinstance(first_sentence, list) and first_sentence else ""
    topics = ", ".join((doc.get("subject") or [])[:5])

    description = first_sentence.strip() or (
        f"A {subject} book by {author}, first published in {year}." + (f" Topics: {topics}." if topics else "")
    )

    return {
        "title": title,
        "author": author,
        "description": description[:990],
        "page_count": max(1, int(doc.get("number_of_pages_median") or 200)),
        "published_year": year,
        "image": COVER_URL.format(cover_id=cover_id),
    }


def fetch_subject(client: httpx.Client, subject: str, limit: int) -> list[dict]:
    response = client.get(SEARCH_URL, params={"subject": subject, "limit": limit, "fields": FIELDS})
    response.raise_for_status()
    return response.json().get("docs", [])


def import_books(conn: Connection, subjects: list[str], limit: int, client: httpx.Client) -> dict:
    """Ambil buku per subject lalu simpan yang belum ada (berdasarkan judul)."""
    limit = max(1, min(100, limit))
    created, skipped, failed_subjects = 0, 0, []
    now = datetime.now(UTC).replace(tzinfo=None)

    for subject in subjects:
        try:
            docs = fetch_subject(client, subject, limit)
        except httpx.HTTPError:
            failed_subjects.append(subject)
            continue

        for doc in docs:
            row = map_doc(doc, subject)
            exists = row and conn.execute(
                select(func.count()).select_from(books).where(books.c.title == row["title"])
            ).scalar()
            if not row or exists:
                skipped += 1
                continue

            conn.execute(insert(books).values(
                **row,
                slug=unique_slug(conn, row["title"]),
                status="available",
                borrow_count="0",
                created_at=now,
                updated_at=now,
            ))
            created += 1

    return {"created": created, "skipped": skipped, "failed_subjects": failed_subjects}
