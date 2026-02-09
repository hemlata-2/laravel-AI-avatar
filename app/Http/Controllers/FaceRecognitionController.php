<?php

namespace App\Http\Controllers;

use App\Models\FaceEncoding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process as SymfonyProcess;

class FaceRecognitionController extends Controller
{
    public function index()
    {
        return view('face-recognition');
    }

    public function register(Request $request)
    {
        $request->validate([
            'image' => 'required|string', // Base64 image
            'name' => 'required|string',
        ]);

        $image = $this->saveImage($request->image);
        $path = storage_path('app/public/' . $image);

        // Call Python script
        $output = $this->runPythonScript('register', [$path]);
        
        if (!$output['success']) {
            Storage::disk('public')->delete($image);
            return response()->json(['success' => false, 'error' => $output['error'] ?? 'Unknown error'], 400);
        }

        // Store in DB
        FaceEncoding::create([
            'user_id' => auth()->id(),
            'name' => $request->name,
            'encoding' => $output['encoding'], // Casted to array/json in model
        ]);

        // Cleanup image? for now keep it or delete it. Let's delete to save space unless we want a gallery.
        // Storage::disk('public')->delete($image);

        return response()->json(['success' => true]);
    }

    public function verify(Request $request)
    {
        $request->validate([
            'image' => 'required|string',
        ]);

        $image = $this->saveImage($request->image);
        $path = storage_path('app/public/' . $image);

        // Get all known encodings
        $knownFaces = FaceEncoding::all()->map(function ($face) {
            return [
                'id' => $face->id,
                'name' => $face->name,
                'encoding' => $face->encoding,
            ];
        });

        if ($knownFaces->isEmpty()) {
            Storage::disk('public')->delete($image);
            return response()->json(['success' => false, 'error' => 'No registered faces'], 404);
        }

        $output = $this->runPythonScript('verify', [$path, json_encode($knownFaces)]);

        Storage::disk('public')->delete($image); // Clean up verify image

        return response()->json($output);
    }

    private function saveImage($base64Image)
    {
        $image = str_replace('data:image/jpeg;base64,', '', $base64Image);
        $image = str_replace(' ', '+', $image);
        $imageName = 'faces/' . uniqid() . '.jpg';
        Storage::disk('public')->put($imageName, base64_decode($image));
        return $imageName;
    }

    private function runPythonScript($command, $args = [])
    {
        $scriptPath = base_path('python/face_utils.py');
        $pythonExec = 'python'; // Or path to venv python
        
        $processArgs = array_merge([$pythonExec, $scriptPath, $command], $args);
        
        $process = new SymfonyProcess($processArgs);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        return json_decode($process->getOutput(), true);
    }
}
