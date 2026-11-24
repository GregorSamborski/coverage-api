<?php

namespace App\Http\Controllers\Admin;

use App\Jobs\RunOfcomImport;
use App\Http\Controllers\Controller;
use App\Models\ImportRun;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class DashboardController extends Controller
{
    public function index(): View
    {
        $baseDirectory = base_path('datafiles');

        $directories = [];

        if (File::isDirectory($baseDirectory)) {
            foreach (File::directories($baseDirectory) as $path) {
                $directories[] = [
                    'name' => basename($path),
                    'files' => count(File::glob($path . '/*.csv')),
                ];
            }
        }

        $imports = ImportRun::query()
            ->latest()
            ->limit(10)
            ->get();

        return view('admin.dashboard', [
            'directories' => $directories,
            'imports' => $imports,
        ]);
    }


    
    public function startImport(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'directory' => ['required', 'string', 'max:255'],
        ]);

        $baseDirectory = base_path('datafiles');

        $allowed = collect(
            File::isDirectory($baseDirectory)
                ? File::directories($baseDirectory)
                : []
        )
            ->filter(fn (string $path) =>
                !is_link($path)
                && count(File::glob(
                    $path . '/*_fixed_pc_coverage_res_r*_*.csv'
                )) > 0
            )
            ->mapWithKeys(fn (string $path) => [
                basename($path) => $path,
            ]);

        $directory = $allowed->get($validated['directory']);

        if (!$directory) {
            throw ValidationException::withMessages([
                'directory' => 'Invalid import directory.',
            ]);
        }

        $lock = Cache::store('database')
            ->lock('ofcom-import-start', 15);

        if (!$lock->get()) {
            return back()->withErrors([
                'directory' => 'Import request already in progress.',
            ]);
        }

        $totalFiles = count(File::glob(
            $directory . '/*_fixed_pc_coverage_res_r*_*.csv'
        ));

        try {
            DB::transaction(function () use ($directory,$totalFiles): void {
                $active = ImportRun::query()
                    ->whereIn('status', [
                        ImportRun::STATUS_PENDING,
                        ImportRun::STATUS_RUNNING,
                    ])
                    ->exists();

                if ($active) {
                    throw ValidationException::withMessages([
                        'directory' => 'Another import is already active.',
                    ]);
                }

                $run = ImportRun::create([
                    'type' => ImportRun::TYPE_POSTCODE_COVERAGE,
                    'directory' => $directory,
                    'total_files' => $totalFiles,
                    'status' => ImportRun::STATUS_PENDING,
                ]);

                RunOfcomImport::dispatch($run->id)->afterCommit();
            });
        } finally {
            $lock->release();
        }

        return back()->with('success', 'Import queued successfully.');
    }


    public function importStatus(): JsonResponse
    {
        $imports = ImportRun::query()
            ->latest()
            ->limit(20)
            ->get();

        $active = $imports->contains(
            fn (ImportRun $import) => in_array(
                $import->status,
                [
                    ImportRun::STATUS_PENDING,
                    ImportRun::STATUS_RUNNING,
                ],
                true
            )
        );

        return response()->json([
            'active' => $active,
            'html' => view('admin.partials.import-history', [
                'imports' => $imports,
            ])->render(),
        ]);
    }



}
