<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Callback\Http\Controllers;

use App\Application\Contexts\Callback\Softphone\HandleSoftphoneCallbackUseCase;
use App\Infrastructure\Broadcasting\CallStartEvent;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Inbound ATS/softphone webhook: `POST /api/callback/softphone`. The ATS posts
 * `{login, number}` (login = operator softphone login, number = the calling
 * number). We resolve the operator and, when found, push the incoming call to
 * their private channel so their workstation pops the caller's client card.
 * Always answers 200 — the ATS only needs an acknowledgement.
 */
final readonly class SoftphoneController
{
    public function handle(Request $request, HandleSoftphoneCallbackUseCase $useCase): JsonResponse
    {
        $this->verifySignature($request);

        $login = (string) $request->input('login', '');
        $phone = (string) $request->input('number', '');

        $operator = $useCase->execute($login);

        if (is_null($operator) || is_null($operator->getSoftphoneLogin())) {
            Log::info('Softphone call for an unknown operator', ['login' => $login]);

            return response()->json(['result' => 'ignored']);
        }

        event(new CallStartEvent(
            softphoneLogin: $operator->getSoftphoneLogin()->getValue(),
            phone: $phone,
            receivedAt: (new DateTimeImmutable)->format('c'),
        ));

        return response()->json(['result' => 'success']);
    }

    /**
     * Placeholder for ATS webhook signature verification. The real ATS shared
     * secret / HMAC scheme is a pending integration — for now we only log so
     * the wiring is observable. Never rejects the request.
     */
    private function verifySignature(Request $request): void
    {
        $signature = $request->header('X-Softphone-Signature');

        if (is_null($signature)) {
            Log::info('Softphone webhook received without a signature (verification stubbed).');
        }
    }
}
