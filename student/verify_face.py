import sys
import json
import numpy as np
from deepface import DeepFace

matric = sys.argv[1]
image_path = sys.argv[2]
stored_embedding = json.loads(sys.argv[3])

try:
    new_embedding = DeepFace.represent(
        img_path=image_path,
        model_name="Facenet512",
        enforce_detection=True
    )[0]["embedding"]

    distance = np.linalg.norm(
        np.array(new_embedding) - np.array(stored_embedding)
    )

    matched = distance < 0.75

    print(json.dumps({
        "status": "MATCH" if matched else "NO_MATCH",
        "distance": round(distance, 4)
    }))

except Exception as e:
    print(json.dumps({
        "status": "ERROR",
        "message": str(e)
    }))
