import sys
import cv2
import face_recognition
import numpy as np
import os

# Get matric folder from PHP
if len(sys.argv) < 2:
    print("DENY")
    sys.exit(1)

matric_folder = sys.argv[1]  # e.g., 2023_49155
registered_img_path = f"../uploads/students/{matric_folder}.jpg"

# Check if registered image exists
if not os.path.exists(registered_img_path):
    print("DENY")
    sys.exit(1)

# Load registered face
registered_image = face_recognition.load_image_file(registered_img_path)
registered_encodings = face_recognition.face_encodings(registered_image)

if len(registered_encodings) == 0:
    print("DENY")
    sys.exit(1)

registered_encoding = registered_encodings[0]

# Open webcam
video_capture = cv2.VideoCapture(0)

verification_result = "DENY"
process_text = "Position your face..."

while True:
    ret, frame = video_capture.read()
    if not ret:
        process_text = "No camera feed"
        cv2.putText(frame, process_text, (10,30), cv2.FONT_HERSHEY_SIMPLEX, 0.8, (0,0,255),2)
        cv2.imshow('Face Verification', frame)
        if cv2.waitKey(1) & 0xFF == ord('q'):
            break
        continue

    small_frame = cv2.resize(frame, (0,0), fx=0.25, fy=0.25)
    rgb_small_frame = cv2.cvtColor(small_frame, cv2.COLOR_BGR2RGB)

    face_locations = face_recognition.face_locations(rgb_small_frame)
    face_encodings = face_recognition.face_encodings(rgb_small_frame, face_locations)

    guidance_text = "Position your face"

    if len(face_encodings) == 0:
        guidance_text = "No face detected"
    elif len(face_encodings) > 1:
        guidance_text = "Only one face allowed"
    else:
        # Compare faces
        match = face_recognition.compare_faces([registered_encoding], face_encodings[0], tolerance=0.5)
        distance = face_recognition.face_distance([registered_encoding], face_encodings[0])[0]

        # AI-style guidance based on face size / distance
        top, right, bottom, left = face_locations[0]
        face_height = bottom - top
        face_width = right - left

        frame_height, frame_width, _ = frame.shape
        face_center_x = (left + right) / 2
        face_center_y = (top + bottom) / 2

        # Basic guidance
        if face_height < frame_height * 0.25:
            guidance_text = "Move closer"
        elif face_height > frame_height * 0.5:
            guidance_text = "Move back"
        elif abs(face_center_x - frame_width/2) > frame_width * 0.1:
            guidance_text = "Center your face horizontally"
        else:
            guidance_text = f"Verifying... Distance: {distance:.2f}"
            if match[0]:
                verification_result = "ALLOW"
                guidance_text = "Match found ✅"
            else:
                verification_result = "DENY"
                guidance_text = "Face does not match ❌"

    # Display guidance
    for (top, right, bottom, left) in face_locations:
        cv2.rectangle(frame, (left*4, top*4), (right*4, bottom*4), (0,255,0), 2)
    cv2.putText(frame, guidance_text, (10,30), cv2.FONT_HERSHEY_SIMPLEX, 0.8, (0,255,255),2)

    cv2.imshow('Face Verification', frame)

    # Stop if verified or 'q' pressed
    if verification_result == "ALLOW":
        cv2.waitKey(1000)
        break
    if cv2.waitKey(1) & 0xFF == ord('q'):
        verification_result = "DENY"
        break

video_capture.release()
cv2.destroyAllWindows()

print(verification_result)
