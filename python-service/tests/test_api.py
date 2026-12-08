import httpx
from sqlalchemy import select

from app import db, importer


def test_health(client):
    assert client.get("/health").json() == {"status": "ok"}


def test_recommendations_endpoint(client):
    res = client.get("/books/3/recommendations?limit=2")
    assert res.status_code == 200
    items = res.json()["items"]
    assert items[0]["id"] == 4  # Emma, sama-sama Jane Austen
    assert "description" not in items[0]


def test_recommendations_unknown_book_is_404(client):
    assert client.get("/books/999/recommendations").status_code == 404


def test_search_endpoint_validates_query(client):
    assert client.get("/search?q=a").status_code == 422
    assert client.get("/search?q=austen").json()["items"][0]["title"] in {"Emma", "Pride and Prejudice"}


def test_stats(engine):
    from datetime import datetime

    with engine.connect() as conn:
        from app.stats import library_stats

        stats = library_stats(conn, now=datetime(2026, 1, 10))
    assert stats["books"]["total"] == 5
    assert stats["borrows"] == {
        "total": 4, "pending": 1, "borrowed": 2, "returned": 1, "lost": 0, "rejected": 0, "overdue": 1,
    }
    assert stats["popular_books"][0] == {"book_id": 1, "title": "Dune", "borrows": 2}
    assert stats["top_readers"][0]["name"] == "Ani"


def test_import_requires_token(client):
    assert client.post("/import", json={}).status_code == 401
    assert client.post("/import", json={}, headers={"X-Service-Token": "wrong"}).status_code == 401


def test_import_books_maps_and_dedupes(engine):
    docs = [
        {"title": "Dune", "author_name": ["Frank Herbert"], "first_publish_year": 1965, "cover_i": 1},
        {"title": "Neuromancer", "author_name": ["William Gibson"], "first_publish_year": 1984,
         "cover_i": 42, "number_of_pages_median": 271, "first_sentence": ["The sky above the port..."]},
        {"title": "No Cover", "first_publish_year": 2000},
        {"title": "Ancient", "first_publish_year": 1800, "cover_i": 3},
    ]

    def handler(request: httpx.Request) -> httpx.Response:
        if request.url.params["subject"] == "broken":
            return httpx.Response(500)
        return httpx.Response(200, json={"docs": docs})

    client = httpx.Client(transport=httpx.MockTransport(handler))
    with engine.begin() as conn:
        result = importer.import_books(conn, ["fiction", "broken"], 10, client)

    assert result == {"created": 1, "skipped": 3, "failed_subjects": ["broken"]}
    with engine.connect() as conn:
        row = conn.execute(select(db.books).where(db.books.c.title == "Neuromancer")).one()
    assert row.slug == "neuromancer"
    assert row.image == "https://covers.openlibrary.org/b/id/42-L.jpg"
    assert row.page_count == 271
    assert row.status == "available"


def test_slugify_matches_laravel_style():
    assert importer.slugify("Café au Lait: A Story!") == "cafe-au-lait-a-story"
    assert importer.slugify("!!!") == "book"
