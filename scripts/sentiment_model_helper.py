import json
import pickle
import re
from pathlib import Path


NEGATION_WORDS = {
    "tidak",
    "bukan",
    "kurang",
    "belum",
    "jangan",
    "tak",
    "enggak",
    "nggak",
}


def load_pickle(path_str):
    path = Path(path_str)
    if not path.exists():
        raise FileNotFoundError(f"File model tidak ditemukan: {path}")
    with open(path, "rb") as handle:
        return pickle.load(handle)


def load_slang_dict(path_str):
    path = Path(path_str)
    if not path.exists():
        return {}
    with open(path, "r", encoding="utf-8") as handle:
        return json.load(handle)


def load_stopwords(path_str):
    path = Path(path_str)
    if not path.exists():
        return set()
    with open(path, "r", encoding="utf-8") as handle:
        return set(handle.read().splitlines()) - NEGATION_WORDS


def load_word_list(path_str):
    path = Path(path_str)
    if not path.exists():
        return set()
    with open(path, "r", encoding="utf-8") as handle:
        return {line.strip().lower() for line in handle if line.strip()}


def clean_text(text):
    text = text.lower()
    text = re.sub(r"http\S+|www\S+", " ", text)
    text = re.sub(r"[^a-zA-Z\s]", " ", text)
    text = re.sub(r"\s+", " ", text).strip()
    return text


def normalize_slang(text, slang_dict):
    return " ".join(slang_dict.get(word, word) for word in text.split())


def remove_stopwords(text, stopwords):
    return " ".join(word for word in text.split() if word not in stopwords)


def preprocess(text, slang_dict, stopwords):
    text = clean_text(text)
    text = normalize_slang(text, slang_dict)
    text = remove_stopwords(text, stopwords)
    return text


def rule_based_sentiment(text, positive_words, negative_words):
    words = text.split()

    for index in range(len(words) - 1):
        if words[index] in NEGATION_WORDS and words[index + 1] in positive_words:
            return "negative"

    for index in range(len(words) - 1):
        if words[index] in NEGATION_WORDS and words[index + 1] in negative_words:
            return "positive"

    positive_hits = sum(1 for word in words if word in positive_words)
    negative_hits = sum(1 for word in words if word in negative_words)

    if negative_hits > positive_hits:
        return "negative"
    if positive_hits > negative_hits:
        return "positive"

    return None


def expected_label_from_rating(rating):
    if rating is None:
        return None
    try:
        rating_value = float(rating)
    except (TypeError, ValueError):
        return None

    if rating_value >= 4:
        return "positive"
    return "negative"


def normalize_binary_label(label):
    normalized = str(label or "").strip().lower()
    if normalized in {"positive", "positif"}:
        return "positive"
    return "negative"


def load_resources(payload):
    model_error = None

    try:
        model = load_pickle(payload["model_path"])
        vectorizer = load_pickle(payload["vectorizer_path"])
    except Exception as exc:
        model = None
        vectorizer = None
        model_error = str(exc)

    return {
        "model": model,
        "vectorizer": vectorizer,
        "slang_dict": load_slang_dict(payload["slang_path"]),
        "stopwords": load_stopwords(payload["stopwords_path"]),
        "positive_words": load_word_list(payload["positive_words_path"]),
        "negative_words": load_word_list(payload["negative_words_path"]),
        "model_error": model_error,
    }


def predict_text(text, resources):
    cleaned_text = preprocess(str(text), resources["slang_dict"], resources["stopwords"])
    rule_prediction = rule_based_sentiment(cleaned_text, resources["positive_words"], resources["negative_words"])

    probabilities = {}
    model_prediction = None

    if resources["model"] is not None and resources["vectorizer"] is not None:
        vector = resources["vectorizer"].transform([cleaned_text])
        model = resources["model"]
        model_prediction = normalize_binary_label(model.predict(vector)[0])

        if hasattr(model, "predict_proba"):
            probability_values = model.predict_proba(vector)[0]
            probabilities = {
                str(model.classes_[index]): float(probability_values[index])
                for index in range(len(model.classes_))
            }

        confidence = probabilities.get(model_prediction, max(probabilities.values(), default=1.0))

        if rule_prediction is not None:
            final_prediction = rule_prediction
        else:
            final_prediction = normalize_binary_label(model_prediction)

        if rule_prediction is not None and rule_prediction != model_prediction:
            explanation = (
                f"Prediksi memakai model notebook lokal dan aturan negasi domain RSUD. "
                f"Model membaca {model_prediction}, tetapi aturan domain memilih {rule_prediction}."
            )
        elif rule_prediction is not None:
            explanation = "Prediksi memakai aturan negasi dan kamus sentimen domain RSUD yang selaras dengan notebook."
        else:
            explanation = "Prediksi berasal dari model TF-IDF + Multinomial Naive Bayes hasil notebook lokal."
        driver = "notebook-mnb-local"
    else:
        if rule_prediction is not None:
            final_prediction = rule_prediction
            confidence = 0.7
        elif cleaned_text.strip():
            final_prediction = "negative"
            confidence = 0.5
        else:
            final_prediction = "negative"
            confidence = 0.0

        explanation = (
            "Model notebook lokal tidak dapat dimuat, sehingga sistem memakai fallback "
            "rule-based dari kamus sentimen domain RSUD."
        )
        driver = "lexicon-rule-fallback"

    return {
        "label": final_prediction,
        "confidence": confidence,
        "driver": driver,
        "explanation": explanation,
        "cleaned_text": cleaned_text,
        "model_prediction": model_prediction,
        "probabilities": probabilities,
    }
