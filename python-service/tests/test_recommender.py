from app import recommender
from tests.conftest import BOOKS


def test_tokenize_drops_stopwords_and_short_words():
    assert recommender.tokenize("The Book of a Desert") == ["desert"]


def test_cosine_of_identical_normalized_vectors_is_one():
    vec = recommender.tfidf_vectors([["spice", "desert"], ["romance"]])[0]
    assert abs(recommender.cosine(vec, vec) - 1.0) < 1e-9


def test_recommend_returns_most_similar_first_and_excludes_target():
    result = recommender.recommend(1, BOOKS, limit=3)
    ids = [b["id"] for b in result]
    assert 1 not in ids
    assert ids[0] == 2  # Dune Messiah paling mirip Dune
    assert all(result[i]["score"] >= result[i + 1]["score"] for i in range(len(result) - 1))


def test_recommend_unknown_book_is_empty():
    assert recommender.recommend(999, BOOKS) == []


def test_search_ranks_title_match_above_description_match():
    result = recommender.search("time", BOOKS)
    assert result[0]["id"] == 5


def test_search_with_only_stopwords_returns_nothing():
    assert recommender.search("the of", BOOKS) == []
