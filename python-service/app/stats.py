"""Statistik perpustakaan untuk dashboard admin."""

from collections import Counter
from datetime import datetime

from sqlalchemy import Connection, select

from .db import books, borrows, users


def library_stats(conn: Connection, now: datetime | None = None, top: int = 5) -> dict:
    now = now or datetime.now()

    book_rows = conn.execute(select(books.c.id, books.c.title, books.c.status, books.c.borrow_count)).all()
    borrow_rows = conn.execute(
        select(borrows.c.book_id, borrows.c.user_id, borrows.c.status, borrows.c.returned_at)
    ).all()

    status_count = Counter(row.status for row in borrow_rows)
    overdue = sum(
        1 for row in borrow_rows
        if row.status == "borrowed" and row.returned_at is not None and row.returned_at < now
    )

    titles = {row.id: row.title for row in book_rows}
    popular = Counter(
        row.book_id for row in borrow_rows if row.status in ("borrowed", "returned", "lost")
    ).most_common(top)

    reader_count = Counter(
        row.user_id for row in borrow_rows if row.status in ("borrowed", "returned", "lost")
    ).most_common(top)
    names = {}
    if reader_count:
        ids = [user_id for user_id, _ in reader_count]
        names = {r.id: r.name for r in conn.execute(select(users.c.id, users.c.name).where(users.c.id.in_(ids)))}

    return {
        "books": {
            "total": len(book_rows),
            "available": sum(1 for r in book_rows if r.status == "available"),
            "unavailable": sum(1 for r in book_rows if r.status != "available"),
        },
        "borrows": {
            "total": len(borrow_rows),
            "pending": status_count.get("pending", 0),
            "borrowed": status_count.get("borrowed", 0),
            "returned": status_count.get("returned", 0),
            "lost": status_count.get("lost", 0),
            "rejected": status_count.get("rejected", 0),
            "overdue": overdue,
        },
        "popular_books": [
            {"book_id": book_id, "title": titles.get(book_id, "-"), "borrows": count}
            for book_id, count in popular
        ],
        "top_readers": [
            {"user_id": user_id, "name": names.get(user_id, "-"), "borrows": count}
            for user_id, count in reader_count
        ],
    }
