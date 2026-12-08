from datetime import datetime, timedelta

import pytest
from fastapi.testclient import TestClient
from sqlalchemy import insert

from app import db
from app.main import app

BOOKS = [
    {"id": 1, "title": "Dune", "author": "Frank Herbert", "description": "Desert planet spice war epic science fiction"},
    {"id": 2, "title": "Dune Messiah", "author": "Frank Herbert", "description": "Sequel on the desert planet Arrakis spice"},
    {"id": 3, "title": "Pride and Prejudice", "author": "Jane Austen", "description": "Romance and marriage in regency England"},
    {"id": 4, "title": "Emma", "author": "Jane Austen", "description": "Matchmaking romance in a small English village"},
    {"id": 5, "title": "A Brief History of Time", "author": "Stephen Hawking", "description": "Cosmology black holes and time"},
]


@pytest.fixture
def engine(tmp_path, monkeypatch):
    monkeypatch.setenv("DATABASE_URL", f"sqlite:///{(tmp_path / 'test.sqlite').as_posix()}")
    monkeypatch.setenv("SERVICE_TOKEN", "test-token")
    db.get_engine.cache_clear()
    engine = db.get_engine()
    db.metadata.create_all(engine)

    now = datetime(2026, 1, 10)
    with engine.begin() as conn:
        conn.execute(insert(db.users), [{"id": 1, "name": "Ani"}, {"id": 2, "name": "Budi"}])
        conn.execute(insert(db.books), [
            {**b, "slug": f"book-{b['id']}", "page_count": 100, "published_year": 2000,
             "image": None, "borrow_count": "0", "status": "available"}
            for b in BOOKS
        ])
        conn.execute(insert(db.borrows), [
            {"user_id": 1, "book_id": 1, "status": "returned", "returned_at": now - timedelta(days=3)},
            {"user_id": 1, "book_id": 1, "status": "borrowed", "returned_at": now - timedelta(days=1)},
            {"user_id": 2, "book_id": 3, "status": "borrowed", "returned_at": now + timedelta(days=5)},
            {"user_id": 2, "book_id": 4, "status": "pending", "returned_at": now + timedelta(days=7)},
        ])
    yield engine
    db.get_engine.cache_clear()


@pytest.fixture
def client(engine):
    with TestClient(app) as c:
        yield c
