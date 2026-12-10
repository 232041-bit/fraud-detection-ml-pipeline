# Step 1: Use an official lightweight Python base image
FROM python:3.11-slim
# Step 2: Set the working directory inside the container
WORKDIR /app
# Step 3: Copy requirements first to leverage Docker layer caching
COPY requirements.txt .
# Step 4: Install Python dependencies inside the image
RUN pip install --no-cache-dir -r requirements.txt
# Step 5: Copy the rest of the application source code
COPY . .
# Step 6: Document the port the Flask app listens on
EXPOSE 5000
# Step 7: Define the default command when the container starts
CMD ["python", "app.py"]
