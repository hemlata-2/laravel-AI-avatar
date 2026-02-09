import sys
import json
import face_recognition
import numpy as np

# Usage:
# python face_utils.py register <image_path>
# python face_utils.py verify <image_path> <known_encodings_json>

def register(image_path):
    try:
        image = face_recognition.load_image_file(image_path)
        encodings = face_recognition.face_encodings(image)
        
        if len(encodings) == 0:
            print(json.dumps({"success": False, "error": "No face found"}))
            return
            
        if len(encodings) > 1:
             print(json.dumps({"success": False, "error": "Multiple faces found"}))
             return

        # Return the first encoding as a list
        print(json.dumps({
            "success": True, 
            "encoding": encodings[0].tolist()
        }))
    except Exception as e:
        print(json.dumps({"success": False, "error": str(e)}))

def verify(image_path, known_data):
    try:
        # Load unknown image
        unknown_image = face_recognition.load_image_file(image_path)
        unknown_encodings = face_recognition.face_encodings(unknown_image)
        
        if len(unknown_encodings) == 0:
            print(json.dumps({"success": False, "error": "No face found in input image"}))
            return

        unknown_encoding = unknown_encodings[0]
        
        # Parse known data
        # Expecting list of {id: 1, name: "Name", encoding: [...]}
        known_faces = json.loads(known_data)
        
        known_encodings_list = [np.array(face['encoding']) for face in known_faces]
        
        if not known_encodings_list:
             print(json.dumps({"success": False, "error": "No known faces to compare against"}))
             return

        # Compare
        results = face_recognition.compare_faces(known_encodings_list, unknown_encoding)
        face_distances = face_recognition.face_distance(known_encodings_list, unknown_encoding)
        
        best_match_index = np.argmin(face_distances)
        
        if results[best_match_index]:
            match = known_faces[best_match_index]
            print(json.dumps({
                "success": True,
                "match": True,
                "user": {
                    "id": match['id'],
                    "name": match['name']
                },
                "distance": float(face_distances[best_match_index])
            }))
        else:
            print(json.dumps({
                "success": True, 
                "match": False
            }))
            
    except Exception as e:
        print(json.dumps({"success": False, "error": str(e)}))

if __name__ == "__main__":
    if len(sys.argv) < 3:
        print(json.dumps({"success": False, "error": "Invalid arguments"}))
        sys.exit(1)
        
    command = sys.argv[1]
    
    if command == "register":
        register(sys.argv[2])
    elif command == "verify":
        # Known encodings passed as stringified JSON in 3rd arg
        verify(sys.argv[2], sys.argv[3])
