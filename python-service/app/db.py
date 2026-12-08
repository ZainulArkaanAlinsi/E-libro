"""Akses tabel milik Laravel (books, borrows, users) lewat SQLAlchemy Core.

Skema dibuat dan dimigrasi oleh Laravel; service ini hanya mendefinisikan
kolom yang dipakai.
"""

from functools import lru_cache

from sqlalchemy import (
    Column,
    DateTime,
    Engine,
    Integer,
    MetaData,
    String,
    Table,
    Text,
    create_engine,
)

from .config import database_url

metadata = MetaData()

books = Table(
    "books",
    metadata,
    Column("id", Integer, primary_key=True),
    Column("title", String(255), nullable=False, unique=True),
    Column("slug", String(255), nullable=False, unique=True),
    Column("description", Text, nullable=False),
    Column("page_count", Integer, nullable=False),
    Column("author", String(255), nullable=False),
    Column("published_year", Integer, nullable=False),
    Column("image", String(255)),
    Column("borrow_count", String(255), nullable=False, default="0"),
    Column("status", String(20), nullable=False, default="available"),
    Column("created_at", DateTime),
    Column("updated_at", DateTime),
)

users = Table(
    "users",
    metadata,
    Column("id", Integer, primary_key=True),
    Column("name", String(255)),
)

borrows = Table(
    "borrows",
    metadata,
    Column("id", Integer, primary_key=True),
    Column("user_id", Integer, nullable=False),
    Column("book_id", Integer, nullable=False),
    Column("returned_at", DateTime),
    Column("status", String(20), nullable=False, default="pending"),
    Column("created_at", DateTime),
    Column("updated_at", DateTime),
)


@lru_cache
def get_engine() -> Engine:
    return create_engine(database_url(), pool_pre_ping=True)
