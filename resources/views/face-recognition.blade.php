<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Face Recognition</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body class="bg-gray-900 text-white min-h-screen flex flex-col items-center justify-center">

    <div class="max-w-4xl w-full p-6 bg-gray-800 rounded-lg shadow-xl">
        <h1 class="text-3xl font-bold mb-6 text-center text-blue-400">Target Secured: AI Face Recognition</h1>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <!-- Camera Section -->
            <div class="flex flex-col items-center">
                <div class="relative w-full aspect-video bg-black rounded-lg overflow-hidden border-2 border-gray-600">
                    <video id="video" autoplay playsinline class="w-full h-full object-cover"></video>
                    <canvas id="canvas" class="hidden"></canvas>
                </div>
                <div class="mt-4 flex gap-4">
                    <button onclick="startCamera()" class="px-4 py-2 bg-green-600 hover:bg-green-700 rounded transition">Start Camera</button>
                    <button onclick="capture()" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 rounded transition">Capture</button>
                </div>
            </div>

            <!-- Controls Section -->
            <div class="flex flex-col gap-6">
                <!-- Register Face -->
                <div class="p-4 bg-gray-700 rounded-lg">
                    <h2 class="text-xl font-semibold mb-3">Register New Face</h2>
                    <input type="text" id="nameInput" placeholder="Enter Name" class="w-full p-2 mb-3 bg-gray-600 rounded border border-gray-500 text-white placeholder-gray-400">
                    <button onclick="registerFace()" class="w-full px-4 py-2 bg-purple-600 hover:bg-purple-700 rounded transition font-bold">Register to Database</button>
                </div>

                <!-- Verify Face -->
                <div class="p-4 bg-gray-700 rounded-lg">
                    <h2 class="text-xl font-semibold mb-3">Verify Identity</h2>
                    <button onclick="verifyFace()" class="w-full px-4 py-2 bg-teal-600 hover:bg-teal-700 rounded transition font-bold">Scan & Verify</button>
                </div>

                <!-- Status Output -->
                <div id="status" class="p-4 bg-gray-900 rounded border border-gray-700 h-32 overflow-y-auto font-mono text-sm text-green-400">
                    [System] Ready...
                </div>
            </div>
        </div>
    </div>

    <script>
        const video = document.getElementById('video');
        const canvas = document.getElementById('canvas');
        const statusDiv = document.getElementById('status');
        let stream = null;

        function log(msg, type = 'info') {
            const color = type === 'error' ? 'text-red-400' : 'text-green-400';
            statusDiv.innerHTML += `<div class="${color}">> ${msg}</div>`;
            statusDiv.scrollTop = statusDiv.scrollHeight;
        }

        async function startCamera() {
            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: true });
                video.srcObject = stream;
                log("Camera started.");
            } catch (err) {
                log("Error accessing camera: " + err.message, 'error');
            }
        }

        function capture() {
            if (!stream) {
                log("Start camera first!", 'error');
                return null;
            }
            const context = canvas.getContext('2d');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            context.drawImage(video, 0, 0, canvas.width, canvas.height);
            return canvas.toDataURL('image/jpeg');
        }

        async function registerFace() {
            const name = document.getElementById('nameInput').value;
            if (!name) {
                log("Please enter a name.", 'error');
                return;
            }

            const image = capture();
            if (!image) return;

            log("Processing registration...");

            try {
                const response = await fetch('/face-recognition/register', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({ name, image })
                });

                const data = await response.json();
                if (data.success) {
                    log(`Success! Registered user: ${name}`);
                    document.getElementById('nameInput').value = '';
                } else {
                    log("Registration failed: " + (data.error || 'Unknown error'), 'error');
                }
            } catch (err) {
                log("Network error: " + err.message, 'error');
            }
        }

        async function verifyFace() {
            const image = capture();
            if (!image) return;

            log("Scanning face...");

            try {
                const response = await fetch('/face-recognition/verify', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({ image })
                });

                const data = await response.json();
                if (data.success) {
                    if (data.match) {
                        log(`MATCH FOUND! Verified User: ${data.user.name} (Dist: ${data.distance.toFixed(4)})`);
                    } else {
                        log("NO MATCH FOUND. Access Denied.", 'error');
                    }
                } else {
                    log("Verification error: " + (data.error || 'Unknown error'), 'error');
                }
            } catch (err) {
                log("Network error: " + err.message, 'error');
            }
        }
    </script>
</body>
</html>
