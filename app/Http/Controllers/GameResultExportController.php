<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClassResultFilterRequest;
use App\Models\CourseClass;
use App\Models\LiveGame;
use App\Services\LiveGameResultsWorkbook;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class GameResultExportController extends Controller
{
    public function classReport(ClassResultFilterRequest $request, CourseClass $courseClass): View
    {
        $filters = $request->validated();
        $gameQuery = $this->completedGames($request, $courseClass);
        $columns = ['id', 'quiz_title', 'created_at'];
        $availableGames = (clone $gameQuery)->get($columns);
        $games = $this->applyFilters($gameQuery, $filters)->get($columns);

        return view('classes.results', compact('courseClass', 'availableGames', 'games', 'filters'));
    }

    public function classDownload(ClassResultFilterRequest $request, CourseClass $courseClass, LiveGameResultsWorkbook $workbook): BinaryFileResponse
    {
        $games = $this->applyFilters($this->completedGames($request, $courseClass), $request->validated())->get();

        return $this->download($workbook, $courseClass, $games, 'hasil-kelas', includeCurrentRoster: true);
    }

    public function gameDownload(LiveGame $game, LiveGameResultsWorkbook $workbook): BinaryFileResponse
    {
        abort_unless($game->hasFinalResults(), 404);
        $courseClass = CourseClass::withTrashed()->findOrFail($game->course_class_id);

        return $this->download($workbook, $courseClass, new Collection([$game]), 'hasil-game-'.$game->id, includeCurrentRoster: false);
    }

    /** @return Builder<LiveGame> */
    private function completedGames(ClassResultFilterRequest $request, CourseClass $courseClass): Builder
    {
        return LiveGame::query()->completedBy($request->user())->where('course_class_id', $courseClass->id)
            ->orderBy('created_at')->orderBy('id');
    }

    /**
     * @param  Builder<LiveGame>  $games
     * @param  array{game_id?: ?int, from?: ?string, to?: ?string}  $filters
     * @return Builder<LiveGame>
     */
    private function applyFilters(Builder $games, array $filters): Builder
    {
        if (isset($filters['game_id'])) {
            $games->whereKey((int) $filters['game_id']);
        }

        if (isset($filters['from'])) {
            $games->where('created_at', '>=', CarbonImmutable::parse($filters['from'], 'Asia/Makassar')->startOfDay()->utc());
        }

        if (isset($filters['to'])) {
            $games->where('created_at', '<', CarbonImmutable::parse($filters['to'], 'Asia/Makassar')->startOfDay()->addDay()->utc());
        }

        return $games;
    }

    /** @param Collection<int, LiveGame> $games */
    private function download(LiveGameResultsWorkbook $workbook, CourseClass $courseClass, Collection $games, string $prefix, bool $includeCurrentRoster): BinaryFileResponse
    {
        $classCode = Str::slug(str_replace('/', '-', $courseClass->class_code)) ?: (string) $courseClass->id;
        $path = $workbook->create($courseClass, $games, $includeCurrentRoster);

        try {
            return response()->download($path, $prefix.'-'.$classCode.'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ])->deleteFileAfterSend(true);
        } catch (Throwable $exception) {
            unlink($path);

            throw $exception;
        }
    }
}
