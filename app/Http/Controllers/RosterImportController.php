<?php

namespace App\Http\Controllers;

use App\Http\Requests\PreviewRosterImportRequest;
use App\Services\GradeWorkbookReader;
use App\Services\RosterImport;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use ZipArchive;

class RosterImportController extends Controller
{
    public function create(): View
    {
        return view('roster-import.create');
    }

    public function store(PreviewRosterImportRequest $request, GradeWorkbookReader $reader, RosterImport $import): RedirectResponse
    {
        if (! class_exists(ZipArchive::class)) {
            throw ValidationException::withMessages(['workbook' => 'Server belum mendukung impor XLSX. Hubungi pengelola QRuzz.']);
        }

        try {
            $workbook = $reader->read($request->file('workbook')->getPathname());
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['workbook' => $exception->getMessage()]);
        }

        $token = (string) Str::uuid();
        $preview = $import->preview($workbook);
        Cache::put($this->cacheKey($request, $token), Crypt::encrypt(['workbook' => $workbook, 'preview' => $preview]), now()->addMinutes(20));

        return to_route('roster-import.show', $token);
    }

    public function show(Request $request, string $token): RedirectResponse|Response
    {
        $encrypted = Cache::get($this->cacheKey($request, $token));

        if ($encrypted === null) {
            return $this->expired();
        }

        return response()
            ->view('roster-import.show', [...Crypt::decrypt($encrypted), 'token' => $token])
            ->header('Cache-Control', 'no-store');
    }

    public function confirm(Request $request, string $token, RosterImport $import): RedirectResponse
    {
        $request->validate(['update_names' => ['sometimes', 'accepted']]);
        $key = $this->cacheKey($request, $token);
        $encrypted = Cache::get($key);

        if ($encrypted === null) {
            return $this->expired();
        }

        $draft = Crypt::decrypt($encrypted);

        if ($draft['preview']['blocked']) {
            return to_route('roster-import.show', $token)
                ->withErrors(['import' => 'Perbaiki baris yang bermasalah sebelum mengimpor.']);
        }

        try {
            $courseClass = $import->confirm($draft['workbook'], $draft['preview'], $request->boolean('update_names'));
        } catch (DomainException|UniqueConstraintViolationException) {
            Cache::forget($key);

            return to_route('roster-import.create')
                ->withErrors(['workbook' => 'Data berubah sejak pratinjau. Unggah ulang workbook untuk meninjau perubahan.']);
        }

        Cache::forget($key);

        return to_route('classes.show', $courseClass)->with('status', 'Daftar mahasiswa berhasil diimpor.');
    }

    public function destroy(Request $request, string $token): RedirectResponse
    {
        Cache::forget($this->cacheKey($request, $token));

        return to_route('roster-import.create');
    }

    private function cacheKey(Request $request, string $token): string
    {
        return 'roster-import:'.hash('sha256', $request->user()->id.'|'.$request->session()->getId().'|'.$token);
    }

    private function expired(): RedirectResponse
    {
        return to_route('roster-import.create')
            ->withErrors(['workbook' => 'Pratinjau sudah tidak tersedia. Unggah kembali workbook untuk melanjutkan.']);
    }
}
