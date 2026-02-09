$baseUrl = "https://raw.githubusercontent.com/justadudewhohacks/face-api.js/master/weights/"
$modelsDiff = @(
    "ssd_mobilenetv1_model-shard1",
    "ssd_mobilenetv1_model-shard2",
    "ssd_mobilenetv1_model-weights_manifest.json"
)

foreach ($file in $modelsDiff) {
    echo "Downloading $file..."
    Invoke-WebRequest -Uri "$baseUrl$file" -OutFile "public/models/$file"
}
