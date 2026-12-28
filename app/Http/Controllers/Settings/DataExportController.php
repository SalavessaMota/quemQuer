<?php

namespace App\Http\Controllers\Settings;

use App\Enums\MessageKind;
use App\Enums\RatingOutcome;
use App\Http\Controllers\Controller;
use App\Http\Controllers\InterestController;
use App\Models\Interest;
use App\Models\Item;
use App\Models\ItemPhoto;
use App\Models\Message;
use App\Models\Rating;
use App\Models\Report;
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
                'avisos_por_email' => $user->email_notifications,
                'email_confirmado_em' => $user->email_verified_at?->toIso8601String(),
                'conta_criada_em' => $user->created_at?->toIso8601String(),
                'termos_aceites_em' => $user->terms_accepted_at?->toIso8601String(),
                'versao_dos_termos' => $user->terms_version,
                'conta_suspensa_em' => $user->suspended_at?->toIso8601String(),
                'motivo_da_suspensao' => $user->suspension_reason,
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
                    'revisao' => $item->review_status->label(),
                    'motivo_da_remocao' => $item->removal_reason,
                    'publicada_em' => $item->created_at->toIso8601String(),
                    'fotos' => $item->photos->map(fn (ItemPhoto $photo): string => $photo->url)->all(),
                ])->all(),
            // Same rule as the requests page: nothing of a donation the user can no longer see.
            'pedidos_enviados' => $user->interests()->with('item.user')->latest()->get()
                ->map(fn (Interest $interest): array => [
                    'doacao' => InterestController::isMaskedFor($interest) ? 'Doação indisponível' : $interest->item->title,
                    'mensagem' => $interest->message,
                    'estado' => $interest->status->label(),
                    'enviado_em' => $interest->created_at->toIso8601String(),
                    'respondido_em' => $interest->responded_at?->toIso8601String(),
                ])->all(),
            // Other people's contact details are theirs, so only their first name is included.
            'pedidos_recebidos' => Interest::query()->receivedBy($user)->whereRelation('user', 'suspended_at', null)
                ->with(['item', 'user'])->latest()->get()
                ->map(fn (Interest $interest): array => [
                    'doacao' => $interest->item->title,
                    'de' => $interest->user->firstName(),
                    'mensagem' => $interest->message,
                    'estado' => $interest->status->label(),
                    'recebido_em' => $interest->created_at->toIso8601String(),
                    'respondido_em' => $interest->responded_at?->toIso8601String(),
                ])->all(),
            // Only what the user wrote: the other side of a conversation belongs to the other person.
            'mensagens_enviadas' => Message::query()->where('user_id', $user->id)->with('interest.item.user')->oldest('id')->get()
                ->map(fn (Message $message): array => [
                    // Hidden in the same cases as on the requests page.
                    'doacao' => $message->interest->user_id === $user->id && InterestController::isMaskedFor($message->interest)
                        ? 'Doação indisponível'
                        : $message->interest->item->title,
                    'texto' => $message->kind === MessageKind::Phone
                        ? 'Partilhaste o teu telefone'.(filled($message->body) ? ': '.$message->body : '.')
                        : $message->body,
                    'enviada_em' => $message->created_at->toIso8601String(),
                ])->all(),
            'denuncias_enviadas' => Report::query()->where('user_id', $user->id)->latest()->get()
                ->map(fn (Report $report): array => [
                    'sobre' => match ($report->reportable_type) {
                        'item' => 'uma doação',
                        'interest' => 'uma conversa',
                        default => 'uma conta',
                    },
                    'motivo' => $report->reason->label(),
                    'detalhes' => $report->details,
                    'estado' => $report->status->label(),
                    'enviada_em' => $report->created_at->toIso8601String(),
                ])->all(),
            'avaliacoes_feitas' => Rating::query()->where('user_id', $user->id)->latest()->get()
                ->map(fn (Rating $rating): array => [
                    'resultado' => $rating->outcome->label(),
                    'feita_em' => $rating->created_at?->toIso8601String(),
                ])->all(),
            // Totals only: a list with dates could point to the person who gave each one.
            'avaliacoes_recebidas' => collect(RatingOutcome::cases())
                ->mapWithKeys(fn (RatingOutcome $outcome): array => [
                    $outcome->label() => Rating::query()->where('rated_id', $user->id)->where('outcome', $outcome)->count(),
                ])->all(),
            'pessoas_bloqueadas' => $user->blockedUsers()->count(),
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
