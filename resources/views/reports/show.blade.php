<x-layouts.app title="{{ $report->title }}">
    <div class="mb-6">
        <a href="{{ route('reports.index') }}"
            class="text-primary-600 hover:text-primary-700 text-sm inline-flex items-center mb-4">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Kembali ke Daftar Aduan
        </a>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h1 class="text-2xl font-bold text-gray-900">{{ $report->title }}</h1>
            <a href="{{ route('reports.detail.export-pdf', $report) }}"
                class="inline-flex items-center px-4 py-2 bg-white hover:bg-gray-50 border border-gray-200 text-gray-700 font-semibold rounded-xl text-sm shadow-xs transition-colors self-start sm:self-auto shrink-0">
                <svg class="w-4 h-4 mr-2 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                Export PDF Dokumentasi
            </a>
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6 min-w-0">
            <!-- Report Content -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between mb-4 flex-wrap gap-2">
                    <div class="flex items-center gap-2">
                        <span
                            class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-gray-100 text-gray-700">
                            {{ ucfirst($report->category) }}
                        </span>
                        @if($report->urgency === 'critical')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800 border border-red-200">Critical</span>
                        @elseif($report->urgency === 'high')
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">High</span>
                        @else
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-50 text-blue-700 border border-blue-100">Normal</span>
                        @endif
                    </div>
                    <span class="text-sm text-gray-500">{{ $report->created_at->format('d/m/Y H:i') }}</span>
                </div>

                <div class="prose max-w-none">
                    <p class="text-gray-700 whitespace-pre-wrap">{{ $report->content }}</p>
                </div>

                @if($report->attachment_path)
                    <div class="mt-6 pt-6 border-t border-gray-100">
                        <h4 class="text-sm font-medium text-gray-700 mb-3">Lampiran</h4>
                        @php
                            $extension = strtolower(pathinfo($report->attachment_path, PATHINFO_EXTENSION));
                            $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                            $attachmentUrl = Storage::url($report->attachment_path);
                        @endphp

                        @if($isImage)
                            {{-- Image Preview with Lightbox --}}
                            <div class="space-y-3">
                                <div class="relative group cursor-pointer" onclick="openImageModal('{{ $attachmentUrl }}')">
                                    <img src="{{ $attachmentUrl }}" alt="Lampiran Aduan"
                                        class="w-full md:w-auto h-auto max-h-48 md:max-h-96 rounded-lg border border-gray-200 shadow-sm hover:shadow-md transition-shadow object-contain mx-auto"
                                        onerror="this.parentElement.innerHTML='<div class=\'flex items-center justify-center h-32 bg-gray-100 rounded-lg border border-gray-200\'><p class=\'text-sm text-red-500\'>Gambar tidak dapat dimuat. Pastikan storage link sudah dibuat.</p></div>'">
                                    <div
                                        class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-30 transition-all rounded-lg flex items-center justify-center opacity-0 group-hover:opacity-100">
                                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7" />
                                        </svg>
                                    </div>
                                </div>
                                <a href="{{ $attachmentUrl }}" target="_blank" download
                                    class="inline-flex items-center px-4 py-2 bg-gray-100 hover:bg-gray-200 rounded-lg text-sm text-gray-700 transition-colors">
                                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                    </svg>
                                    Download Gambar
                                </a>
                            </div>
                        @else
                            {{-- PDF or Other File --}}
                            <a href="{{ $attachmentUrl }}" target="_blank"
                                class="inline-flex items-center px-4 py-3 bg-red-50 hover:bg-red-100 border border-red-100 rounded-lg text-sm text-red-700 transition-colors">
                                <svg class="w-6 h-6 mr-3 text-red-500" fill="currentColor" viewBox="0 0 384 512">
                                    <path
                                        d="M320 464c8.8 0 16-7.2 16-16V160H256c-17.7 0-32-14.3-32-32V48H64c-8.8 0-16 7.2-16 16V448c0 8.8 7.2 16 16 16H320zM0 64C0 28.7 28.7 0 64 0H229.5c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3V448c0 35.3-28.7 64-64 64H64c-35.3 0-64-28.7-64-64V64z" />
                                </svg>
                                <div>
                                    <p class="font-medium">Lihat / Download PDF</p>
                                    <p class="text-xs text-red-500">Klik untuk membuka file PDF</p>
                                </div>
                            </a>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Comments Section (Public - visible to reporter) -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h4 class="font-medium text-gray-900 mb-4 flex items-center">
                    <svg class="w-5 h-5 mr-2 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                    </svg>
                    Komentar & Tindak Lanjut
                    @php
                        $publicComments = $report->comments()->where('is_private', false)->with('user')->oldest()->get();
                    @endphp
                    <span class="ml-2 bg-gray-100 text-gray-600 text-xs px-2 py-0.5 rounded-full">
                        {{ $publicComments->count() }}
                    </span>
                </h4>

                <!-- Comment Form (Staff Only - Public Comments) -->
                @if(auth()->user()->hasAnyRole(['admin_tenant', 'staff_tenant']) || auth()->user()->isSuperAdmin())
                    <form method="POST" action="{{ route('reports.comments.store', $report) }}" enctype="multipart/form-data" class="mb-6">
                        @csrf
                        <input type="hidden" name="is_private" value="0">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Tipe Komentar</label>
                                <select name="type" id="comment_type_select" onchange="toggleFollowUpAttachmentLabel(this.value)"
                                    class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-primary-500">
                                    <option value="comment" {{ old('type') === 'comment' ? 'selected' : '' }}>Komentar</option>
                                    <option value="follow_up" {{ old('type') === 'follow_up' ? 'selected' : '' }}>Tindak Lanjut</option>
                                    <option value="action_taken" {{ old('type') === 'action_taken' ? 'selected' : '' }}>Aksi/Resolusi</option>
                                </select>
                            </div>
                            <div>
                                <textarea name="content" rows="3"
                                    placeholder="Tulis komentar, tindak lanjut, atau aksi/resolusi yang akan dilihat pelapor..."
                                    class="w-full px-4 py-3 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 resize-none @error('content') border-red-500 @enderror">{{ old('content') }}</textarea>
                                @error('content')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <!-- Attachment Upload for Follow-Up / Action Taken Proof -->
                            <div id="followUpAttachmentWrapper" class="bg-white border border-gray-200 rounded-lg p-4 transition-colors hover:border-primary-400 focus-within:ring-2 focus-within:ring-primary-500">
                                <label class="block text-sm font-medium text-gray-700 mb-1.5" id="followUpAttachmentLabel">
                                    Lampiran Bukti Tindak Lanjut / Aksi & Resolusi <span class="text-xs font-normal text-gray-500">(Opsional)</span>
                                </label>
                                <div class="flex items-center justify-between gap-3 flex-wrap">
                                    <label for="comment_attachment" class="inline-flex items-center px-3.5 py-2 bg-white border border-gray-200 rounded-lg text-xs font-medium text-gray-700 hover:bg-primary-50 hover:border-primary-300 hover:text-primary-700 cursor-pointer transition-colors shadow-xs">
                                        <svg class="w-4 h-4 mr-2 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                        </svg>
                                        Pilih File Bukti (Foto / PDF)
                                    </label>
                                    <input type="file" name="attachment" id="comment_attachment" accept=".jpg,.jpeg,.png,.webp,.pdf" class="hidden"
                                        onchange="document.getElementById('commentAttachmentFileName').textContent = this.files[0] ? this.files[0].name : 'Belum ada file dipilih (JPG, PNG, WEBP, atau PDF maks. 5MB)'">
                                    <span id="commentAttachmentFileName" class="text-xs text-gray-500 min-w-0 w-full sm:w-auto sm:flex-1 truncate">
                                        Belum ada file dipilih (JPG, PNG, WEBP, atau PDF maks. 5MB)
                                    </span>
                                </div>
                                @error('attachment')
                                    <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" class="btn-primary text-sm py-2 px-4">
                                    <svg class="w-4 h-4 mr-1 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                                    </svg>
                                    Kirim
                                </button>
                            </div>
                        </div>
                    </form>
                    <script>
                        function toggleFollowUpAttachmentLabel(type) {
                            const label = document.getElementById('followUpAttachmentLabel');
                            const wrapper = document.getElementById('followUpAttachmentWrapper');
                            if (!label || !wrapper) return;
                            if (type === 'action_taken') {
                                label.innerHTML = 'Unggah Bukti Aksi / Solusi Penyelesaian <span class="text-xs font-normal text-green-700">(Disarankan untuk penyelesaian aduan)</span>';
                                wrapper.style.backgroundColor = '#f0fdf4';
                                wrapper.style.borderColor = '#86efac';
                            } else if (type === 'follow_up') {
                                label.innerHTML = 'Unggah Bukti Tindak Lanjut <span class="text-xs font-normal text-primary-600">(Foto / dokumen pendukung)</span>';
                                wrapper.style.backgroundColor = '#ebf4ff';
                                wrapper.style.borderColor = '#75adff';
                            } else {
                                label.innerHTML = 'Lampiran Bukti Tindak Lanjut / Aksi & Resolusi <span class="text-xs font-normal text-gray-500">(Opsional)</span>';
                                wrapper.style.backgroundColor = '';
                                wrapper.style.borderColor = '';
                            }
                        }
                    </script>
                @elseif(auth()->id() === $report->user_id)
                    <!-- Reporter Reply Form (Mahasiswa / Pelapor) -->
                    <form method="POST" action="{{ route('reports.comments.store', $report) }}" enctype="multipart/form-data" class="mb-6">
                        @csrf
                        <input type="hidden" name="is_private" value="0">
                        <input type="hidden" name="type" value="comment">
                        <div class="space-y-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Balas Komentar Pengelola</label>
                                <textarea name="content" rows="3"
                                    placeholder="Tulis balasan atau informasi tambahan untuk pengelola..."
                                    class="w-full px-4 py-3 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-primary-500 resize-none @error('content') border-red-500 @enderror">{{ old('content') }}</textarea>
                                @error('content')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="bg-white border border-gray-200 rounded-lg p-3">
                                <div class="flex items-center justify-between gap-3 flex-wrap">
                                    <label for="reporter_comment_attachment" class="inline-flex items-center px-3 py-1.5 bg-white border border-gray-200 rounded-lg text-xs font-medium text-gray-700 hover:bg-primary-50 hover:border-primary-300 hover:text-primary-700 cursor-pointer transition-colors">
                                        <svg class="w-4 h-4 mr-1.5 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                        </svg>
                                        Lampirkan Bukti (Opsional)
                                    </label>
                                    <input type="file" name="attachment" id="reporter_comment_attachment" accept=".jpg,.jpeg,.png,.webp,.pdf" class="hidden"
                                        onchange="document.getElementById('reporterCommentAttachmentName').textContent = this.files[0] ? this.files[0].name : 'JPG, PNG, WEBP, atau PDF maks. 5MB'">
                                    <span id="reporterCommentAttachmentName" class="text-xs text-gray-500 min-w-0 w-full sm:w-auto sm:flex-1 truncate">
                                        JPG, PNG, WEBP, atau PDF maks. 5MB
                                    </span>
                                </div>
                                @error('attachment')
                                    <p class="text-red-500 text-xs mt-1.5">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="flex justify-end">
                                <button type="submit" class="btn-primary text-sm py-2 px-4">
                                    <svg class="w-4 h-4 mr-1 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                                    </svg>
                                    Kirim Balasan
                                </button>
                            </div>
                        </div>
                    </form>
                @endif

                <!-- Public Comments Timeline -->
                @if($publicComments->count() > 0)
                    <div>
                        @foreach($publicComments as $comment)
                            <div class="flex space-x-3">
                                <div class="flex-shrink-0 flex flex-col items-center">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center {{ $comment->user_id === $report->user_id ? 'bg-amber-100 text-amber-700' : 'bg-primary-100 text-primary-700' }}">
                                        <span class="text-sm font-semibold">{{ strtoupper(substr($comment->user->name, 0, 1)) }}</span>
                                    </div>
                                    @if(!$loop->last)
                                        <div class="w-0.5 flex-1 bg-gray-200 my-2" style="min-height: 1.5rem;"></div>
                                    @endif
                                </div>
                                <div class="flex-1 min-w-0 {{ !$loop->last ? 'pb-6' : '' }}" @if(!$loop->last) style="padding-bottom: 1.5rem;" @endif>
                                    <div class="flex items-center justify-between mb-1">
                                        <div class="flex items-center flex-wrap gap-2">
                                            <span class="font-medium text-gray-900 text-sm">{{ $comment->user->name }}</span>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $comment->user_id === $report->user_id ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700' }}">
                                                {{ $comment->user_id === $report->user_id ? 'Pelapor' : 'Pengelola' }}
                                            </span>
                                            <span
                                                class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $comment->type_color }}">
                                                {!! $comment->type_icon !!}
                                                <span class="ml-1">{{ $comment->type_label }}</span>
                                            </span>
                                        </div>
                                        <span class="text-xs text-gray-500">{{ $comment->created_at->diffForHumans() }}</span>
                                    </div>
                                    <p class="text-gray-700 text-sm whitespace-pre-wrap">{{ $comment->content }}</p>

                                    @if($comment->attachment_path)
                                        @php
                                            $commentExt = strtolower(pathinfo($comment->attachment_path, PATHINFO_EXTENSION));
                                            $commentIsImage = in_array($commentExt, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                                            $commentAttachmentUrl = Storage::url($comment->attachment_path);
                                        @endphp
                                        <div class="mt-2.5">
                                            @if($commentIsImage)
                                                <div class="inline-block space-y-1.5">
                                                    <div class="relative group cursor-pointer inline-block" onclick="openImageModal('{{ $commentAttachmentUrl }}')">
                                                        <img src="{{ $commentAttachmentUrl }}" alt="Bukti {{ $comment->type_label }}"
                                                            class="max-h-44 rounded-lg border border-gray-200 shadow-xs hover:shadow-md transition-shadow object-contain">
                                                    </div>
                                                    <div>
                                                        <a href="{{ $commentAttachmentUrl }}" target="_blank" download
                                                            class="inline-flex items-center text-xs text-primary-600 hover:text-primary-700 font-medium">
                                                            <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                                            </svg>
                                                            Unduh Bukti Gambar
                                                        </a>
                                                    </div>
                                                </div>
                                            @else
                                                <a href="{{ $commentAttachmentUrl }}" target="_blank"
                                                    class="inline-flex items-center px-3 py-2 bg-gray-50 hover:bg-gray-100 border border-gray-200 rounded-lg text-xs text-gray-700 font-medium transition-colors">
                                                    <svg class="w-4 h-4 mr-2 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                                    </svg>
                                                    Lihat / Unduh Dokumen Bukti
                                                </a>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-8 text-gray-500">
                        <svg class="w-12 h-12 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                        </svg>
                        <p class="text-sm">Belum ada komentar</p>
                    </div>
                @endif
            </div>

            <!-- Private Notes Section (Staff Only) -->
            @if(auth()->user()->hasAnyRole(['admin_tenant', 'staff_tenant']) || auth()->user()->isSuperAdmin())
                <div class="bg-amber-50 rounded-xl shadow-sm border border-amber-200 p-6">
                    <h4 class="font-medium text-amber-900 mb-4 flex items-center">
                        <svg class="w-5 h-5 mr-2 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        Catatan Internal
                        <span class="ml-2 text-xs text-amber-600 font-normal">(Hanya staff)</span>
                        @php
                            $privateNotes = $report->comments()->where('is_private', true)->with('user')->latest()->get();
                        @endphp
                        <span class="ml-2 bg-amber-200 text-amber-800 text-xs px-2 py-0.5 rounded-full">
                            {{ $privateNotes->count() }}
                        </span>
                    </h4>

                    <!-- Private Note Form -->
                    <form method="POST" action="{{ route('reports.comments.store', $report) }}" class="mb-4">
                        @csrf
                        <input type="hidden" name="is_private" value="1">
                        <input type="hidden" name="type" value="counseling_note">
                        <div class="space-y-3">
                            <textarea name="private_content" rows="2"
                                placeholder="Catatan internal untuk staff (tidak dilihat pelapor)..."
                                class="w-full px-4 py-3 border border-amber-300 rounded-lg text-sm focus:ring-2 focus:ring-amber-500 resize-none bg-white @error('private_content') border-red-500 @enderror"></textarea>
                            @error('private_content')
                                <p class="text-red-500 text-xs">{{ $message }}</p>
                            @enderror
                            <div class="flex justify-end">
                                <button type="submit"
                                    class="bg-amber-600 hover:bg-amber-700 text-gray-900 text-sm font-semibold py-2.5 px-5 rounded-lg transition-colors flex items-center gap-2 shadow-sm hover:shadow-md">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                    </svg>
                                    Simpan Catatan Internal
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Private Notes List -->
                    @if($privateNotes->count() > 0)
                        <div class="space-y-3">
                            @foreach($privateNotes as $note)
                                <div class="bg-white rounded-lg p-3 border border-amber-200">
                                    <div class="flex items-center justify-between mb-2">
                                        <div class="flex items-center space-x-2">
                                            <div class="w-6 h-6 rounded-full bg-amber-100 flex items-center justify-center">
                                                <span
                                                    class="text-amber-700 text-xs font-semibold">{{ strtoupper(substr($note->user->name, 0, 1)) }}</span>
                                            </div>
                                            <span class="font-medium text-gray-900 text-sm">{{ $note->user->name }}</span>
                                        </div>
                                        <span class="text-xs text-gray-500">{{ $note->created_at->diffForHumans() }}</span>
                                    </div>
                                    <p class="text-gray-700 text-sm whitespace-pre-wrap">{{ $note->content }}</p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-amber-700 text-center py-4">Belum ada catatan internal</p>
                    @endif
                </div>
            @endif

            <!-- Actions for Owner -->
            @if(auth()->id() === $report->user_id && $report->status === 'dikirim')
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <h4 class="font-medium text-gray-900 mb-4">Aksi</h4>
                    <button type="button" onclick="openDeleteModal()" class="btn-danger text-sm py-2">
                        <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        Hapus Aduan
                    </button>

                    <!-- Delete Confirmation Form (hidden) -->
                    <form id="deleteReportForm" method="POST" action="{{ route('reports.destroy', $report) }}"
                        style="display: none;">
                        @csrf
                        @method('DELETE')
                    </form>
                </div>

                <!-- Delete Confirmation Modal -->
                <div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
                    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 p-6">
                        <div class="text-center">
                            <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                            </div>
                            <h3 class="text-lg font-bold text-gray-900 mb-2">Hapus Aduan?</h3>
                            <p class="text-gray-600 mb-6">Aduan "{{ Str::limit($report->title, 40) }}" akan dihapus
                                permanen dan tidak dapat dikembalikan.</p>
                            <div class="flex gap-3 justify-center">
                                <button type="button" onclick="closeDeleteModal()"
                                    class="px-6 py-2.5 text-gray-700 bg-gray-100 rounded-xl hover:bg-gray-200 transition-colors">
                                    Batal
                                </button>
                                <button type="button" onclick="confirmDelete()"
                                    class="px-6 py-2.5 text-white bg-red-600 rounded-xl hover:bg-red-700 transition-colors">
                                    Ya, Hapus
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <script>
                    function openDeleteModal() {
                        document.getElementById('deleteModal').classList.remove('hidden');
                        document.getElementById('deleteModal').classList.add('flex');
                    }

                    function closeDeleteModal() {
                        document.getElementById('deleteModal').classList.remove('flex');
                        document.getElementById('deleteModal').classList.add('hidden');
                    }

                    function confirmDelete() {
                        document.getElementById('deleteReportForm').submit();
                    }

                    // Close on backdrop click
                    document.getElementById('deleteModal').addEventListener('click', function (e) {
                        if (e.target === this) closeDeleteModal();
                    });

                    // Close on Escape key
                    document.addEventListener('keydown', function (e) {
                        if (e.key === 'Escape') closeDeleteModal();
                    });
                </script>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="space-y-6 min-w-0">
            <!-- Status Card -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h4 class="font-medium text-gray-900 mb-4">Status Aduan</h4>
                @php
                    $statusTimestamps = $report->getStatusTimestamps();
                    $statusSteps = [
                        1 => ['key' => 'dikirim', 'label' => 'Dikirim', 'short' => 'Dikirim', 'time' => $statusTimestamps['dikirim'] ?? null],
                        2 => ['key' => 'diproses', 'label' => 'Diproses', 'short' => 'Diproses', 'time' => $statusTimestamps['diproses'] ?? null],
                        3 => ['key' => 'ditindaklanjuti', 'label' => 'Ditindaklanjuti', 'short' => 'Tindak Lanjut', 'time' => $statusTimestamps['ditindaklanjuti'] ?? null],
                        4 => ['key' => 'selesai', 'label' => 'Selesai', 'short' => 'Selesai', 'time' => $statusTimestamps['selesai'] ?? null],
                    ];
                    $currentStep = collect($statusSteps)->search(fn ($s) => $s['key'] === $report->status) ?: 1;
                    $progressPercent = (($currentStep - 1) / (count($statusSteps) - 1)) * 100;
                @endphp

                <!-- Horizontal 4-Step Progress Bar -->
                <div style="padding-top: 42px; padding-bottom: 8px; user-select: none;">
                    <div style="position: relative; display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); align-items: start; gap: 4px;">
                        <!-- Connecting Track Background -->
                        <div style="position: absolute; left: 12.5%; right: 12.5%; top: 14px; height: 8px; background-color: #ebf4ff; border: 1px solid #d1e5ff; border-radius: 9999px; z-index: 1; overflow: hidden;">
                            <!-- Filled Primary Blue Track -->
                            <div style="width: {{ $progressPercent }}%; height: 100%; background: linear-gradient(90deg, #00509d 0%, #4791ff 100%); border-radius: 9999px; transition: width 0.35s ease;"></div>
                        </div>

                        @foreach($statusSteps as $stepNumber => $step)
                            @php
                                $isReached = $stepNumber <= $currentStep;
                                $isCurrent = $stepNumber === $currentStep;
                            @endphp
                            <div style="position: relative; z-index: 2; display: flex; flex-direction: column; align-items: center; min-width: 0;">
                                <!-- Step Circle + Callout Wrapper -->
                                <div style="position: relative; display: flex; align-items: center; justify-content: center;">
                                    <!-- Callout Tooltip Above Current Step -->
                                    @if($isCurrent)
                                        <div style="position: absolute; bottom: calc(100% + 10px); left: 50%; transform: translateX(-50%); background-color: #ebf4ff; border: 1.5px solid #75adff; border-radius: 6px; padding: 3px 9px; white-space: nowrap; box-shadow: 0 2px 4px rgba(0, 80, 157, 0.12);">
                                            <span style="display: block; font-size: 11px; font-weight: 700; color: #003f88; line-height: 1.2;">
                                                {{ $step['label'] }}
                                            </span>
                                            <span style="position: absolute; bottom: -5px; left: 50%; width: 8px; height: 8px; background-color: #ebf4ff; border-right: 1.5px solid #75adff; border-bottom: 1.5px solid #75adff; transform: translateX(-50%) rotate(45deg);"></span>
                                        </div>
                                    @endif

                                    <!-- Step Circle -->
                                    <div style="width: 36px; height: 36px; border-radius: 9999px; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700; transition: all 0.25s ease;
                                        @if($isReached)
                                            background-color: #00509d; color: #ffffff; border: 3px solid #75adff; box-shadow: 0 0 0 1.5px #003f88;
                                        @else
                                            background-color: #f8fafc; color: #94a3b8; border: 2px solid #cbd5e1;
                                        @endif">
                                        {{ $stepNumber }}
                                    </div>
                                </div>

                                <!-- Step Label Below -->
                                <span style="margin-top: 8px; text-align: center; font-size: 11px; line-height: 1.2; font-weight: {{ $isCurrent ? '700' : ($isReached ? '600' : '500') }}; color: {{ $isReached ? '#00509d' : '#94a3b8' }};">
                                    {{ $step['short'] }}
                                </span>
                                <span style="margin-top: 2px; text-align: center; font-size: 10px; line-height: 1.1; color: {{ $isReached ? '#475569' : '#cbd5e1' }};">
                                    {{ $step['time'] ? $step['time']->format('d/m/y') : '-' }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Keterangan Tanggal per Tahap Status -->
                <div class="mt-4 pt-3 border-t border-gray-100 space-y-2">
                    @foreach($statusSteps as $stepNumber => $step)
                        @php
                            $isReached = $stepNumber <= $currentStep;
                            $isCurrent = $stepNumber === $currentStep;
                        @endphp
                        <div class="flex items-center justify-between text-xs">
                            <span class="inline-flex items-center gap-2 {{ $isCurrent ? 'font-semibold text-primary-700' : ($isReached ? 'font-medium text-gray-700' : 'text-gray-400') }}">
                                <span style="width: 7px; height: 7px; border-radius: 9999px; display: inline-block; background-color: {{ $isReached ? '#00509d' : '#cbd5e1' }};"></span>
                                {{ $step['label'] }}
                            </span>
                            <span class="{{ $isReached ? 'text-gray-600 font-medium' : 'text-gray-400 italic' }}">
                                @if($step['time'])
                                    {{ $step['time']->translatedFormat('d M Y, H:i') }}
                                @else
                                    Belum {{ strtolower($step['label']) }}
                                @endif
                            </span>
                        </div>
                    @endforeach
                </div>

                @if(auth()->user()->hasAnyRole(['admin_tenant', 'staff_tenant']) || auth()->user()->isSuperAdmin())
                    <form method="POST" action="{{ route('reports.status', $report) }}" class="mt-4">
                        @csrf
                        @method('PATCH')
                        <label class="block text-sm text-gray-600 mb-2">Ubah Status:</label>
                        <select name="status" onchange="this.form.submit()"
                            class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-primary-500">
                            <option value="dikirim" {{ $report->status === 'dikirim' ? 'selected' : '' }}>Dikirim</option>
                            <option value="diproses" {{ $report->status === 'diproses' ? 'selected' : '' }}>Diproses</option>
                            <option value="ditindaklanjuti" {{ $report->status === 'ditindaklanjuti' ? 'selected' : '' }}>
                                Ditindaklanjuti</option>
                            <option value="selesai" {{ $report->status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                        </select>
                    </form>
                @endif
            </div>

            <!-- Audit Trail Button (Admin/Manajemen Only) -->
            @if(in_array($report->urgency, ['critical', 'high']) && (auth()->user()->hasAnyRole(['admin_tenant']) || auth()->user()->isSuperAdmin()))
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <div class="flex items-center justify-between mb-2">
                        <h4 class="font-medium text-gray-900">Audit Trail</h4>
                        <span class="bg-primary-100 text-primary-800 text-xs px-2 py-0.5 rounded-full">Secure</span>
                    </div>
                    <p class="text-xs text-gray-500 mb-4">Lihat riwayat akses dan perubahan data sensitif aduan ini.</p>
                    <a href="{{ route('audit.show', $report) }}"
                        class="w-full inline-flex items-center justify-center px-4 py-2 bg-gray-50 hover:bg-gray-100 border border-gray-200 text-gray-700 text-sm font-medium rounded-lg transition-colors group">
                        <svg class="w-4 h-4 mr-2 text-gray-400 group-hover:text-gray-600" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        Lihat Log Aktivitas
                    </a>
                </div>
            @endif

            <!-- Assignment Card (Staff Only) -->
            @if(auth()->user()->hasAnyRole(['admin_tenant', 'staff_tenant']) || auth()->user()->isSuperAdmin())
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <h4 class="font-medium text-gray-900 mb-4 flex items-center">
                        <svg class="w-5 h-5 mr-2 text-primary-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        Penugasan
                    </h4>

                    @if($report->isAssigned())
                        <!-- Currently Assigned -->
                        <div class="mb-4 p-3 bg-primary-50 rounded-lg border border-primary-100">
                            <p class="text-xs text-primary-600 font-medium mb-2">Ditugaskan ke:</p>
                            <div class="flex items-center">
                                <div class="w-8 h-8 rounded-full bg-primary-100 flex items-center justify-center mr-2">
                                    <span
                                        class="text-primary-700 text-sm font-semibold">{{ strtoupper(substr($report->assignedTo->name, 0, 1)) }}</span>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-900 text-sm">{{ $report->assignedTo->name }}</p>
                                    <p class="text-xs text-gray-500">{{ $report->assignedTo->getRoleDisplayName() }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Reassign Form -->
                        <form method="POST" action="{{ route('reports.assign', $report) }}" class="space-y-3 mb-3">
                            @csrf
                            <div>
                                <label class="block text-sm text-gray-600 mb-2">Tugaskan ulang ke:</label>
                                <select name="assigned_to"
                                    class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-primary-500">
                                    @php
                                        $staffMembers = \App\Models\User::where('tenant_id', auth()->user()->tenant_id)
                                            ->whereIn('role', ['admin_tenant', 'staff_tenant'])
                                            ->where('id', '!=', $report->assigned_to)
                                            ->orderBy('name')
                                            ->get();
                                    @endphp
                                    <option value="">-- Pilih Staff --</option>
                                    @foreach($staffMembers as $staff)
                                        <option value="{{ $staff->id }}">{{ $staff->name }} ({{ $staff->getRoleDisplayName() }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit"
                                class="w-full px-4 py-2 bg-primary-500 text-white text-sm font-medium rounded-lg hover:bg-primary-600 transition-colors">
                                Tugaskan Ulang
                            </button>
                        </form>

                        <!-- Unassign Form -->
                        <form method="POST" action="{{ route('reports.unassign', $report) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                class="w-full px-4 py-2 bg-gray-100 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-200 transition-colors">
                                Hapus Penugasan
                            </button>
                        </form>
                    @else
                        <!-- Not Assigned - Assign Form -->
                        <p class="text-sm text-gray-500 mb-3">Aduan belum ditugaskan</p>
                        <form method="POST" action="{{ route('reports.assign', $report) }}">
                            @csrf
                            <div class="space-y-3">
                                <div>
                                    <label class="block text-sm text-gray-600 mb-2">Tugaskan ke:</label>
                                    <select name="assigned_to" required
                                        class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-primary-500">
                                        @php
                                            $staffMembers = \App\Models\User::where('tenant_id', auth()->user()->tenant_id)
                                                ->whereIn('role', ['admin_tenant', 'staff_tenant'])
                                                ->orderBy('name')
                                                ->get();
                                        @endphp
                                        <option value="">-- Pilih Staff --</option>
                                        @foreach($staffMembers as $staff)
                                            <option value="{{ $staff->id }}">{{ $staff->name }} ({{ $staff->getRoleDisplayName() }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="submit"
                                    class="w-full px-4 py-2 bg-primary-500 text-white text-sm font-medium rounded-lg hover:bg-primary-600 transition-colors">
                                    Tugaskan Aduan
                                </button>
                            </div>
                        </form>
                    @endif

                    @error('assigned_to')
                        <p class="text-red-500 text-xs mt-2">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <!-- Classification Card -->
            @php
                $aiReady = $report->ai_sentiment !== null || $report->ai_analysis !== null || $report->ai_summary !== null;
            @endphp
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6" id="ai-analysis-card">
                <h4 class="font-medium text-gray-900 mb-4 flex items-center gap-2">
                    <svg class="w-5 h-5 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                    Analisis AI
                </h4>

                <!-- Skeleton Loading State (while AI is processing) -->
                <div id="ai-analysis-skeleton" class="{{ $aiReady ? 'hidden' : '' }} space-y-4 animate-pulse">
                    <div class="pb-4 border-b border-gray-100">
                        <div class="h-3 w-28 bg-gray-200 rounded mb-2.5"></div>
                        <div class="bg-gray-50 p-3 rounded-lg border border-gray-100 space-y-2">
                            <div class="h-3 bg-gray-200 rounded w-full"></div>
                            <div class="h-3 bg-gray-200 rounded w-5/6"></div>
                            <div class="h-3 bg-gray-200 rounded w-2/3"></div>
                        </div>
                    </div>
                    <div class="flex items-center justify-between pb-4 border-b border-gray-100">
                        <div class="h-3 w-24 bg-gray-200 rounded"></div>
                        <div class="h-6 w-16 bg-gray-200 rounded-full"></div>
                    </div>
                    <div class="flex items-center justify-between pb-4 border-b border-gray-100">
                        <div class="h-3 w-20 bg-gray-200 rounded"></div>
                        <div class="h-6 w-16 bg-gray-200 rounded-full"></div>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="h-3 w-20 bg-gray-200 rounded"></div>
                        <div class="h-6 w-20 bg-gray-200 rounded-full"></div>
                    </div>
                    <p class="text-xs text-gray-400 text-center pt-1">Sedang menganalisis isi aduan dengan AI...</p>
                </div>

                <!-- Loaded AI Result -->
                <div id="ai-analysis-content" class="{{ $aiReady ? '' : 'hidden' }}">
                    <!-- Analysis Section -->
                    <div id="ai-summary-wrapper" class="{{ ($report->ai_analysis || $report->ai_summary) ? '' : 'hidden' }} mb-4 pb-4 border-b border-gray-100">
                        <p class="text-xs font-semibold text-gray-500 mb-2">Analisis kronologi</p>
                        <div id="ai-summary-text" class="text-sm text-gray-700 bg-primary-50/60 p-3 rounded-lg border border-primary-100 whitespace-pre-line">{{ $report->ai_analysis ?? $report->ai_summary }}</div>
                    </div>

                    <!-- Urgency Section -->
                    <div class="mb-4 pb-4 border-b border-gray-100">
                        <p class="text-xs font-semibold text-gray-500 mb-2">Tingkat urgensi</p>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600">AI Deteksi:</span>
                            <span id="ai-urgency-badge" class="inline-flex items-center px-2.5 py-1 rounded-full text-xs {{ $report->urgency === 'critical' ? 'font-semibold bg-red-100 text-red-800 border border-red-200' : ($report->urgency === 'high' ? 'font-semibold bg-amber-100 text-amber-800 border border-amber-200' : 'font-medium bg-gray-100 text-gray-700') }}">
                                {{ ucfirst($report->urgency ?? 'Normal') }}
                            </span>
                        </div>
                    </div>

                    <!-- Sentiment Section -->
                    <div class="mb-4 pb-4 border-b border-gray-100">
                        <p class="text-xs font-semibold text-gray-500 mb-2">Sentimen</p>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm text-gray-600">AI Deteksi:</span>
                            <span id="ai-sentiment-badge" class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium
                                @if($report->ai_sentiment === 'positif') bg-green-100 text-green-700
                                @elseif($report->ai_sentiment === 'negatif') bg-red-100 text-red-700
                                @else bg-gray-100 text-gray-700 @endif">
                                {{ ucfirst($report->ai_sentiment ?? 'Netral') }}
                            </span>
                        </div>
                    </div>

                    <!-- Category Section -->
                    <div>
                        <p class="text-xs font-semibold text-gray-500 mb-2">Kategori</p>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-600">AI Deteksi:</span>
                            <span id="ai-category-badge"
                                class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-primary-100 text-primary-700">
                                {{ ucfirst($report->ai_category ?? 'Tidak terdeteksi') }}
                            </span>
                        </div>
                    </div>

                    @if(\App\Services\DeveloperModeService::isEnabled())
                        @php $devDebug = \App\Services\DeveloperModeService::getAiDebug($report->id); @endphp
                        <div id="ai-dev-debug-box" class="{{ $devDebug ? '' : 'hidden' }} mt-4 pt-3 border-t border-dashed border-amber-300 text-xs bg-amber-50 text-amber-900 p-3 rounded-lg">
                            <p class="font-semibold mb-1">[Developer Mode] Status AI</p>
                            <p id="ai-dev-debug-text" class="font-mono break-words">
                                @if($devDebug)
                                    status={{ $devDebug['status'] ?? '-' }} | model={{ $devDebug['model'] ?? '-' }} | {{ $devDebug['duration_ms'] ?? 0 }}ms{{ !empty($devDebug['error']) ? ' | error: ' . $devDebug['error'] : '' }}
                                @endif
                            </p>
                        </div>
                    @endif
                </div>
            </div>

            @if(!$aiReady)
            <script>
                (function () {
                    let attempts = 0;
                    const maxAttempts = 40;
                    const statusUrl = "/reports/{{ $report->id }}/ai-status";

                    const pollAi = async () => {
                        attempts++;
                        try {
                            const res = await fetch(`${statusUrl}?_t=${Date.now()}`, {
                                cache: 'no-store',
                                credentials: 'same-origin',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            });
                            if (!res.ok) {
                                if (attempts < maxAttempts) setTimeout(pollAi, 2000);
                                return;
                            }
                            const data = await res.json();
                            if (data.ready) {
                                const cap = (s) => s ? s.charAt(0).toUpperCase() + s.slice(1) : '-';

                                if (data.ai_analysis) {
                                    document.getElementById('ai-summary-text').textContent = data.ai_analysis;
                                    document.getElementById('ai-summary-wrapper').classList.remove('hidden');
                                }

                                const urgEl = document.getElementById('ai-urgency-badge');
                                urgEl.textContent = cap(data.urgency);
                                urgEl.className = 'inline-flex items-center px-2.5 py-1 rounded-full text-xs ' + (
                                    data.urgency === 'critical'
                                        ? 'font-semibold bg-red-100 text-red-800 border border-red-200'
                                        : (data.urgency === 'high'
                                            ? 'font-semibold bg-amber-100 text-amber-800 border border-amber-200'
                                            : 'font-medium bg-gray-100 text-gray-700')
                                );

                                const sentEl = document.getElementById('ai-sentiment-badge');
                                sentEl.textContent = cap(data.ai_sentiment);
                                sentEl.className = 'inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium ' + (
                                    data.ai_sentiment === 'positif'
                                        ? 'bg-green-100 text-green-700'
                                        : (data.ai_sentiment === 'negatif'
                                            ? 'bg-red-100 text-red-700'
                                            : 'bg-gray-100 text-gray-700')
                                );

                                document.getElementById('ai-category-badge').textContent = cap(data.ai_category);

                                if (data.dev_debug) {
                                    const dbgBox = document.getElementById('ai-dev-debug-box');
                                    const dbgText = document.getElementById('ai-dev-debug-text');
                                    if (dbgBox && dbgText) {
                                        dbgText.textContent = `status=${data.dev_debug.status || '-'} | model=${data.dev_debug.model || '-'} | ${data.dev_debug.duration_ms || 0}ms${data.dev_debug.error ? ' | error: ' + data.dev_debug.error : ''}`;
                                        dbgBox.classList.remove('hidden');
                                    }
                                }

                                document.getElementById('ai-analysis-skeleton').classList.add('hidden');
                                document.getElementById('ai-analysis-content').classList.remove('hidden');
                                return;
                            }
                        } catch (e) {}

                        if (attempts < maxAttempts) {
                            setTimeout(pollAi, 1500);
                        }
                    };

                    setTimeout(pollAi, 800);
                })();
            </script>
            @endif

            <!-- Reporter Info -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h4 class="font-medium text-gray-900 mb-4">Pengirim</h4>
                <div class="flex items-center">
                    @if($report->is_anonymous)
                        <div class="w-10 h-10 rounded-full bg-gray-200 flex items-center justify-center mr-3">
                            <svg class="w-6 h-6 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                        <div>
                            <p class="font-medium text-gray-900">
                                @if(auth()->id() === $report->user_id)
                                    Anonim (Anda)
                                @else
                                    Pengguna Anonim
                                @endif
                            </p>
                            <p class="text-sm text-gray-500">Identitas disembunyikan</p>
                        </div>
                    @else
                        <div class="w-10 h-10 rounded-full bg-primary-100 flex items-center justify-center mr-3">
                            @if($report->user->avatar_url)
                                <img src="{{ $report->user->avatar_url }}" alt="{{ $report->user->name }}"
                                    class="w-10 h-10 rounded-full object-cover"
                                    onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode($report->user->name) }}&color=7F9CF5&background=EBF4FF'">
                            @else
                                <span
                                    class="text-primary-700 font-semibold">{{ strtoupper(substr($report->user->name, 0, 1)) }}</span>
                            @endif
                        </div>
                        <div>
                            <p class="font-medium text-gray-900">{{ $report->user->user_name ?? $report->user->name }}</p>
                            <p class="text-sm text-gray-500">{{ $report->user->getRoleDisplayName() }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Image Lightbox Modal --}}
    <div id="imageLightbox" class="fixed inset-0 bg-black bg-opacity-90 hidden items-center justify-center z-[9999]"
        onclick="closeImageModal(event)">
        <button onclick="closeImageModal(event)"
            class="absolute top-4 right-4 text-white hover:text-gray-300 transition-colors z-10">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
        <img id="lightboxImage" src="" alt="Lampiran"
            class="max-w-[90vw] max-h-[90vh] object-contain rounded-lg shadow-2xl" onclick="event.stopPropagation()">
    </div>

    <script>
        function openImageModal(url) {
            const modal = document.getElementById('imageLightbox');
            const img = document.getElementById('lightboxImage');
            img.src = url;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        function closeImageModal(event) {
            if (event) event.stopPropagation();
            const modal = document.getElementById('imageLightbox');
            modal.classList.remove('flex');
            modal.classList.add('hidden');
            document.body.style.overflow = '';
        }

        // Close on Escape key
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeImageModal();
            }
        });
    </script>
</x-layouts.app>