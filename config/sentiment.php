<?php

return [
    'python_binary' => env('PYTHON_BIN', 'python'),
    'predict_script' => base_path('scripts/predict_sentiment_model.py'),
    'process_batch_script' => base_path('scripts/process_batch_model.py'),
    'model_path' => base_path('notebook_assets/output/model_mnb_rsud.pkl'),
    'vectorizer_path' => base_path('notebook_assets/output/vectorizer_tfidf_rsud.pkl'),
    'slang_path' => base_path('notebook_assets/slang/combined_slang_words.txt'),
    'stopwords_path' => base_path('notebook_assets/stopwords/combined_stop_words_sentiment.txt'),
    'positive_words_path' => base_path('notebook_assets/lexicon/positive_words_rsud.txt'),
    'negative_words_path' => base_path('notebook_assets/lexicon/negative_words_rsud.txt'),
];
