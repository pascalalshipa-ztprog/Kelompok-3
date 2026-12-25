<form class="d-flex align-items-center gap-2" method="POST" action="{{ route('admin.complaints.update-status', $complaint) }}">
    @csrf
    @method('PATCH')
    <label class="visually-hidden" for="status-{{ $complaint->id }}">Ubah status {{ $complaint->title }}</label>
    <select class="form-select form-select-sm" id="status-{{ $complaint->id }}" name="status" aria-label="Status pengaduan {{ $complaint->id }}">
        @foreach (['Menunggu', 'Diproses', 'Selesai', 'Ditolak'] as $status)
            <option value="{{ $status }}" @selected($complaint->status === $status)>{{ $status }}</option>
        @endforeach
    </select>
    <button class="btn btn-outline-success btn-sm" type="submit" title="Simpan status" aria-label="Simpan status pengaduan {{ $complaint->id }}">Simpan</button>
</form>