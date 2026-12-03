<?php

namespace App\Http\Controllers;

use App\Models\LiveGame;
use App\Services\LiveGameState;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LiveGameProjectorController extends Controller
{
    public function show(LiveGame $game, LiveGameState $state): Response
    {
        $joinUrl = route('live-games.join', $game->join_code);
        $qr = new QrCode(data: $joinUrl, errorCorrectionLevel: ErrorCorrectionLevel::Medium, size: 320, margin: 44);

        return response()->view('live-games.projector', [
            'game' => $game,
            'joinUrl' => $joinUrl,
            'joinQr' => (new SvgWriter)->write($qr)->getDataUri(),
            'question' => $game->questionAt($game->question_number),
            'state' => $state->projector($game),
        ])->withHeaders(['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer']);
    }

    public function state(Request $request, LiveGame $game, LiveGameState $state): JsonResponse
    {
        $payload = $state->projector($game);
        $knownQuestion = $request->integer('known_question', $game->question_number);

        if ($knownQuestion !== $game->question_number) {
            $payload['question_html'] = view('live-games.question', [
                'game' => $game,
                'question' => $game->questionAt($game->question_number),
            ])->render();
        }

        return response()->json($payload, headers: ['Cache-Control' => 'no-store']);
    }

    public function image(Request $request, LiveGame $game): StreamedResponse
    {
        $number = $request->integer('question', $game->question_number);
        abort_if($number < 1 || $number > $game->question_number, 404);
        $path = $game->questionAt($number)['image_path'] ?? null;
        $disk = Storage::disk('local');
        abort_if($path === null || ! $disk->exists($path), 404);

        return $disk->response($path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
