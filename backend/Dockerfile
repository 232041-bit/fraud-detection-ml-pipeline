# Flask + scikit-learn fraud-detection API (Lab 13)
# Build context is the REPOSITORY ROOT (see compose.yaml) because the API also
# reads data/stream_demo.csv and docs/novelty_summary.json.
#
# python:3.12-slim (not 3.11): the pinned numpy 2.5 / pandas 3.1 / scikit-learn 1.9.1
# wheels need Python >= 3.12, and the model bundles were saved with scikit-learn 1.9.1.
FROM python:3.12-slim

ENV PYTHONDONTWRITEBYTECODE=1 \
    PYTHONUNBUFFERED=1 \
    FLASK_HOST=0.0.0.0 \
    FLASK_PORT=5000

WORKDIR /app

# Dependencies first so this layer is cached when only source code changes
COPY backend/requirements.txt backend/requirements.txt
RUN pip install --no-cache-dir -r backend/requirements.txt

# Application code, trained model bundles and the small demo data the API serves
COPY backend/ backend/
COPY data/stream_demo.csv data/sample_inputs.csv data/sample_fraud.csv data/
COPY docs/novelty_summary.json docs/model_metrics.json docs/

EXPOSE 5000

HEALTHCHECK --interval=10s --timeout=5s --start-period=40s --retries=5 \
  CMD python -c "import urllib.request; urllib.request.urlopen('http://127.0.0.1:5000/health', timeout=4)"

CMD ["python", "backend/app.py"]
