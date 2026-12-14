@extends('layouts.gridvoice')

@section('title', 'Entry Data — GridVoice Database')

@php
    $projectRoute = \Illuminate\Support\Facades\Route::has('database.index') ? route('database.index') : url('/database');
@endphp

@section('content')
<section class="gv-page" data-page="entry">
    <header class="gv-page-head">
        <div>
            <h1>Entry Data</h1>
            <p>Tambahkan talent baru ke database.</p>
        </div>
        <a class="gv-btn gv-btn--ghost" href="{{ $projectRoute }}">Lihat Database</a>
    </header>

    @if ($errors->any())
        <div style="background:#fdecea;border:1px solid #f5c6c6;border-radius:8px;padding:12px 16px;margin-bottom:16px;">
            <strong>Periksa lagi isian berikut:</strong>
            <ul style="margin:8px 0 0 18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="gv-entry-grid">
        <form id="form-talent" method="POST" action="{{ route('entry.store') }}">
            @csrf

            <div class="gv-card" style="margin-bottom:16px;background:#fff;border:1px solid #e5e5e5;border-radius:8px;padding:16px;">
                <h2>Data Talent</h2>

                <label style="display:block;margin-bottom:12px;">
                    <span style="display:block;margin-bottom:4px;font-weight:600;">Nama Talent *</span>
                    <input type="text" name="nama" required maxlength="150" placeholder="Cth: Nabila Putri" value="{{ old('nama') }}" style="width:100%;padding:8px 10px;border:1px solid #d0d0d0;border-radius:6px;">
                    @error('nama') <span style="color:#c0392b;font-size:13px;">{{ $message }}</span> @enderror
                </label>

                <label style="display:block;margin-bottom:12px;">
                    <span style="display:block;margin-bottom:4px;font-weight:600;">Gender</span>
                    <select name="gender" style="width:100%;padding:8px 10px;border:1px solid #d0d0d0;border-radius:6px;">
                        <option value="">— Pilih —</option>
                        <option value="L" @selected(old('gender') === 'L')>Laki-laki</option>
                        <option value="P" @selected(old('gender') === 'P')>Perempuan</option>
                        <option value="Other" @selected(old('gender') === 'Other')>Non-perorangan / Company</option>
                    </select>
                    @error('gender') <span style="color:#c0392b;font-size:13px;">{{ $message }}</span> @enderror
                </label>

                <label style="display:block;margin-bottom:12px;">
                    <span style="display:block;margin-bottom:4px;font-weight:600;">Tanggal Lahir</span>
                    <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}" style="width:100%;padding:8px 10px;border:1px solid #d0d0d0;border-radius:6px;">
                    @error('tanggal_lahir') <span style="color:#c0392b;font-size:13px;">{{ $message }}</span> @enderror
                </label>

                <label style="display:block;margin-bottom:12px;">
                    <span style="display:block;margin-bottom:4px;font-weight:600;">Tanggal Input</span>
                    <input type="date" name="input_date" value="{{ old('input_date', now()->format('Y-m-d')) }}" style="width:100%;padding:8px 10px;border:1px solid #d0d0d0;border-radius:6px;">
                    @error('input_date') <span style="color:#c0392b;font-size:13px;">{{ $message }}</span> @enderror
                </label>

                <label style="display:block;margin-bottom:12px;">
                    <span style="display:block;margin-bottom:4px;font-weight:600;">Kategori 1 *</span>
                    <select name="kat1" required style="width:100%;padding:8px 10px;border:1px solid #d0d0d0;border-radius:6px;">
                        <option value="">— Pilih sub-kategori —</option>
                        @foreach ($categories as $main => $subs)
                            <optgroup label="{{ $main }}">
                                @foreach ($subs as $cat)
                                    <option value="{{ $cat->id }}" @selected((string) old('kat1') === (string) $cat->id)>{{ $cat->name }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('kat1') <span style="color:#c0392b;font-size:13px;">{{ $message }}</span> @enderror
                </label>

                <label style="display:block;margin-bottom:12px;">
                    <span style="display:block;margin-bottom:4px;font-weight:600;">Kategori 2 (opsional)</span>
                    <select name="kat2" style="width:100%;padding:8px 10px;border:1px solid #d0d0d0;border-radius:6px;">
                        <option value="">— Tidak ada —</option>
                        @foreach ($categories as $main => $subs)
                            <optgroup label="{{ $main }}">
                                @foreach ($subs as $cat)
                                    <option value="{{ $cat->id }}" @selected((string) old('kat2') === (string) $cat->id)>{{ $cat->name }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('kat2') <span style="color:#c0392b;font-size:13px;">{{ $message }}</span> @enderror
                </label>

                <label style="display:block;margin-bottom:12px;">
                    <span style="display:block;margin-bottom:4px;font-weight:600;">Negara</span>
                    <select name="country_id" style="width:100%;padding:8px 10px;border:1px solid #d0d0d0;border-radius:6px;">
                        @foreach ($countries as $country)
                            <option value="{{ $country->id }}" @selected((string) old('country_id', $countries->first()?->id) === (string) $country->id)>{{ $country->name }}</option>
                        @endforeach
                    </select>
                </label>

                <label style="display:block;margin-bottom:12px;">
                    <span style="display:block;margin-bottom:4px;font-weight:600;">Provinsi</span>
                    <select name="province_id" id="province_id" style="width:100%;padding:8px 10px;border:1px solid #d0d0d0;border-radius:6px;">
                        <option value="">— Pilih provinsi —</option>
                        @foreach ($provinces as $province)
                            <option value="{{ $province->id }}" @selected((string) old('province_id') === (string) $province->id)>{{ $province->name }}</option>
                        @endforeach
                    </select>
                </label>

                <label style="display:block;margin-bottom:12px;">
                    <span style="display:block;margin-bottom:4px;font-weight:600;">Kota / Kabupaten</span>
                    <select name="city_id" id="city_id" disabled style="width:100%;padding:8px 10px;border:1px solid #d0d0d0;border-radius:6px;">
                        <option value="">— Pilih kota / kabupaten —</option>
                        @foreach ($cities as $city)
                            <option value="{{ $city->id }}" data-province="{{ $city->parent_id }}" @selected((string) old('city_id') === (string) $city->id)>{{ $city->name }}</option>
                        @endforeach
                    </select>
                    <span style="font-size:13px;color:#666;">Bila kota tidak dipilih, lokasi tersimpan di level provinsi.</span>
                </label>

                <label style="display:block;margin-bottom:12px;">
                    <span style="display:block;margin-bottom:4px;font-weight:600;">Nama CP</span>
                    <input type="text" name="cp_nama" maxlength="150" placeholder="Nama contact person" value="{{ old('cp_nama') }}" style="width:100%;padding:8px 10px;border:1px solid #d0d0d0;border-radius:6px;">
                </label>

                <label style="display:block;margin-bottom:12px;">
                    <span style="display:block;margin-bottom:4px;font-weight:600;">No HP CP</span>
                    <input type="text" name="cp_no_hp" maxlength="50" placeholder="Cth: 081234567890" value="{{ old('cp_no_hp') }}" style="width:100%;padding:8px 10px;border:1px solid #d0d0d0;border-radius:6px;">
                </label>

                <label style="display:block;margin-bottom:12px;">
                    <span style="display:block;margin-bottom:4px;font-weight:600;">Sumber Data</span>
                    <input type="text" name="sumber_data" maxlength="100" placeholder="Cth: Instagram, TikTok, Referensi" value="{{ old('sumber_data') }}" style="width:100%;padding:8px 10px;border:1px solid #d0d0d0;border-radius:6px;">
                </label>

                <label style="display:block;margin-bottom:12px;">
                    <span style="display:block;margin-bottom:4px;font-weight:600;">Catatan</span>
                    <textarea name="catatan_tambahan" rows="3" placeholder="Catatan tambahan (opsional)" style="width:100%;padding:8px 10px;border:1px solid #d0d0d0;border-radius:6px;">{{ old('catatan_tambahan') }}</textarea>
                </label>
            </div>

            <div class="gv-card" style="margin-bottom:16px;background:#fff;border:1px solid #e5e5e5;border-radius:8px;padding:16px;">
                <h2>Akun Platform</h2>

                <label style="display:block;margin-bottom:12px;">
                    <span style="display:block;margin-bottom:4px;font-weight:600;">Platform *</span>
                    <select name="platform" id="platform" required style="width:100%;padding:8px 10px;border:1px solid #d0d0d0;border-radius:6px;">
                        <option value="">— Pilih platform —</option>
                        @foreach ($platforms as $platform)
                            <option value="{{ $platform }}" @selected(old('platform') === $platform)>{{ $platform }}</option>
                        @endforeach
                    </select>
                    @error('platform') <span style="color:#c0392b;font-size:13px;">{{ $message }}</span> @enderror
                </label>

                <label style="display:block;margin-bottom:12px;">
                    <span style="display:block;margin-bottom:4px;font-weight:600;">Username *</span>
                    <input type="text" name="username" required maxlength="100" placeholder="Cth: nadiaputri.id" value="{{ old('username') }}" style="width:100%;padding:8px 10px;border:1px solid #d0d0d0;border-radius:6px;">
                    @error('username') <span style="color:#c0392b;font-size:13px;">{{ $message }}</span> @enderror
                </label>

                <label style="display:block;margin-bottom:12px;">
                    <span style="display:block;margin-bottom:4px;font-weight:600;">Link Profil</span>
                    <input type="url" name="link" maxlength="500" placeholder="https://..." value="{{ old('link') }}" style="width:100%;padding:8px 10px;border:1px solid #d0d0d0;border-radius:6px;">
                    @error('link') <span style="color:#c0392b;font-size:13px;">{{ $message }}</span> @enderror
                </label>

                <label style="display:block;margin-bottom:12px;">
                    <span style="display:block;margin-bottom:4px;font-weight:600;">Followers *</span>
                    <input type="number" name="followers" required min="0" step="1" placeholder="Cth: 125000" value="{{ old('followers') }}" style="width:100%;padding:8px 10px;border:1px solid #d0d0d0;border-radius:6px;">
                    @error('followers') <span style="color:#c0392b;font-size:13px;">{{ $message }}</span> @enderror
                </label>

                <label style="display:block;margin-bottom:12px;">
                    <span style="display:block;margin-bottom:4px;font-weight:600;">ER (%) — opsional, isi bila sudah diukur</span>
                    <input type="number" name="er" min="0" max="100" step="0.01" placeholder="Cth: 2.35" value="{{ old('er') }}" style="width:100%;padding:8px 10px;border:1px solid #d0d0d0;border-radius:6px;">
                    @error('er') <span style="color:#c0392b;font-size:13px;">{{ $message }}</span> @enderror
                </label>

                <div id="talent-ratecard" class="gv-ratecard">
                    @foreach ($rates as $platform => $cols)
                        <div data-rate-group="{{ $platform }}" hidden>
                            <p style="font-weight:600;margin:12px 0 8px;">Ratecard {{ $platform }} (Rp — opsional)</p>
                            @foreach ($cols as $col => $label)
                                <label style="display:block;margin-bottom:8px;">
                                    <span style="display:block;margin-bottom:4px;">{{ $label }}</span>
                                    <input type="number" name="rates[{{ $col }}]" min="0" step="1" value="{{ old('rates.' . $col) }}" style="width:100%;padding:8px 10px;border:1px solid #d0d0d0;border-radius:6px;">
                                </label>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>

            <div>
                <button class="gv-btn gv-btn--primary" type="submit" style="padding:9px 16px;border:none;border-radius:6px;background:#FD7E14;color:#fff;font-weight:600;cursor:pointer;">Simpan Talent</button>
                <button class="gv-btn gv-btn--ghost" type="reset" style="padding:9px 16px;border:1px solid #d0d0d0;border-radius:6px;background:transparent;color:#333;cursor:pointer;">Reset</button>
            </div>
            <p class="gv-form-note">Data tersimpan ke database dan langsung tampil di Database.</p>
        </form>

        {{--
            Form Project GridVoice TIDAK diaktifkan: dbgv tidak punya tabel project
            (client, jenis project, fee, status). Bila nanti diputuskan, perlu tabel +
            model + controller baru — bukan bagian dari halaman ini.
        --}}
        <p class="gv-muted" style="margin-top:16px;">Form Project belum aktif — database belum memiliki tabel project.</p>
    </div>
</section>
@endsection

@push('page-scripts')
<script>
    // Tampilkan kelompok ratecard sesuai platform yang dipilih.
    (function () {
        var platformSelect = document.getElementById('platform');
        var groups = document.querySelectorAll('[data-rate-group]');
        function syncRates() {
            var p = platformSelect.value;
            groups.forEach(function (g) { g.hidden = g.dataset.rateGroup !== p; });
        }
        platformSelect.addEventListener('change', syncRates);
        syncRates();
    })();

    // Provinsi -> saring pilihan kota; kota aktif hanya bila provinsi sudah dipilih.
    (function () {
        var provinceSelect = document.getElementById('province_id');
        var citySelect = document.getElementById('city_id');
        function syncCities() {
            var prov = provinceSelect.value;
            citySelect.querySelectorAll('option[data-province]').forEach(function (opt) {
                opt.hidden = !!prov && opt.dataset.province !== prov;
            });
            citySelect.disabled = !prov;
            if (prov && citySelect.value) {
                var selected = citySelect.querySelector('option[value="' + citySelect.value + '"]');
                if (selected && selected.hidden) citySelect.value = '';
            }
        }
        provinceSelect.addEventListener('change', syncCities);
        syncCities();
    })();
</script>
@endpush
