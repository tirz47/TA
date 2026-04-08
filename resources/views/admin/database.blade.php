@extends('layouts.app')

@section('title', 'Database Admin')
@section('page-title', 'Database Admin')
@section('body-class', '')

@section('content')
<div class="row">
    <div class="col-md-3 mb-3">
        <div class="list-group">
            @foreach($tables as $t)
                <a href="{{ route('admin.database', ['table' => $t]) }}"
                   class="list-group-item list-group-item-action d-flex justify-content-between align-items-center {{ $table === $t ? 'active' : '' }}">
                    {{ $t }}
                    <span class="badge {{ $table === $t ? 'bg-light text-dark' : 'bg-primary' }} rounded-pill">{{ $tableCounts[$t] }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <div class="col-md-9">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="bi bi-table me-1"></i> {{ $table }}
                    <span class="text-muted fs-6">({{ $rows->total() }} records)</span>
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                @foreach($columns as $col)
                                    <th class="px-3 py-2 text-nowrap">{{ $col }}</th>
                                @endforeach
                                <th class="px-3 py-2 text-center" style="width: 120px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $row)
                                <tr>
                                    @foreach($columns as $col)
                                        <td class="px-3 py-2" style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                            @if(in_array($col, $hiddenColumns))
                                                <span class="text-muted fst-italic">••••••</span>
                                            @else
                                                {{ $row->$col ?? '' }}
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="px-3 py-2 text-center text-nowrap">
                                        <a href="{{ route('admin.database.edit', ['table' => $table, 'id' => $row->id]) }}"
                                           class="btn btn-sm btn-outline-primary me-1" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form action="{{ route('admin.database.destroy', ['table' => $table, 'id' => $row->id]) }}"
                                              method="POST" class="d-inline"
                                              onsubmit="return confirm('Yakin hapus record #{{ $row->id }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ count($columns) + 1 }}" class="text-center text-muted py-4">
                                        Tidak ada data di tabel ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($rows->hasPages())
                <div class="card-footer bg-white">
                    {{ $rows->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
