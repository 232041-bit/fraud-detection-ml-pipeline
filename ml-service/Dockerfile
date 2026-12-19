# Python/Flask research inference microservice (internal: reached only by backend-php over the Docker network)
# Build context is the REPOSITORY ROOT (see compose.yaml) because the service also
# reads dataset/stream_demo.csv and docs/novelty_summary.json.
#
# python:3.12-slim: the pinned numpy 2.5 / pandas 3.1 / scikit-learn 1.9.1 wheels need Python >= 3.12,
# and the model bundles were saved with scikit-learn 1.9.1.
FROM python:3.12-slim

LABEL org.opencontainers.image.title="fraud-ml-service" \
      org.opencontainers.image.source="https://github.com/232041-bit/fraud-detection-ml-pipeline" \
      org.opencontainers.image.version="1.0.0"

ENV PYTHONDONTWRITEBYTECODE=1 \
    PYTHONUNBUFFERED=1 \
    FLASK_HOST=0.0.0.0 \
    FLASK_PORT=5000

WORKDIR /app

# Dependencies first so this layer is cached when only source code changes
COPY ml-service/requirements.txt ml-service/requirements.txt
RUN pip install --no-cache-dir -r ml-service/requirements.txt

# Application code, trained model bundles and the small demo data the API serves
COPY ml-service/ ml-service/
COPY dataset/stream_demo.csv dataset/sample_inputs.csv dataset/sample_fraud.csv dataset/
COPY docs/novelty_summary.json docs/model_metrics.json docs/

EXPOSE 5000

HEALTHCHECK --interval=10s --timeout=5s --start-period=60s --retries=10 \
  CMD python -c "import urllib.request; urllib.request.urlopen('http://127.0.0.1:5000/health', timeout=4)"

CMD ["python", "ml-service/app.py"]
