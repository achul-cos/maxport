<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class ConversationController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $items = $this->listItems($request->user());

        if ($request->wantsJson()) {
            return response()->json(['items' => $items]);
        }

        return view('messages.index', ['items' => $items, 'conversation' => null]);
    }

    /** Buyer memilih eksportir untuk memulai percakapan tanpa produk tertentu. */
    public function create(): View
    {
        $exporters = User::where('role', User::ROLE_EXPORTER)->orderBy('name')->paginate(20);

        return view('messages.create', compact('exporters'));
    }

    public function withExporter(Request $request, User $exporter): RedirectResponse
    {
        abort_unless($exporter->isExporter(), 404);

        return $this->open($request->user(), $exporter->id, null);
    }

    public function aboutListing(Request $request, Listing $listing): RedirectResponse
    {
        return $this->open($request->user(), $listing->user_id, $listing->id);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        $this->ensureParticipant($request, $conversation);
        $this->markRead($request, $conversation);

        $messages = $conversation->messages()->latest('id')->limit(200)->get()->reverse()
            ->map->toChatArray()->values();

        return view('messages.index', [
            'items' => $this->listItems($request->user()),
            'conversation' => $conversation->load(['listing']),
            'partner' => $conversation->partnerOf($request->user()),
            'messages' => $messages,
        ]);
    }

    /** Menyusul pesan yang terlewat saat WebSocket terputus, sekaligus menandai dibaca. */
    public function updates(Request $request, Conversation $conversation): JsonResponse
    {
        $this->ensureParticipant($request, $conversation);
        $this->markRead($request, $conversation);

        $messages = $conversation->messages()
            ->where('id', '>', $request->integer('after'))
            ->orderBy('id')->limit(200)->get()
            ->map->toChatArray();

        return response()->json(['messages' => $messages]);
    }

    public function send(Request $request, Conversation $conversation): JsonResponse
    {
        $this->ensureParticipant($request, $conversation);

        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $message = $conversation->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => $data['body'],
        ]);
        $conversation->update(['last_message_at' => $message->created_at]);

        // Pesan sudah tersimpan; server WebSocket yang mati tidak boleh menggagalkannya.
        try {
            broadcast(new MessageSent($message))->toOthers();
        } catch (Throwable $e) {
            report($e);
        }

        return response()->json(['message' => $message->toChatArray()], 201);
    }

    /** Daftar percakapan di panel kiri, urut dari pesan terbaru. */
    private function listItems(User $me): array
    {
        return Conversation::for($me)
            ->with(['buyer', 'exporter', 'listing', 'latestMessage'])
            ->withCount(['messages as unread_count' => fn ($q) => $q->whereNull('read_at')->where('sender_id', '!=', $me->id)])
            // Ruang yang belum berisi pesan tidak muncul di kotak masuk eksportir.
            ->when($me->isExporter(), fn ($q) => $q->whereNotNull('last_message_at'))
            ->orderByRaw('COALESCE(last_message_at, created_at) DESC')
            ->limit(100)
            ->get()
            ->map(function (Conversation $conversation) use ($me) {
                $partner = $conversation->partnerOf($me);

                return [
                    'id' => $conversation->id,
                    'name' => $partner->name,
                    'initials' => $this->initials($partner->name),
                    'product' => $conversation->listing?->name,
                    'preview' => $conversation->latestMessage?->body ?? '',
                    'time' => ($conversation->last_message_at ?? $conversation->created_at)->toIso8601String(),
                    'unread' => (int) $conversation->unread_count,
                    'url' => route('messages.show', $conversation),
                ];
            })
            ->all();
    }

    private function initials(string $name): string
    {
        return collect(preg_split('/\s+/', trim($name)))->filter()->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: '?';
    }

    /** Satu ruang per pasangan buyer-eksportir; produk yang dibahas menjadi konteks terbarunya. */
    private function open(User $buyer, int $exporterId, ?int $listingId): RedirectResponse
    {
        $pair = ['buyer_id' => $buyer->id, 'exporter_id' => $exporterId];

        $conversation = Conversation::where($pair)->first() ?? Conversation::createOrFirst($pair);

        if ($listingId !== null && (int) $conversation->listing_id !== $listingId) {
            $conversation->update(['listing_id' => $listingId]);
        }

        return redirect()->route('messages.show', $conversation);
    }

    private function markRead(Request $request, Conversation $conversation): void
    {
        $conversation->messages()
            ->whereNull('read_at')
            ->where('sender_id', '!=', $request->user()->id)
            ->update(['read_at' => now()]);
    }

    private function ensureParticipant(Request $request, Conversation $conversation): void
    {
        abort_unless($conversation->hasParticipant($request->user()), 403);
    }
}
