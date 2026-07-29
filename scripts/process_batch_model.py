import json
import sys

from sentiment_model_helper import expected_label_from_rating, load_resources, predict_text


LABELS = ["positive", "negative"]


def confusion_matrix_manual(actual_labels, predicted_labels, labels):
    label_index = {label: index for index, label in enumerate(labels)}
    matrix = [[0 for _ in labels] for _ in labels]

    for actual, predicted in zip(actual_labels, predicted_labels):
        if actual not in label_index or predicted not in label_index:
            continue
        matrix[label_index[actual]][label_index[predicted]] += 1

    return matrix


def accuracy_score_manual(actual_labels, predicted_labels):
    if not actual_labels:
        return 0.0

    correct = sum(1 for actual, predicted in zip(actual_labels, predicted_labels) if actual == predicted)

    return correct / len(actual_labels)


def precision_recall_f1_macro(actual_labels, predicted_labels, labels):
    matrix = confusion_matrix_manual(actual_labels, predicted_labels, labels)
    precisions = []
    recalls = []
    f1_scores = []

    for index, _label in enumerate(labels):
        true_positive = matrix[index][index]
        false_positive = sum(matrix[row][index] for row in range(len(labels)) if row != index)
        false_negative = sum(matrix[index][column] for column in range(len(labels)) if column != index)

        precision = true_positive / (true_positive + false_positive) if (true_positive + false_positive) else 0.0
        recall = true_positive / (true_positive + false_negative) if (true_positive + false_negative) else 0.0
        f1 = (2 * precision * recall / (precision + recall)) if (precision + recall) else 0.0

        precisions.append(precision)
        recalls.append(recall)
        f1_scores.append(f1)

    label_count = len(labels) if labels else 1

    return (
        sum(precisions) / label_count,
        sum(recalls) / label_count,
        sum(f1_scores) / label_count,
        matrix,
    )


def main():
    raw = sys.stdin.read().strip()
    if not raw:
        raise RuntimeError("Payload batch kosong.")

    payload = json.loads(raw)
    resources = load_resources(payload)
    processed_reviews = []
    expected_labels = []
    predicted_labels = []

    for review in payload.get("reviews", []):
        prediction = predict_text(review.get("text", ""), resources)
        expected_label = expected_label_from_rating(review.get("rating"))

        processed_reviews.append({
            "id": review["id"],
            "sentiment_label": prediction["label"],
            "confidence_score": prediction["confidence"],
            "cleaned_text": prediction["cleaned_text"],
        })

        if expected_label is not None:
            expected_labels.append(expected_label)
            predicted_labels.append(prediction["label"])

    summary = {
        "positive": sum(1 for review in processed_reviews if review["sentiment_label"] == "positive"),
        "negative": sum(1 for review in processed_reviews if review["sentiment_label"] == "negative"),
    }

    if expected_labels:
        precision, recall, f1, matrix = precision_recall_f1_macro(
            expected_labels,
            predicted_labels,
            LABELS,
        )
        accuracy = accuracy_score_manual(expected_labels, predicted_labels)
    else:
        precision = recall = f1 = accuracy = 0.0
        matrix = [[0, 0], [0, 0]]

    print(json.dumps({
        "driver": "notebook-mnb-local" if resources.get("model") is not None else "lexicon-rule-fallback",
        "summary": summary,
        "summary_notes": (
            "Diproses dari model notebook lokal menggunakan TF-IDF + Multinomial Naive Bayes."
            if resources.get("model") is not None
            else "Diproses dengan fallback kamus sentimen lokal karena model notebook tidak dapat dimuat."
        ),
        "metrics": {
            "accuracy": round(float(accuracy), 4),
            "precision": round(float(precision), 4),
            "recall": round(float(recall), 4),
            "f1": round(float(f1), 4),
            "labels": LABELS,
            "confusion_matrix": matrix,
        },
        "warnings": [resources["model_error"]] if resources.get("model_error") else [],
        "reviews": processed_reviews,
    }, ensure_ascii=False))


if __name__ == "__main__":
    main()
