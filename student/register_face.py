import sys
import json
import numpy as np
from deepface import DeepFace

matric = sys.argv[1]
image_path = sys.argv[2]

try:
    embedding = DeepFace.represent(
        img_path=image_path,
        model_name="Facenet512",
        enforce_detection=True
    )

    vector = embedding[0]["embedding"]

    print(json.dumps({
        "status": "SUCCESS",
        "embedding": vector
    }))

except Exception as e:
    print(json.dumps({
        "status": "ERROR",
        "message": str(e)
    }))
