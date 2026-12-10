from flask import Flask, jsonify

app = Flask(__name__)


@app.route('/')
def home():
    return jsonify({
        'status': 'success',
        'message': 'Hello from inside a Docker Container!'
    })


if __name__ == '__main__':
    # host='0.0.0.0' is MANDATORY so the container accepts external traffic
    app.run(host='0.0.0.0', port=5000)
