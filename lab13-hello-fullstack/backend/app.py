from flask import Flask, jsonify
from flask_cors import CORS

app = Flask(__name__)

# Allow the Angular development origin to call this API
CORS(app, origins=["http://localhost:4200"])


@app.route("/")
def home():
    return jsonify({
        "message": "Welcome to the Flask Backend!"
    })


@app.route("/api/hello")
def hello():
    return jsonify({
        "message": "Hello from Flask Backend!",
        "status": "success"
    })


if __name__ == "__main__":
    app.run(host="0.0.0.0", port=5000, debug=True)
