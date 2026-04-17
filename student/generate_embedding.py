import sys
import json
from deepface import DeepFace
import os

# -----------------------------
# SUPPRESS WARNINGS / LOGS
# -----------------------------
os.environ['TF_CPP_MIN_LOG_LEVEL'] = '3'

# -----------------------------
# ARGUMENT CHECK
# -----------------------------
if len(sys.argv) < 2:
    print(json.dumps({"status": "ERROR", "message": "Missing image path"}))
    sys.exit(0)

image_path = sys.argv[1]

if not os.path.exists(image_path):
    print(json.dumps({"status": "ERROR", "message": f"Image not found: {image_path}"}))
    sys.exit(0)

# -----------------------------
# GENERATE EMBEDDING
# -----------------------------
try:
    embedding = DeepFace.represent(
        img_path=image_path,
        model_name="Facenet512",
        enforce_detection=False,
        detector_backend="opencv"
    )[0]["embedding"]

    print(json.dumps({
        "status": "SUCCESS",
        "embedding": embedding
    }))

except Exception as e:
    print(json.dumps({
        "status": "ERROR",
        "message": str(e)
    }))
