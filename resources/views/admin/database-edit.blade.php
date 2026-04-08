@extends('layouts.app')

@section('title', "Edit Record - {$table}")
@section('page-title', "Edit Record #{$id} - {$table}")

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-pencil-square me-1"></i> Edit Record</h5>
                    <a href="{{ route('admin.database', ['table' => $table]) }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Kembali
                    </a>
                </div>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.database.update', ['table' => $table, 'id' => $id]) }}" method="POST">
                    @csrf
                    @method('PUT')

                    @foreach($columns as $col)
                        @php
                            $value = $row->$col ?? '';
                            $isReadonly = in_array($col, $readonlyColumns) || $col === 'password';
                        @endphp
                        <div class="mb-3">
                            <label class="form-label fw-semibold">
                                {{ $col }}
                                @if($isReadonly)
                                    <span class="badge bg-secondary ms-1">read-only</span>
                                @endif
                            </label>
                            @if($isReadonly)
                                <input type="text" class="form-control bg-light" value="{{ $col === 'password' ? '••••••' : $value }}" disabled>
                            @elseif(strlen((string) $value) > 100)
                                <textarea name="field_{{ $col }}" class="form-control" rows="3">{{ $value }}</textarea>
                            @else
                                <input type="text" name="field_{{ $col }}" class="form-control" value="{{ $value }}">
                            @endif
                        </div>
                    @endforeach

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1"></i> Simpan Perubahan
                        </button>
                        <a href="{{ route('admin.database', ['table' => $table]) }}" class="btn btn-outline-secondary">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
