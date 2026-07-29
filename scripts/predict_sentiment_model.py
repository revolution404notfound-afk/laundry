import json
import sys
from sentiment_model_helper import load_resources, predict_text


def main():
    raw = sys.stdin.read().strip()
    if not raw:
        raise RuntimeError("Input prediksi kosong.")

    payload = json.loads(raw)
    resources = load_resources(payload)
    result = predict_text(str(payload["text"]), resources)
    print(json.dumps(result, ensure_ascii=False))


if __name__ == "__main__":
    main()
