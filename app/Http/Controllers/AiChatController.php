<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Services\OpenAIService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;

class AiChatController extends Controller
{
    public function __construct(
        private OpenAIService $openAIService
    ) {}

    /**
     * Create new conversation
     */
    public function createConversation(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:200',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $conversation = Conversation::create([
            'user_id' => Auth::id(),
            'title' => $request->input('title'),
            'status' => 'active',
        ]);

        return response()->json([
            'success' => true,
            'conversation' => $conversation,
        ], 201);
    }

    /**
     * Send message to AI and get response
     */
    public function sendMessage(Request $request, int $conversationId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'message' => 'required|string|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Find conversation (ensure user owns it)
        $conversation = Conversation::where('id', $conversationId)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        try {
            $result = $this->openAIService->generateResponse(
                $conversation,
                $request->input('message')
            );

            return response()->json([
                'success' => true,
                'response' => $result['response'],
                'usage' => $result['usage'],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'AI service temporarily unavailable. Please try again.',
            ], 500);
        }
    }

    /**
     * Get conversation history
     */
    public function getConversation(int $conversationId): JsonResponse
    {
        $conversation = Conversation::with('messages')
            ->where('id', $conversationId)
            ->where('user_id', Auth::id())
            ->firstOrFail();
        return response()->json([
            'success' => true,
            'conversation' => $conversation,
        ]);
    }

}
