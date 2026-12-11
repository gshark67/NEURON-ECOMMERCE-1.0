<?php

namespace App\Http\Controllers;

use App\Services\AiChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiChatController extends Controller
{
    public function __construct(private readonly AiChatService $chatService) {}

    public function index(Request $request): View
    {
        $session = $this->chatService->resolveSession($request);
        $messages = $this->chatService->formatHistory($session);

        return view('store.ai-chat', [
            'sessionToken' => $session->session_token,
            'initialMessages' => $messages,
        ]);
    }

    public function history(Request $request): JsonResponse
    {
        $session = $this->chatService->resolveSession($request);

        return response()->json([
            'session_token' => $session->session_token,
            'messages' => $this->chatService->formatHistory($session),
        ]);
    }

    public function sendMessage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'min:1', 'max:1000'],
        ], [
            'message.required' => 'Tulis pertanyaanmu terlebih dahulu.',
            'message.max' => 'Pesan maksimal 1000 karakter.',
        ]);

        $session = $this->chatService->resolveSession($request);
        $result = $this->chatService->sendMessage($session, $validated['message']);

        return response()->json([
            'session_token' => $session->session_token,
            'user_message' => $result['user_message'],
            'assistant_message' => $result['assistant_message'],
            'degraded' => $result['degraded'],
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $session = $this->chatService->resetSession($request);

        return response()->json([
            'session_token' => $session->session_token,
            'messages' => [],
        ]);
    }
}
