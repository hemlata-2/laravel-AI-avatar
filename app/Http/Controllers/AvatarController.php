<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use OpenAI\Laravel\Facades\OpenAI;
use Illuminate\Support\Facades\Storage;

class AvatarController extends Controller
{
    public function index()
    {
        return view('avatar');
    }

    public function generate(Request $request)
    {
        $request->validate([
            'photo' => 'required|image|max:10240', // Max 10MB
            'style' => 'nullable|string|in:cartoon,3d_render,anime,pixel_art',
        ]);

        try {
            // 1. Store and Encode Image
            $path = $request->file('photo')->store('avatars', 'public');
            $imageContent = file_get_contents($request->file('photo')->getRealPath());
            $base64Image = base64_encode($imageContent);
            $mimeType = $request->file('photo')->getMimeType();
            $dataUri = "data:{$mimeType};base64,{$base64Image}";

            // 2. Analyze Image with GPT-4o
            $descriptionResponse = OpenAI::chat()->create([
                'model' => 'gpt-4o',
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => [
                            [
                                'type' => 'text',
                                'text' => 'Describe this person in detail, focusing on physical features like hair color/style, eye color, facial hair, accessories (glasses, hat), and facial expression. Do not mention the background. Keep it concise but descriptive.',
                            ],
                            [
                                'type' => 'image_url',
                                'image_url' => [
                                    'url' => $dataUri,
                                ],
                            ],
                        ],
                    ],
                ],
                'max_tokens' => 150,
            ]);

            $description = $descriptionResponse->choices[0]->message->content;
            $style = $request->input('style', '3d_render');
            $prompt = "Create a high-quality {$style} avatar of a person with the following description: {$description}. Ensure the avatar is centered and has a clean, solid color background.";

            // 3. Generate Avatar with DALL-E 3
            $imageResponse = OpenAI::images()->create([
                'model' => 'dall-e-3',
                'prompt' => $prompt,
                'n' => 1,
                'size' => '1024x1024',
                'response_format' => 'url',
            ]);

            $generatedImageUrl = $imageResponse->data[0]->url;

            return response()->json([
                'success' => true,
                'original_url' => Storage::url($path),
                'generated_url' => $generatedImageUrl,
                'description' => $description,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
