"""Lab 11 graded exercise - Flask microservice (image flask-demo:v2)."""
from flask import Flask, jsonify

app = Flask(__name__)


@app.route('/')
def home():
    return jsonify({
        'status': 'success',
        'message': 'Hello from inside a Docker Container!'
    })


# Task A - research metadata endpoint
@app.route('/info')
def info():
    return jsonify({
        'name': 'Amna Arshad',
        'roll_number': '232041',
        'university': 'Air University',
        'program': 'BSSE',
        'section': 'BSSE Fall 2023 - Semester VII',
        'course': 'DevOps (Fall 2026) - Lab 11',
        'research_project_title': (
            'Drift-Aware and Uncertainty-Aware Bank Account Fraud Detection '
            'with Logistic Regression and Random Forest'
        ),
        'repository': 'https://github.com/232041-bit/fraud-detection-ml-pipeline',
        'image_version': 'v2'
    })


if __name__ == '__main__':
    # host='0.0.0.0' is MANDATORY so the container accepts external traffic
    app.run(host='0.0.0.0', port=5000)
