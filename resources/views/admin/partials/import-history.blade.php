@forelse ($imports as $import)
    <div class="import-row">
        <div class="import-details">
            <strong>
                {{ $import->type }}
                #{{ $import->id }}
            </strong>

            <p class="subtitle">
                {{ basename($import->directory) }}
            </p>

            @if ($import->current_file)
                <p class="import-current-file">
                    Processing: {{ $import->current_file }}
                </p>
            @endif

            @if ($import->status === 'failed' && $import->error_message)
                <p class="error">
                    {{ $import->error_message }}
                </p>
            @endif
        </div>

        <div class="import-progress">
            <span class="status status-{{ $import->status }}">
                {{ ucfirst($import->status) }}
            </span>

            <div class="import-progress-info">
                <span>
                    {{ number_format($import->processed_records) }}
                    records
                </span>

                <span>
                    {{ $import->processed_files }}
                    /
                    {{ $import->total_files }}
                    files
                </span>
            </div>

            @if ($import->total_files > 0)
                @php
                    $percentage = min(
                        100,
                        ($import->processed_files / $import->total_files) * 100
                    );
                @endphp

                <div
                    class="progress-bar"
                    role="progressbar"
                    aria-valuenow="{{ round($percentage) }}"
                    aria-valuemin="0"
                    aria-valuemax="100"
                >
                    <div
                        class="progress-bar-fill"
                        style="width: {{ $percentage }}%"
                    ></div>
                </div>

                <span class="progress-percentage">
                    {{ number_format($percentage, 1) }}%
                </span>
            @endif
        </div>
    </div>
@empty
    <p class="subtitle">
        No imports have been run yet.
    </p>
@endforelse
