<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>AI Avatar Generator</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />

    <!-- Styles / Scripts -->
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                darkMode: 'media',
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['Instrument Sans', 'sans-serif'],
                        },
                        colors: {
                            border: "hsl(var(--border))",
                            input: "hsl(var(--input))",
                            ring: "hsl(var(--ring))",
                            background: "hsl(var(--background))",
                            foreground: "hsl(var(--foreground))",
                            primary: {
                                DEFAULT: "hsl(var(--primary))",
                                foreground: "hsl(var(--primary-foreground))",
                            },
                        }
                    }
                }
            }
        </script>
        <style>
              @layer base {
                :root {
                  --background: 0 0% 100%;
                  --foreground: 222.2 84% 4.9%;
                  --primary: 221.2 83.2% 53.3%;
                  --primary-foreground: 210 40% 98%;
                }
                .dark {
                  --background: 222.2 84% 4.9%;
                  --foreground: 210 40% 98%;
                  --primary: 217.2 91.2% 59.8%;
                  --primary-foreground: 222.2 47.4% 11.2%;
                }
              }
        </style>
    @endif
    
    <style>
        .glass-panel {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        .dark .glass-panel {
            background: rgba(20, 20, 20, 0.7);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .loading-spinner {
            border: 4px solid rgba(255, 255, 255, 0.1);
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border-left-color: #3b82f6;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body class="bg-gray-50 dark:bg-zinc-950 text-gray-900 dark:text-gray-100 min-h-screen flex flex-col items-center justify-center p-4 selection:bg-[#FF2D20] selection:text-white">

    <div class="w-full max-w-5xl">
        <header class="mb-12 text-center">
            <h1 class="text-4xl md:text-5xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-blue-600 to-violet-600 dark:from-blue-400 dark:to-violet-400 mb-4">
                AI Avatar Generator
            </h1>
            <p class="text-lg text-gray-600 dark:text-gray-400 max-w-2xl mx-auto">
                Upload a photo and let our AI transform you into a stunning digital avatar.
            </p>
        </header>

        <main class="grid md:grid-cols-2 gap-8 items-start">
            
            <!-- Upload Section -->
            <div class="glass-panel p-8 rounded-2xl shadow-xl">
                <form id="avatar-form" class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium mb-2 text-gray-700 dark:text-gray-300">Upload Photo</label>
                        <div class="relative group">
                            <input type="file" id="photo" name="photo" accept="image/*" class="hidden" required onchange="previewImage(this)">
                            <div id="drop-zone" class="border-2 border-dashed border-gray-300 dark:border-gray-700 rounded-xl p-8 text-center cursor-pointer hover:border-blue-500 dark:hover:border-blue-400 transition-colors bg-gray-50/50 dark:bg-zinc-900/50" onclick="document.getElementById('photo').click()">
                                <div id="preview-container" class="hidden relative w-full aspect-square max-w-[300px] mx-auto mb-4 overflow-hidden rounded-lg">
                                    <img id="image-preview" src="#" alt="Preview" class="w-full h-full object-cover">
                                    <button type="button" onclick="event.stopPropagation(); clearImage()" class="absolute top-2 right-2 bg-red-500 text-white p-1 rounded-full hover:bg-red-600 transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                    </button>
                                </div>
                                <div id="upload-placeholder" class="py-4">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mx-auto text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Click to upload or drag and drop</p>
                                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">PNG, JPG up to 10MB</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="style" class="block text-sm font-medium mb-2 text-gray-700 dark:text-gray-300">Avatar Style</label>
                        <select id="style" name="style" class="w-full px-4 py-3 rounded-lg bg-gray-50 dark:bg-zinc-900 border border-gray-200 dark:border-gray-700 focus:ring-2 focus:ring-blue-500 focus:border-transparent outline-none transition-all appearance-none cursor-pointer">
                            <option value="3d_render">3D Render (Pixar Style)</option>
                            <option value="cyberpunk">Cyberpunk / Sci-Fi</option>
                            <option value="anime">Anime / Manga</option>
                            <option value="realistic_painting">Realistic Digital Painting</option>
                            <option value="pixel_art">Pixel Art</option>
                        </select>
                    </div>

                    <button type="submit" id="generate-btn" class="w-full py-3.5 px-6 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold shadow-lg shadow-blue-500/30 transition-all transform hover:scale-[1.02] active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed">
                        Generate Avatar
                    </button>
                </form>
            </div>

            <!-- Result Section -->
            <div class="glass-panel p-8 rounded-2xl shadow-xl min-h-[500px] flex flex-col items-center justify-center text-center relative overflow-hidden">
                
                <div id="initial-state" class="absolute inset-0 flex flex-col items-center justify-center p-8">
                    <div class="w-20 h-20 bg-gray-100 dark:bg-zinc-800 rounded-full flex items-center justify-center mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.384-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-medium text-gray-900 dark:text-white mb-2">Ready to Create</h3>
                    <p class="text-gray-500 dark:text-gray-400">Upload your photo and choose a style to get started.</p>
                </div>

                <div id="loading-state" class="hidden absolute inset-0 bg-white/80 dark:bg-zinc-950/80 backdrop-blur-sm z-10 flex-col items-center justify-center">
                    <div class="loading-spinner mb-4"></div>
                    <p class="text-blue-600 dark:text-blue-400 font-medium animate-pulse">Analyzing photo & generating avatar...</p>
                    <p class="text-xs text-gray-500 mt-2">This usually takes about 15-20 seconds</p>
                </div>

                <div id="result-container" class="hidden w-full h-full flex flex-col fade-in">
                    <div class="relative w-full aspect-square rounded-xl overflow-hidden shadow-2xl mb-6 group">
                        <img id="generated-image" src="" alt="AI Avatar" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end justify-center p-6">
                            <a id="download-link" href="#" download="avatar.png" class="bg-white text-black px-4 py-2 rounded-full font-medium hover:bg-gray-100 transition-colors">
                                Download High Res
                            </a>
                        </div>
                    </div>
                    
                    <div class="bg-gray-50 dark:bg-zinc-900 rounded-lg p-4 text-left w-full">
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">AI Description</h4>
                        <p id="ai-description" class="text-sm text-gray-700 dark:text-gray-300 leading-relaxed italic"></p>
                    </div>
                    
                    <button onclick="resetProcess()" class="mt-6 text-sm text-gray-500 hover:text-gray-900 dark:hover:text-white underline decoration-gray-300 decoration-1 underline-offset-4">
                        Create Another
                    </button>
                </div>

                <div id="error-message" class="hidden absolute top-4 left-4 right-4 bg-red-100 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm text-left">
                    <strong class="font-bold">Error!</strong>
                    <span class="block sm:inline" id="error-text">Something went wrong.</span>
                </div>
            </div>
        </main>
        
        <footer class="mt-16 text-center text-sm text-gray-500 dark:text-gray-500">
            <p>&copy; {{ date('Y') }} AI Avatar Generator. Powered by OpenAI.</p>
        </footer>
    </div>

    <script>
        function previewImage(input) {
            const previewContainer = document.getElementById('preview-container');
            const placeholder = document.getElementById('upload-placeholder');
            const imagePreview = document.getElementById('image-preview');
            const dropZone = document.getElementById('drop-zone');

            if (input.files && input.files[0]) {
                const reader = new FileReader();

                reader.onload = function(e) {
                    imagePreview.src = e.target.result;
                    previewContainer.classList.remove('hidden');
                    placeholder.classList.add('hidden');
                    dropZone.classList.add('border-blue-500');
                }

                reader.readAsDataURL(input.files[0]);
            }
        }

        function clearImage() {
            const input = document.getElementById('photo');
            const previewContainer = document.getElementById('preview-container');
            const placeholder = document.getElementById('upload-placeholder');
            const dropZone = document.getElementById('drop-zone');

            input.value = '';
            previewContainer.classList.add('hidden');
            placeholder.classList.remove('hidden');
            dropZone.classList.remove('border-blue-500');
        }

        function resetProcess() {
            document.getElementById('result-container').classList.add('hidden');
            document.getElementById('initial-state').classList.remove('hidden');
            clearImage();
            document.getElementById('avatar-form').reset();
        }

        document.getElementById('avatar-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const generateBtn = document.getElementById('generate-btn');
            const loadingState = document.getElementById('loading-state');
            const resultContainer = document.getElementById('result-container');
            const initialState = document.getElementById('initial-state');
            const errorMessage = document.getElementById('error-message');

            // Reset UI
            errorMessage.classList.add('hidden');
            generateBtn.disabled = true;
            generateBtn.textContent = 'Processing...';
            initialState.classList.add('hidden');
            loadingState.classList.remove('hidden');
            loadingState.classList.add('flex');
            resultContainer.classList.add('hidden');

            try {
                const response = await fetch('{{ route("avatar.generate") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    // Update result
                    document.getElementById('generated-image').src = data.generated_url;
                    document.getElementById('download-link').href = data.generated_url;
                    document.getElementById('ai-description').textContent = data.description;

                    // Show result
                    loadingState.classList.add('hidden');
                    loadingState.classList.remove('flex');
                    resultContainer.classList.remove('hidden');
                } else {
                    throw new Error(data.error || 'Failed to generate avatar');
                }
            } catch (error) {
                console.error(error);
                loadingState.classList.add('hidden');
                loadingState.classList.remove('flex');
                initialState.classList.remove('hidden');
                
                errorMessage.querySelector('#error-text').textContent = error.message;
                errorMessage.classList.remove('hidden');
            } finally {
                generateBtn.disabled = false;
                generateBtn.textContent = 'Generate Avatar';
            }
        });

        // Drag and drop handling
        const dropZone = document.getElementById('drop-zone');
        
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, highlight, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, unhighlight, false);
        });

        function highlight(e) {
            dropZone.classList.add('bg-blue-50', 'dark:bg-blue-900/20', 'border-blue-500');
        }

        function unhighlight(e) {
            dropZone.classList.remove('bg-blue-50', 'dark:bg-blue-900/20', 'border-blue-500');
        }

        dropZone.addEventListener('drop', handleDrop, false);

        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            const fileInput = document.getElementById('photo');
            
            if (files.length) {
                fileInput.files = files;
                previewImage(fileInput);
            }
        }
    </script>
</body>
</html>
