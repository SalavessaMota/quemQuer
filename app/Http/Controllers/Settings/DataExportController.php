<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Interest;
use App\Models\Item;
use App\Models\ItemPhoto;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DataExportController extends Controller
{
    /**
     * Download everything the platform holds about the signed-in user.
     */
    public function __invoke(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = [
            'exportado_em' => now()->toIso8601String(),
            'conta' => [
                'nome' => $user->name,
                'email' => $user->email,
                'telefone' => $user->phone,
                'email_confirmado_em' => $user->email_verified_at?->toIso8601String(),
                'conta_criada_em' => $user->created_at?->toIso8601String(),
                'termos_aceites_em' => $user->terms_accepted_at?->toIso8601String(),
                'versao_dos_termos' => $user->terms_version,
            ],
            'doacoes' => $user->items()->with('photos')->latest()->get()
                ->map(fn (Item $item): array => [
                    'titulo' => $item->title,
                    'descricao' => $item->description,
                    'categoria' => $item->category->label(),
                    'estado_do_item' => $item->condition->label(),
                    'distrito' => $item->district->label(),
                    'localidade' => $item->locality,
                    'estado' => $item->status->label(),
                    'publicada_em' => $item->created_at->toIso8601String(),
                    'fotos' => $item->photos->map(fn (ItemPhoto $photo): string => $photo->url)->all(),
                ])->all(),
            'pedidos_enviados' => $user->interests()->with('item')->latest()->get()
                ->map(fn (Interest $interest): array => [
                    'doacao' => $interest->item->title,
                    'mensagem' => $interest->message,
                    'estado' => $interest->status->label(),
                    'enviado_em' => $interest->created_at->toIso8601String(),
                    'respondido_em' => $interest->responded_at?->toIso8601String(),
                ])->all(),
            // Other people's contact details are theirs, so only their first name is included.
            'pedidos_recebidos' => Interest::query()->receivedBy($user)->with(['item', 'user'])->latest()->get()
                ->map(fn (Interest $interest): array => [
                    'doacao' => $interest->item->title,
                    'de' => $interest->user->firstName(),
                    'mensagem' => $interest->message,
                    'estado' => $interest->status->label(),
                    'recebido_em' => $interest->created_at->toIso8601String(),
                    'respondido_em' => $interest->responded_at?->toIso8601String(),
                ])->all(),
            'sessoes' => DB::table('sessions')->where('user_id', $user->id)->orderByDesc('last_activity')->get()
                ->map(fn (object $session): array => [
                    'endereco_ip' => $session->ip_address,
                    'navegador' => $session->user_agent,
                    'ultima_atividade' => Carbon::createFromTimestamp($session->last_activity)->toIso8601String(),
                ])->all(),
        ];

        return response()->json(
            $data,
            headers: [
                'Content-Disposition' => 'attachment; filename="quem-quer-os-meus-dados.json"',
                'Cache-Control' => 'no-store, private',
            ],
            options: JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
    }
}
