<x-page title="Preferensi">
    <form method="POST" action="{{ route('preferences.update') }}" class="space-y-6">@csrf @method('PUT')
        <div class="card row"><h3 class="w-full">Makan & keluarga</h3>
            <label class="lbl">Pola makan<select class="field" name="diet_type">@foreach (\App\Http\Controllers\PreferenceController::DIETS as $k => $v)<option value="{{ $k }}" @selected($pref->diet_type === $k)>{{ $v }}</option>@endforeach</select></label>
            <label class="lbl">Anggota keluarga<input class="field w-24" type="number" name="family_size" value="{{ $pref->family_size }}" min="1"></label>
            <label class="lbl">Porsi bawaan<input class="field w-24" type="number" name="servings" value="{{ $pref->servings }}" min="1"></label>
            <label class="lbl">Masak per hari (kali)<input class="field w-24" type="number" name="cook_frequency" value="{{ $pref->cook_frequency }}" min="1" max="6"></label>
            <label class="lbl">Masakan favorit (kata kunci)<input class="field" name="food_preference" value="{{ $pref->food_preference }}" placeholder="ayam"></label>
            <label class="lbl">Budget harian (Rp)<input class="field" type="number" name="daily_budget" value="{{ $pref->daily_budget }}"></label>
        </div>
        <div class="card row"><h3 class="w-full">Data tubuh untuk estimasi kalori (dewasa, opsional)</h3>
            <label class="lbl">Jenis kelamin<select class="field" name="sex"><option value="">-</option><option value="pria" @selected($pref->sex === 'pria')>Pria</option><option value="wanita" @selected($pref->sex === 'wanita')>Wanita</option></select></label>
            <label class="lbl">Umur<input class="field w-24" type="number" name="age" value="{{ $pref->age }}"></label>
            <label class="lbl">Berat (kg)<input class="field w-24" type="number" step="0.1" name="weight" value="{{ $pref->weight }}"></label>
            <label class="lbl">Tinggi (cm)<input class="field w-24" type="number" step="0.1" name="height" value="{{ $pref->height }}"></label>
            <label class="lbl">Aktivitas<select class="field" name="activity_level"><option value="">-</option>@foreach (['1.2' => 'Jarang olahraga', '1.375' => 'Ringan', '1.55' => 'Sedang', '1.725' => 'Sangat aktif'] as $k => $v)<option value="{{ $k }}" @selected((float) $pref->activity_level === (float) $k)>{{ $v }}</option>@endforeach</select></label>
        </div>
        @foreach (['alergi' => ['Alergi makanan', 'alergi'], 'tidak_suka' => ['Bahan yang dihindari', 'tidak suka']] as $name => [$title, $reason])
            <div class="card"><h3>{{ $title }}</h3><div class="flex flex-wrap gap-2">
                @foreach ($ingredients as $i)<label class="badge !text-sm"><input type="checkbox" name="{{ $name }}[]" value="{{ $i->id }}" @checked($excluded->get($i->id)?->pivot->reason === $reason)> {{ $i->name }}</label>@endforeach
            </div></div>
        @endforeach
        <button class="btn">Simpan preferensi</button>
    </form>
</x-page>
