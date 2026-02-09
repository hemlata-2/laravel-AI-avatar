$baseUrl = "https://raw.githubusercontent.com/justadudewhohacks/face-api.js/master/weights/"
$modelsDiff = @(
    "face_expression_model-shard1",
    "face_expression_model-weights_manifest.json",
    "face_landmark_68_model-shard1",
    "face_landmark_68_model-weights_manifest.json",
    "face_recognition_model-shard1",
    "face_recognition_model-shard2",
    "face_recognition_model-weights_manifest.json",
    "ssd_mobilenet_v1_model-shard1",
    "ssd_mobilenet_v1_model-shard2",
    "ssd_mobilenet_v1_model-weights_manifest.json"
)

foreach ($file in $modelsDiff) {
    echo "Downloading $file..."
    Invoke-WebRequest -Uri "$baseUrl$file" -OutFile "public/models/$file"
}
