"""Rekomendasi buku berbasis konten dengan TF-IDF + cosine similarity.

Ditulis dengan Python murni (tanpa numpy/scikit-learn) supaya ringan di
server gratis dan mudah dipelajari.
"""

import math
import re
from collections import Counter

# Kata umum yang tidak membantu membedakan buku.
STOPWORDS = {
    "a", "an", "and", "are", "as", "at", "be", "book", "by", "first", "for",
    "from", "has", "in", "is", "it", "its", "of", "on", "or", "published",
    "that", "the", "this", "to", "was", "with", "topics", "yang", "dan", "di",
    "ke", "dari", "untuk", "dengan", "buku",
}

TOKEN_RE = re.compile(r"[a-zA-ZÀ-ɏ]{2,}")


def tokenize(text: str) -> list[str]:
    return [t for t in (m.lower() for m in TOKEN_RE.findall(text or "")) if t not in STOPWORDS]


def book_tokens(book: dict) -> list[str]:
    """Token dari judul, penulis (bobot ganda), dan deskripsi."""
    author = tokenize(book.get("author", ""))
    return tokenize(book.get("title", "")) + author + author + tokenize(book.get("description", ""))


def tfidf_vectors(documents: list[list[str]]) -> list[dict[str, float]]:
    """Ubah daftar token tiap dokumen jadi vektor TF-IDF (dict kata -> bobot), sudah dinormalisasi."""
    n_docs = len(documents)
    doc_freq: Counter[str] = Counter()
    for tokens in documents:
        doc_freq.update(set(tokens))

    vectors = []
    for tokens in documents:
        counts = Counter(tokens)
        total = sum(counts.values()) or 1
        vector = {
            word: (count / total) * (math.log((1 + n_docs) / (1 + doc_freq[word])) + 1)
            for word, count in counts.items()
        }
        norm = math.sqrt(sum(w * w for w in vector.values())) or 1.0
        vectors.append({word: w / norm for word, w in vector.items()})
    return vectors


def cosine(a: dict[str, float], b: dict[str, float]) -> float:
    """Cosine similarity dua vektor yang sudah dinormalisasi."""
    if len(a) > len(b):
        a, b = b, a
    return sum(weight * b.get(word, 0.0) for word, weight in a.items())


def recommend(target_id: int, books: list[dict], limit: int = 6) -> list[dict]:
    """Buku paling mirip dengan buku `target_id`; urut dari skor tertinggi.

    Buku yang sedang dipinjam tetap boleh muncul, tapi buku tersedia didahulukan
    bila skornya sama.
    """
    index = {book["id"]: i for i, book in enumerate(books)}
    if target_id not in index:
        return []

    vectors = tfidf_vectors([book_tokens(b) for b in books])
    target_vec = vectors[index[target_id]]

    scored = []
    for book, vec in zip(books, vectors):
        if book["id"] == target_id:
            continue
        score = cosine(target_vec, vec)
        if score > 0:
            available = 1 if book.get("status") == "available" else 0
            scored.append((round(score, 4), available, book))

    scored.sort(key=lambda item: (item[0], item[1]), reverse=True)
    return [{**book, "score": score} for score, _, book in scored[:limit]]


def search(query: str, books: list[dict], limit: int = 20) -> list[dict]:
    """Pencarian berperingkat: cocok judul/penulis diberi bobot lebih dari deskripsi."""
    terms = tokenize(query)
    if not terms:
        return []

    results = []
    for book in books:
        title = book.get("title", "").lower()
        author = book.get("author", "").lower()
        description = (book.get("description") or "").lower()
        score = 0.0
        for term in terms:
            if term in title:
                score += 3
            if term in author:
                score += 2
            if term in description:
                score += 1
        if query.lower().strip() in title:
            score += 5
        if score > 0:
            results.append((score, book))

    results.sort(key=lambda item: item[0], reverse=True)
    return [{**book, "score": score} for score, book in results[:limit]]
