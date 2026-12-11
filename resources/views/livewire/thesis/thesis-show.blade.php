@use('App\Support\Format')
@use('App\Enums\ThesisStatus')
@use('App\Enums\ExamStatus')
@php
    $s = $t->status;
    $steps = [
        ['Judul diajukan', true],
        ['Judul & pembimbing ditetapkan', in_array($s, [ThesisStatus::Proposal, ThesisStatus::Research, ThesisStatus::Finished], true)],
        ['Lulus seminar proposal', in_array($s, [ThesisStatus::Research, ThesisStatus::Finished], true)],
        ['Lulus sidang akhir', $s === ThesisStatus::Finished],
    ];
    $pendingLogs = $logs->where('status', 'pending');
@endphp
<div>
    <x-page-header :title="$t->student->name" :subtitle="$t->student->identity_number.' · '.$t->studyProgram->full_name">
        <x-slot:actions>
            @if ($approvedCount > 0)
                <a href="{{ route('theses.card', $t) }}" target="_blank" class="btn-secondary"><x-icon name="file-text" class="h-4 w-4" /> Kartu bimbingan (PDF)</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if ($s->isActive() || $s === ThesisStatus::Finished)
        <ol class="card mb-6 grid grid-cols-2 gap-px overflow-hidden bg-slate-200 md:grid-cols-4">
            @foreach ($steps as $i => [$label, $done])
                @php $current = ! $done && ($i === 0 || $steps[$i - 1][1]); @endphp
                <li class="flex items-center gap-3 bg-white px-4 py-3 {{ $current ? 'bg-indigo-50' : '' }}">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $done ? 'bg-emerald-600 text-white' : ($current ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-500') }}">
                        @if ($done)<x-icon name="check" class="h-4 w-4" />@else{{ $i + 1 }}@endif
                    </span>
                    <span class="text-sm {{ $current ? 'font-semibold text-indigo-900' : ($done ? 'text-slate-700' : 'text-slate-500') }}">{{ $label }}</span>
                </li>
            @endforeach
        </ol>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="card card-body">
                <div class="flex flex-wrap items-center gap-2">
                    <x-status-badge :status="$s" />
                    <span class="badge bg-slate-100 text-slate-700">{{ $t->field }}</span>
                    @if ($t->final_letter)<span class="badge bg-emerald-600 text-white">Nilai akhir {{ $t->final_letter }} ({{ Format::decimal($t->final_score) }})</span>@endif
                </div>
                <h2 class="mt-3 text-xl font-semibold leading-snug text-slate-900">{{ $t->title }}</h2>
                <div class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                    <div><div class="font-medium text-slate-500">Latar belakang</div><p class="mt-1 whitespace-pre-line text-slate-700">{{ $t->background }}</p></div>
                    @if ($t->method)<div><div class="font-medium text-slate-500">Rencana metode</div><p class="mt-1 whitespace-pre-line text-slate-700">{{ $t->method }}</p></div>@endif
                </div>
                <div class="mt-4 flex flex-wrap gap-4 text-sm">
                    @if ($t->proposal_path)<a href="{{ route('theses.file', [$t, 'proposal']) }}" class="text-indigo-700 hover:underline">Draf proposal awal: {{ $t->proposal_name }}</a>@endif
                    @if ($t->final_path)<a href="{{ route('theses.file', [$t, 'final']) }}" class="text-indigo-700 hover:underline">Naskah akhir: {{ $t->final_name }}</a>@endif
                </div>
                @if ($t->review_note)
                    <p class="mt-4 rounded-lg bg-slate-50 p-3 text-sm text-slate-700"><span class="font-medium">Catatan kaprodi:</span> {{ $t->review_note }}</p>
                @endif
            </section>

            {{-- Kartu bimbingan --}}
            <section class="card">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-3">
                    <div><span class="font-semibold">Kartu bimbingan</span> <span class="text-sm text-slate-500">{{ $approvedCount }} disetujui{{ $pendingLogs->count() ? ' · '.$pendingLogs->count().' menunggu paraf' : '' }}</span></div>
                    @if ($isOwner && $s->isActive())
                        <button type="button" wire:click="$set('openForm', 'log')" class="btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4" /> Catat bimbingan</button>
                    @endif
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        <li class="px-5 py-4" wire:key="log-{{ $log->id }}">
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <div class="font-medium">{{ $log->topic }}</div>
                                <span class="badge {{ $log->statusColor() }}">{{ $log->statusLabel() }}</span>
                            </div>
                            <div class="text-sm text-slate-500">{{ $log->met_on->translatedFormat('l, j F Y') }} · {{ $log->mode }} · {{ $log->lecturer->name }}</div>
                            <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $log->student_notes }}</p>
                            @if ($log->file_name)<a href="{{ route('logs.file', $log) }}" class="mt-1 inline-block text-sm text-indigo-700 hover:underline">{{ $log->file_name }}</a>@endif
                            @if ($log->lecturer_notes)
                                <p class="mt-2 rounded-lg bg-indigo-50 p-3 text-sm text-indigo-900"><span class="font-medium">Arahan dosen:</span> {{ $log->lecturer_notes }}</p>
                            @endif
                            @if ($log->status === 'pending' && $log->lecturer_id === auth()->id())
                                <div class="mt-3 flex flex-wrap items-start gap-2">
                                    <textarea wire:model="logNotes.{{ $log->id }}" rows="2" class="input min-w-0 flex-1" placeholder="Arahan untuk bimbingan berikutnya (wajib bila ditolak)" aria-label="Arahan dosen"></textarea>
                                    <button type="button" wire:click="reviewLog({{ $log->id }}, true)" class="btn-primary btn-sm">Setujui</button>
                                    <button type="button" wire:click="reviewLog({{ $log->id }}, false)" class="btn-secondary btn-sm">Tolak</button>
                                </div>
                            @endif
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-sm text-slate-500">
                            {{ $s->isActive() ? 'Belum ada bimbingan tercatat. Setelah bertemu pembimbing, catat pertemuannya di sini.' : 'Kartu bimbingan dibuka setelah judul disetujui.' }}
                        </li>
                    @endforelse
                </ul>
            </section>

            {{-- Ujian --}}
            <section class="card">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-3">
                    <span class="font-semibold">Seminar &amp; sidang</span>
                    @if ($canRequest)
                        <button type="button" wire:click="$set('openForm', 'exam')" class="btn-primary btn-sm">Daftar {{ strtolower($next->label()) }}</button>
                    @endif
                </div>
                @if ($isOwner && $next && ! $t->hasOpenExam())
                    <p class="border-b border-slate-100 px-5 py-3 text-sm text-slate-600">
                        Syarat {{ strtolower($next->label()) }}: minimal {{ $next->minimumLogs() }} bimbingan disetujui (Anda: {{ $approvedCount }}){{ $next === \App\Enums\ExamKind::Defense ? ', dari setiap pembimbing' : '' }}, dan naskah PDF.
                    </p>
                @endif
                <ul class="divide-y divide-slate-100">
                    @forelse ($exams->sortByDesc('id') as $exam)
                        @php $mine = $exam->examiners->firstWhere('lecturer_id', auth()->id()); @endphp
                        <li class="px-5 py-4" wire:key="exam-{{ $exam->id }}">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-medium">{{ $exam->kind->label() }}</span>
                                <x-status-badge :status="$exam->status" />
                                @if ($exam->result)<x-status-badge :status="$exam->result" /> <span class="text-sm font-semibold tabular-nums">{{ Format::decimal($exam->score) }}</span>@endif
                            </div>
                            <div class="mt-1 text-sm text-slate-600">
                                @if ($exam->scheduled_at)
                                    {{ $exam->scheduled_at->translatedFormat('l, j F Y · H:i') }} · {{ $exam->room }}
                                @else
                                    Didaftarkan {{ $exam->created_at->translatedFormat('j F Y') }}
                                @endif
                                @if ($exam->draft_name) · <a href="{{ route('exams.draft', $exam) }}" class="text-indigo-700 hover:underline">naskah</a>@endif
                                @if ($exam->minutes_number) · <a href="{{ route('exams.minutes', $exam) }}" target="_blank" class="text-indigo-700 hover:underline">berita acara</a>@endif
                            </div>
                            @if ($exam->request_note)<p class="mt-1 text-sm text-slate-500">Catatan mahasiswa: {{ $exam->request_note }}</p>@endif
                            @if ($exam->result_note)<p class="mt-2 rounded-lg bg-slate-50 p-3 text-sm text-slate-700">{{ $exam->result_note }}</p>@endif

                            @if ($exam->examiners->isNotEmpty())
                                <table class="mt-3 w-full text-sm">
                                    <tbody>
                                        @foreach ($exam->examiners as $ex)
                                            <tr class="border-t border-slate-100">
                                                <td class="py-1.5 pr-3 text-slate-500">{{ $ex->roleLabel() }}</td>
                                                <td class="py-1.5 pr-3">{{ $ex->lecturer->name }}</td>
                                                <td class="py-1.5 text-right tabular-nums">
                                                    @if ($ex->scored_at)
                                                        {{ ($isHead || $isOwner || $exam->status === ExamStatus::Finished || $ex->lecturer_id === auth()->id()) ? Format::decimal($ex->score) : 'sudah menilai' }}
                                                    @else
                                                        <span class="text-slate-400">belum menilai</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif

                            @if ($mine && $exam->status === ExamStatus::Scheduled)
                                @if ($exam->scheduled_at->isPast())
                                    <form wire:submit="saveScore({{ $exam->id }})" class="mt-3 flex flex-wrap items-start gap-2 rounded-lg bg-slate-50 p-3">
                                        <input type="number" step="0.5" min="0" max="100" wire:model="scores.{{ $exam->id }}.score" class="input w-24 text-right" placeholder="0–100" aria-label="Nilai Anda">
                                        <input wire:model="scores.{{ $exam->id }}.notes" class="input min-w-0 flex-1" placeholder="Catatan revisi untuk mahasiswa">
                                        <button type="submit" class="btn-primary btn-sm">{{ $mine->scored_at ? 'Ubah nilai' : 'Simpan nilai' }}</button>
                                        @error('scores.'.$exam->id.'.score')<p class="error w-full">{{ $message }}</p>@enderror
                                    </form>
                                @else
                                    <p class="mt-3 text-sm text-slate-500">Anda bisa mengisi nilai setelah ujian dimulai.</p>
                                @endif
                            @endif

                            @if ($exam->status === ExamStatus::Scheduled && $exam->scheduled_at->isPast() && ($isHead || $mine?->role === 'ketua'))
                                <div class="mt-3 flex flex-wrap items-center gap-3 rounded-lg border border-indigo-200 p-3">
                                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="needsRevision" class="rounded border-slate-300"> Lulus dengan revisi</label>
                                    <input wire:model="finalNote" class="input min-w-0 flex-1" placeholder="Catatan hasil ujian (opsional)">
                                    <button type="button" wire:click="finalize({{ $exam->id }})" wire:confirm="Tetapkan hasil ujian dari rata-rata nilai penguji?" class="btn-primary btn-sm">Tetapkan hasil</button>
                                </div>
                            @endif

                            @if ($isHead && in_array($exam->status, [ExamStatus::Requested, ExamStatus::Scheduled], true))
                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <button type="button" wire:click="openSchedule({{ $exam->id }})" class="btn-primary btn-sm">{{ $exam->status === ExamStatus::Requested ? 'Jadwalkan & tetapkan penguji' : 'Ubah jadwal' }}</button>
                                    @if ($exam->status === ExamStatus::Requested)
                                        <input wire:model="rejectNote" class="input min-w-0 flex-1" placeholder="Alasan bila ditolak">
                                        <button type="button" wire:click="rejectExam({{ $exam->id }})" class="btn-secondary btn-sm">Tolak</button>
                                    @endif
                                </div>
                            @endif
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-sm text-slate-500">Belum ada pendaftaran seminar atau sidang.</li>
                    @endforelse
                </ul>
            </section>
        </div>

        <aside class="space-y-6">
            <section class="card card-body">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold">Pembimbing</h3>
                    @if ($isHead && $s->isActive())<button type="button" wire:click="$set('openForm', 'supervisors')" class="text-sm text-indigo-700 hover:underline">Ganti</button>@endif
                </div>
                <ul class="mt-3 space-y-3">
                    @forelse ($t->supervisors as $sup)
                        <li>
                            <div class="text-xs text-slate-500">{{ $sup->pivot->position == 1 ? 'Pembimbing utama' : 'Pembimbing pendamping' }}</div>
                            <div class="font-medium">{{ $sup->name }}</div>
                            @if ($sup->expertise)<div class="text-sm text-slate-500">{{ $sup->expertise }}</div>@endif
                            <div class="text-sm text-slate-500">{{ $logs->where('lecturer_id', $sup->id)->where('status', 'approved')->count() }} bimbingan disetujui</div>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">Ditetapkan kaprodi saat judul disetujui.</li>
                    @endforelse
                </ul>
            </section>
            <section class="card card-body text-sm">
                <h3 class="font-semibold">Riwayat</h3>
                <dl class="mt-3 space-y-2">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Diajukan</dt><dd>{{ $t->created_at->format('d/m/Y') }}</dd></div>
                    @if ($t->approved_at)<div class="flex justify-between gap-3"><dt class="text-slate-500">Judul disetujui</dt><dd>{{ $t->approved_at->format('d/m/Y') }}</dd></div>@endif
                    @if ($t->reviewer)<div class="flex justify-between gap-3"><dt class="text-slate-500">Ditinjau</dt><dd class="text-right">{{ $t->reviewer->name }}</dd></div>@endif
                    @if ($t->finished_at)<div class="flex justify-between gap-3"><dt class="text-slate-500">Lulus sidang</dt><dd>{{ $t->finished_at->format('d/m/Y') }}</dd></div>@endif
                </dl>
            </section>
        </aside>
    </div>

    <x-modal :show="$openForm === 'log'" title="Catat bimbingan" close="$set('openForm', null)">
        <form wire:submit="saveLog" class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="label" for="ll">Dosen yang ditemui</label>
                <select id="ll" wire:model="log.lecturer_id" class="input">
                    @foreach ($t->supervisors as $sup)<option value="{{ $sup->id }}">{{ $sup->name }}</option>@endforeach
                </select>
                @error('log.lecturer_id')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label" for="ld">Tanggal</label><input id="ld" type="date" wire:model="log.met_on" max="{{ now()->toDateString() }}" class="input">@error('log.met_on')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="lm">Cara</label><select id="lm" wire:model="log.mode" class="input"><option value="luring">Luring</option><option value="daring">Daring</option></select></div>
            </div>
            <div class="sm:col-span-2"><label class="label" for="lt">Topik</label><input id="lt" wire:model="log.topic" class="input" placeholder="Mis. Revisi Bab II — kajian pustaka">@error('log.topic')<p class="error">{{ $message }}</p>@enderror</div>
            <div class="sm:col-span-2"><label class="label" for="ln">Uraian: yang dibahas dan arahan dosen</label><textarea id="ln" wire:model="log.student_notes" rows="5" class="input"></textarea>@error('log.student_notes')<p class="error">{{ $message }}</p>@enderror</div>
            <div class="sm:col-span-2"><label class="label" for="lf">Draf yang dibahas (opsional, PDF/DOC/ZIP)</label><input id="lf" type="file" wire:model="logFile" class="block w-full text-sm">@error('logFile')<p class="error">{{ $message }}</p>@enderror</div>
            <div class="flex justify-end gap-2 sm:col-span-2"><button type="button" wire:click="$set('openForm', null)" class="btn-secondary">Batal</button><button type="submit" class="btn-primary">Kirim untuk diparaf</button></div>
        </form>
    </x-modal>

    <x-modal :show="$openForm === 'exam'" :title="'Daftar '.strtolower($next?->label() ?? 'ujian')" close="$set('openForm', null)">
        <form wire:submit="requestExam" class="space-y-4">
            <div><label class="label" for="ed">Naskah {{ $next === \App\Enums\ExamKind::Seminar ? 'proposal (Bab I–III)' : 'tugas akhir lengkap' }}, PDF maks. 10 MB</label><input id="ed" type="file" wire:model="examDraft" accept="application/pdf" class="block w-full text-sm">@error('examDraft')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="en">Catatan untuk kaprodi (opsional)</label><textarea id="en" wire:model="examNote" rows="3" class="input" placeholder="Mis. waktu yang tidak bisa karena jadwal kuliah"></textarea></div>
            <div class="flex justify-end gap-2"><button type="button" wire:click="$set('openForm', null)" class="btn-secondary">Batal</button><button type="submit" class="btn-primary">Daftar</button></div>
        </form>
    </x-modal>

    <x-modal :show="$openForm === 'schedule'" title="Jadwal & penguji" close="$set('openForm', null)">
        <form wire:submit="saveSchedule" class="grid gap-4 sm:grid-cols-3">
            <div><label class="label" for="sd">Tanggal</label><input id="sd" type="date" wire:model="schedule.date" class="input">@error('schedule.date')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="st">Jam mulai</label><input id="st" type="time" wire:model="schedule.time" class="input">@error('schedule.time')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="sr">Ruang</label><input id="sr" wire:model="schedule.room" class="input" placeholder="Mis. Ruang Sidang 2">@error('schedule.room')<p class="error">{{ $message }}</p>@enderror</div>
            @php $supIds = $t->supervisors->pluck('id')->all(); @endphp
            <div class="sm:col-span-3 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="sc">Ketua penguji</label>
                    <select id="sc" wire:model="schedule.chair" class="input">
                        <option value="">Pilih dosen</option>
                        @foreach ($lecturers->reject(fn ($l) => in_array($l['id'], $supIds)) as $l)<option value="{{ $l['id'] }}">{{ $l['name'] }}{{ $l['expertise'] ? ' — '.$l['expertise'] : '' }}</option>@endforeach
                    </select>
                    @error('schedule.chair')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="se">Penguji kedua (opsional)</label>
                    <select id="se" wire:model="schedule.examiner" class="input">
                        <option value="">Tidak ada</option>
                        @foreach ($lecturers->reject(fn ($l) => in_array($l['id'], $supIds)) as $l)<option value="{{ $l['id'] }}">{{ $l['name'] }}</option>@endforeach
                    </select>
                </div>
            </div>
            <p class="text-sm text-slate-500 sm:col-span-3">Pembimbing otomatis ikut menguji. Ujian berlangsung {{ config('kampus.exam_minutes') }} menit; sistem menolak jadwal yang bentrok dengan ruang atau penguji yang sama.</p>
            <div class="flex justify-end gap-2 sm:col-span-3"><button type="button" wire:click="$set('openForm', null)" class="btn-secondary">Batal</button><button type="submit" class="btn-primary">Simpan jadwal</button></div>
        </form>
    </x-modal>

    <x-modal :show="$openForm === 'supervisors'" title="Ganti pembimbing" close="$set('openForm', null)">
        <form wire:submit="saveSupervisors" class="space-y-4">
            @foreach (['Pembimbing utama', 'Pembimbing pendamping (opsional)'] as $i => $label)
                <div>
                    <label class="label" for="sp{{ $i }}">{{ $label }}</label>
                    <select id="sp{{ $i }}" wire:model="supervisorIds.{{ $i }}" class="input">
                        <option value="">{{ $i ? 'Tidak ada' : 'Pilih dosen' }}</option>
                        @foreach ($lecturers as $l)<option value="{{ $l['id'] }}">{{ $l['name'] }} ({{ $l['load'] }}/{{ $l['quota'] }})</option>@endforeach
                    </select>
                </div>
            @endforeach
            <div class="flex justify-end gap-2"><button type="button" wire:click="$set('openForm', null)" class="btn-secondary">Batal</button><button type="submit" class="btn-primary">Simpan</button></div>
        </form>
    </x-modal>
</div>
