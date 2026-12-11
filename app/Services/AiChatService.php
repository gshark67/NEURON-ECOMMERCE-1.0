<?php

namespace App\Services;

use App\Models\AiChatMessage;
use App\Models\AiChatSession;
use App\Models\AiProductCatalog;
use App\Models\Coupon;
use App\Models\StoreSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class AiChatService
{
    private const SESSION_KEY = 'ai_chat_session_token';

    public function resolveSession(Request $request): AiChatSession
    {
        $token = (string) $request->session()->get(self::SESSION_KEY, '');
        $userId = Auth::id();

        $session = null;
        if ($token !== '') {
            $session = AiChatSession::query()->where('session_token', $token)->first();
        }

        if (! $session && $userId !== null) {
            $session = AiChatSession::query()
                ->where('user_id', $userId)
                ->latest('last_message_at')
                ->latest('id')
                ->first();
        }

        if (! $session) {
            $session = AiChatSession::query()->create([
                'session_token' => (string) Str::uuid(),
                'user_id' => $userId,
                'guest_token' => $request->session()->getId(),
                'last_message_at' => now(),
            ]);
        } elseif ($userId !== null && $session->user_id === null) {
            $session->update(['user_id' => $userId]);
        }

        $request->session()->put(self::SESSION_KEY, $session->session_token);

        return $session;
    }

    public function resetSession(Request $request): AiChatSession
    {
        $session = AiChatSession::query()->create([
            'session_token' => (string) Str::uuid(),
            'user_id' => Auth::id(),
            'guest_token' => $request->session()->getId(),
            'last_message_at' => now(),
        ]);

        $request->session()->put(self::SESSION_KEY, $session->session_token);

        return $session;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function formatHistory(AiChatSession $session): array
    {
        return $session->messages()
            ->get()
            ->map(fn (AiChatMessage $msg): array => $this->formatMessage($msg))
            ->values()
            ->all();
    }

    /**
     * @return array{user_message: array<string, mixed>, assistant_message: array<string, mixed>, degraded: bool}
     */
    public function sendMessage(AiChatSession $session, string $content): array
    {
        $cleanContent = trim($content);

        $priorHistory = $session->messages()
            ->latest('id')
            ->limit(10)
            ->get()
            ->reverse()
            ->map(fn (AiChatMessage $msg): array => [
                'role' => $msg->role,
                'content' => $msg->content,
            ])
            ->values()
            ->all();

        $userMessage = $session->messages()->create([
            'role' => 'user',
            'content' => $cleanContent,
        ]);

        if (! $session->title) {
            $session->title = Str::limit($cleanContent, 80);
        }

        $degraded = false;
        $replyText = '';
        $products = [];
        $modelName = (string) config('services.groq_ai.model', 'llama-3.3-70b-versatile');
        $latencyMs = null;

        try {
            $backendUrl = rtrim((string) config('services.groq_ai.backend_url', 'http://127.0.0.1:8001'), '/');
            $timeout = max(5, (int) config('services.groq_ai.timeout', 30));

            $payload = [
                'message' => $cleanContent,
                'history' => $priorHistory,
            ];

            if (config('database.default') === 'sqlite') {
                $payload['snapshot'] = $this->buildCatalogSnapshot();
            }

            $response = Http::connectTimeout(3)
                ->timeout($timeout)
                ->acceptJson()
                ->post("{$backendUrl}/chat", $payload);

            if ($response->successful()) {
                $data = $response->json();
                $replyText = trim((string) ($data['reply'] ?? ''));
                $products = $this->sanitizeRecommendedProducts($data['products'] ?? []);
                $modelName = (string) ($data['model'] ?? $modelName);
                $latencyMs = isset($data['latency_ms']) ? (int) $data['latency_ms'] : null;
            } else {
                $degraded = true;
                Log::warning('Python Groq backend returned error response', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }
        } catch (Throwable $exception) {
            $degraded = true;
            Log::warning('Python Groq backend unavailable', [
                'message' => $exception->getMessage(),
            ]);
        }

        if ($degraded || $replyText === '') {
            $degraded = true;
            $fallback = $this->localCatalogFallback($cleanContent);
            $replyText = $fallback['reply'];
            $products = $fallback['products'];
            $modelName = 'catalog-fallback';
        }

        $assistantMessage = $session->messages()->create([
            'role' => 'assistant',
            'content' => $replyText,
            'recommended_products' => $products,
            'model' => $modelName,
            'latency_ms' => $latencyMs,
        ]);

        $session->last_message_at = now();
        $session->save();

        return [
            'user_message' => $this->formatMessage($userMessage),
            'assistant_message' => $this->formatMessage($assistantMessage),
            'degraded' => $degraded,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatMessage(AiChatMessage $message): array
    {
        return [
            'id' => $message->id,
            'role' => $message->role,
            'content' => $message->content,
            'products' => $message->recommended_products ?? [],
            'model' => $message->model,
            'created_at' => $message->created_at?->format('H:i'),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sanitizeRecommendedProducts(mixed $rawProducts): array
    {
        if (! is_array($rawProducts) || $rawProducts === []) {
            return [];
        }

        $ids = [];
        foreach ($rawProducts as $item) {
            if (is_array($item) && isset($item['id'])) {
                $ids[] = (int) $item['id'];
            }
        }

        if ($ids === []) {
            return [];
        }

        $catalogById = AiProductCatalog::query()
            ->active()
            ->whereIn('product_id', $ids)
            ->get()
            ->keyBy('product_id');

        $cards = [];
        foreach ($ids as $id) {
            if ($catalogById->has($id)) {
                $cards[] = $catalogById->get($id)->toChatCard();
            }
        }

        return array_slice($cards, 0, 4);
    }

    /**
     * @return array{reply: string, products: array<int, array<string, mixed>>}
     */
    private function localCatalogFallback(string $query): array
    {
        $terms = collect(preg_split('/\s+/', Str::lower($query)) ?: [])
            ->map(fn (string $t): string => trim($t, '.,?!:;()[]'))
            ->filter(fn (string $t): bool => mb_strlen($t) >= 2)
            ->values();

        $dbQuery = AiProductCatalog::query()->active();
        if ($terms->isNotEmpty()) {
            $dbQuery->where(function ($q) use ($terms): void {
                foreach ($terms as $term) {
                    $q->orWhere('search_blob', 'like', "%{$term}%");
                }
            });
        }

        $matches = $dbQuery
            ->orderByDesc('is_available')
            ->orderByDesc('is_featured')
            ->orderByDesc('sold_count')
            ->limit(4)
            ->get();

        if ($matches->isEmpty()) {
            $matches = AiProductCatalog::query()
                ->active()
                ->orderByDesc('is_available')
                ->orderByDesc('is_featured')
                ->limit(3)
                ->get();
        }

        $cards = $matches->map(fn (AiProductCatalog $item): array => $item->toChatCard())->values()->all();

        $reply = $cards !== []
            ? 'Backend Python Groq AI sedang tidak terhubung saat ini, jadi saya tampilkan produk yang paling relevan langsung dari katalog NEURON SHOP:'
            : 'Backend Python Groq AI sedang tidak terhubung dan belum ada produk yang cocok di katalog. Jalankan layanan Python AI (`ai_backend/start.sh`) lalu coba lagi.';

        return [
            'reply' => $reply,
            'products' => $cards,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildCatalogSnapshot(): array
    {
        return [
            'catalog' => AiProductCatalog::query()->active()->get()->toArray(),
            'coupons' => Coupon::query()
                ->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->get(['code', 'type', 'value', 'min_order'])
                ->toArray(),
            'store_settings' => StoreSetting::allMap(),
        ];
    }
}
