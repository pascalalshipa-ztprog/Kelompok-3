@extends('layouts.portal')

@php($isEditing = isset($complaint))
@php($complaintsRoutePrefix = auth()->user()->isAdmin() ? 'admin.complaints' : 'complaints')

@section('title', $isEditing ? 'Edit Pengaduan' : 'Buat Pengaduan')

@section('content')
    <section class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3 mb-4">
        <div>
            <p class="small fw-bold text-uppercase text-success mb-2">Sampaikan aspirasi</p>
            <h1 class="h3">{{ $isEditing ? 'Edit pengaduan' : 'Buat pengaduan baru' }}</h1>
            <p class="text-secondary mb-0">Jelaskan kendala yang kamu alami agar dapat ditindaklanjuti.</p>
        </div>
        <a class="btn btn-outline-secondary" href="{{ $isEditing ? route($complaintsRoutePrefix.'.show', $complaint) : route('complaints.index') }}">Kembali</a>
    </section>

    <div class="row justify-content-center">
        <div class="col-12 col-xl-9">
            <form class="card border-0 shadow-sm" method="POST" enctype="multipart/form-data" action="{{ $isEditing ? route($complaintsRoutePrefix.'.update', $complaint) : route('complaints.store') }}">
                @csrf
                @if ($isEditing)
                    @method('PUT')
                @endif
                @if (! $isEditing)
                    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
                    <input type="hidden" name="turnstile_token" id="turnstile_token">
                @endif

                <div class="card-header bg-white p-4">
                    <h2 class="h5 mb-1">Informasi pengaduan</h2>
                    <p class="text-secondary mb-0">Lengkapi detail berikut supaya laporan mudah dipahami.</p>
                </div>

                <div class="card-body p-4">
                    <div class="mb-3">
                        <label class="form-label" for="category_id">Kategori</label>
                        <select class="form-select @error('category_id') is-invalid @enderror" id="category_id" name="category_id" required aria-invalid="{{ $errors->has('category_id') ? 'true' : 'false' }}">
                            <option value="">Pilih kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id', $complaint->category_id ?? '') === (string) $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="title">Judul pengaduan</label>
                        <input class="form-control @error('title') is-invalid @enderror" id="title" name="title" value="{{ old('title', $complaint->title ?? '') }}" placeholder="Contoh: Lampu koridor gedung B mati" maxlength="140" required aria-invalid="{{ $errors->has('title') ? 'true' : 'false' }}" aria-describedby="title-hint{{ $errors->has('title') ? ' title-error' : '' }}">
                        <div id="title-hint" class="form-text">Tulis ringkasan masalah dalam maksimal 140 karakter.</div>
                        @error('title')
                            <div id="title-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="description">Detail pengaduan</label>
                        <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description" rows="6" placeholder="Sertakan lokasi, waktu, dan informasi yang membantu tindak lanjut." minlength="50" maxlength="2000" required aria-invalid="{{ $errors->has('description') ? 'true' : 'false' }}" aria-describedby="description-hint description-count{{ $errors->has('description') ? ' description-error' : '' }}">{{ old('description', $complaint->description ?? '') }}</textarea>
                        <div class="d-flex justify-content-between gap-2">
                            <div id="description-hint" class="form-text">Minimal 50 dan maksimal 2.000 karakter. Hindari data pribadi yang tidak diperlukan.</div>
                            <div id="description-count" class="form-text text-nowrap">0/2000</div>
                        </div>
                        @error('description')
                            <div id="description-error" class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="location">Lokasi <span class="text-secondary">(opsional)</span></label>
                        <input class="form-control @error('location') is-invalid @enderror" id="location" name="location" value="{{ old('location', $complaint->location ?? '') }}" placeholder="Contoh: Gedung B, lantai 2" maxlength="180" aria-invalid="{{ $errors->has('location') ? 'true' : 'false' }}">
                        @error('location')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    @if (! $isEditing)
                        <div class="mb-3">
                            <label class="form-label" for="attachments">Lampiran <span class="text-secondary">(maksimal 2 file)</span></label>
                            <input class="form-control @error('attachments') is-invalid @enderror @error('attachments.*') is-invalid @enderror" id="attachments" name="attachments[]" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" multiple>
                            <div class="form-text">PDF, JPG, atau PNG. Maksimal 2 MB per file.</div>
                            @error('attachments')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            @error('attachments.*')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        @if ($turnstileSiteKey !== '')
                            <div class="mb-3">
                                <div class="cf-turnstile" data-sitekey="{{ $turnstileSiteKey }}" data-callback="setTurnstileToken"></div>
                            </div>
                        @endif

                        <div class="alert alert-light border mb-3" role="status">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <span>Sisa kuota harian: <strong id="remaining-quota">{{ $submissionStatus['remaining_daily'] }}</strong>/3</span>
                                <span>Tiket aktif: <strong>{{ $submissionStatus['active_tickets'] }}</strong>/5</span>
                                @if ($submissionStatus['cooldown_seconds'] > 0)
                                    <span>Pengaduan berikutnya tersedia dalam <strong id="complaint-countdown" data-seconds="{{ $submissionStatus['cooldown_seconds'] }}">{{ gmdate('i:s', $submissionStatus['cooldown_seconds']) }}</strong></span>
                                @else
                                    <span id="complaint-countdown">Anda dapat mengirim pengaduan.</span>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if ($isEditing && auth()->user()->isAdmin())
                        <div>
                            <label class="form-label" for="status">Status</label>
                            <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required aria-invalid="{{ $errors->has('status') ? 'true' : 'false' }}">
                                @foreach (['Menunggu', 'Diproses', 'Selesai', 'Ditolak'] as $status)
                                    <option @selected(old('status', $complaint->status) === $status)>{{ $status }}</option>
                                @endforeach
                            </select>
                            @error('status')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    @endif
                </div>

                <div class="card-footer bg-white p-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                    <p class="text-secondary small mb-0">Periksa kembali informasi sebelum menyimpan.</p>
                    <button class="btn btn-success" type="submit">{{ $isEditing ? 'Simpan Perubahan' : 'Kirim Pengaduan' }}</button>
                </div>
            </form>
        </div>
    </div>
    @if (! $isEditing)
        @if ($turnstileSiteKey !== '')
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endif
        <script>
            window.setTurnstileToken = function (token) {
                document.getElementById('turnstile_token').value = token;
            };

            const description = document.getElementById('description');
            const descriptionCount = document.getElementById('description-count');
            if (description && descriptionCount) {
                const updateDescriptionCount = () => {
                    descriptionCount.textContent = `${description.value.length}/2000`;
                };
                description.addEventListener('input', updateDescriptionCount);
                updateDescriptionCount();
            }

            const countdown = document.getElementById('complaint-countdown');
            if (countdown && countdown.dataset.seconds) {
                let seconds = Number(countdown.dataset.seconds);
                const timer = window.setInterval(() => {
                    seconds = Math.max(0, seconds - 1);
                    const minutes = Math.floor(seconds / 60);
                    const remainder = seconds % 60;
                    countdown.textContent = `${String(minutes).padStart(2, '0')}:${String(remainder).padStart(2, '0')}`;
                    if (seconds === 0) {
                        window.clearInterval(timer);
                        countdown.textContent = 'Anda dapat mengirim pengaduan.';
                    }
                }, 1000);
            }
        </script>
    @endif
@endsection
