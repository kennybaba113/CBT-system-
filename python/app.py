from flask import Flask, request, jsonify
from flask_cors import CORS
import os
import base64
import cv2
import numpy as np
from deepface import DeepFace
import tempfile

# ------------------ APP SETUP ------------------
app = Flask(__name__)
CORS(app)  # IMPORTANT: Fixes "failed to fetch"

# ------------------ PATH SETTINGS ------------------
# CHANGE THIS PATH TO WHERE STUDENT IMAGES ARE STORED
STUDENT_IMAGE_DIR = r"C:\xampp\htdocs\uniosun-CBT\uploads\students"

# ------------------ UTILS ------------------
def base64_to_image(base64_string):
    """Convert base64 image to OpenCV image"""
    base64_data = base64_string.split(",")[1]
    image_bytes = base64.b64decode(base64_data)
    np_arr = np.frombuffer(image_bytes, np.uint8)
    img = cv2.imdecode(np_arr, cv2.IMREAD_COLOR)
    return img

# ------------------ ROUTE ------------------
@app.route("/verify-face", methods=["POST"])
def verify_face():
    try:
        data = request.get_json()
        if not data:
            return jsonify({"status": "NO_DATA"})

        matric = data.get("matric")
        image_base64 = data.get("image")

        if not matric or not image_base64:
            return jsonify({"status": "MISSING_FIELDS"})

        # Convert matric format: 2023/49152 → 2023_49152
        safe_matric = matric.replace("/", "_")

        stored_image_path = os.path.join(STUDENT_IMAGE_DIR, f"{safe_matric}.jpg")

        if not os.path.exists(stored_image_path):
            return jsonify({"status": "STORED_IMAGE_NOT_FOUND"})

        # Convert webcam image
        webcam_image = base64_to_image(image_base64)

        # Save temp image
        with tempfile.NamedTemporaryFile(suffix=".jpg", delete=False) as tmp:
            temp_path = tmp.name
            cv2.imwrite(temp_path, webcam_image)

        # Face verification
        result = DeepFace.verify(
            img1_path=stored_image_path,
            img2_path=temp_path,
            enforce_detection=True,
            detector_backend="retinaface"
        )

        os.remove(temp_path)

        if result["verified"]:
            return jsonify({"status": "MATCH"})
        else:
            return jsonify({"status": "NO_MATCH"})

    except Exception as e:
        return jsonify({"status": "ERROR", "message": str(e)})

# ------------------ RUN SERVER ------------------
if __name__ == "__main__":
    app.run(host="127.0.0.1", port=5000, debug=True)
