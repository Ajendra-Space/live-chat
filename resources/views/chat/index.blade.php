<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Chat with {{ $partner?->name ?? 'Partner' }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 grid grid-cols-1 gap-4">
            <div class="bg-white shadow-sm sm:rounded-lg p-4 flex flex-col h-[70vh]">
                <div id="messages" class="flex-1 overflow-y-auto space-y-2 mb-4 border rounded p-3 bg-white">
                    @foreach ($messages as $message)
                        <div class="flex {{ $message->sender_id === auth()->id() ? 'justify-end' : 'justify-start' }}">
                            <div class="max-w-xs rounded px-3 py-2 text-sm border border-gray-300 bg-white text-black">
                                <div class="font-semibold">
                                    {{ $message->sender->name }}
                                    <span class="text-xs font-normal opacity-75">
                                        {{ $message->created_at->format('H:i') }}
                                    </span>
                                </div>
                                <div>{{ $message->message }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <form id="chat-form" class="flex gap-2 mt-2">
                    @csrf
                    <input
                        id="chat-input"
                        type="text"
                        name="message"
                        class="flex-1 border rounded px-3 py-2 text-sm"
                        placeholder="Type a message...">
                    <button
                        type="submit"
                        class="px-4 py-2 bg-blue-600 text-white rounded text-sm hover:bg-blue-700">
                        Send
                    </button>
                </form>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-4">
                <h3 class="font-semibold mb-2 text-gray-800 text-sm uppercase tracking-wide">Upload files (max 3)</h3>
                <form id="upload-form" class="space-y-3 border border-dashed border-gray-400 rounded p-3 bg-gray-50">
                    @csrf
                    <input id="file-input" type="file" name="files[]" multiple accept=".pdf,.jpg,.jpeg,.png,.docx"
                        class="text-sm w-full border rounded px-2 py-1 bg-white">
                    <button
                        type="submit"
                        class="w-full px-4 py-3 bg-black text-white font-semibold rounded text-sm hover:bg-gray-900 bg-blue-600"
                        style="color: #fff !important; width: auto;">
                        UPLOAD FILES
                    </button>
                </form>

                <div id="upload-list" class="mt-4 space-y-2 text-sm"></div>
            </div>
        </div>
    </div>

    <script>
        const authUserId = {{ auth()->id() }};

        // Handle sending messages via AJAX
        document.getElementById('chat-form').addEventListener('submit', function (e) {
            e.preventDefault();
            const input = document.getElementById('chat-input');
            const message = input.value.trim();
            if (!message) return;

            fetch('{{ route('chat.send') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ message })
            })
            .then(res => res.json())
            .then(data => {
                if (data?.message) {
                    appendMessage(data.message, true);
                    input.value = '';
                }
            });
        });

        function appendMessage(msg, isOwn) {
            const container = document.getElementById('messages');
            const wrapper = document.createElement('div');
            wrapper.className = 'flex ' + (isOwn ? 'justify-end' : 'justify-start');

            const bubble = document.createElement('div');
            bubble.className = 'max-w-xs rounded px-3 py-2 text-sm border border-gray-300 bg-white text-black';

            const header = document.createElement('div');
            header.className = 'font-semibold';
            header.textContent = msg.sender_name + ' ';

            const timeSpan = document.createElement('span');
            timeSpan.className = 'text-xs font-normal opacity-75';
            timeSpan.textContent = msg.created_at ?? '';
            header.appendChild(timeSpan);

            const body = document.createElement('div');
            body.textContent = msg.message;

            bubble.appendChild(header);
            bubble.appendChild(body);
            wrapper.appendChild(bubble);
            container.appendChild(wrapper);

            container.scrollTop = container.scrollHeight;
        }

        // Subscribe to broadcast channel
        if (window.Echo) {
            window.Echo.private('chat')
                .listen('MessageSent', (e) => {
                    // Avoid duplicating your own message (already appended on send)
                    if (e.sender_id === authUserId) return;
                    appendMessage({
                        id: e.id,
                        sender_id: e.sender_id,
                        receiver_id: e.receiver_id,
                        message: e.message,
                        sender_name: e.sender_name,
                        created_at: e.created_at,
                    }, false);
                });
        }

        // File upload with per-file progress
        document.getElementById('upload-form').addEventListener('submit', function (e) {
            e.preventDefault();
            const input = document.getElementById('file-input');
            const files = Array.from(input.files);
            if (files.length === 0) return;
            if (files.length > 3) {
                alert('You can upload up to 3 files only.');
                return;
            }

            const list = document.getElementById('upload-list');
            list.innerHTML = '';

            files.forEach((file, index) => {
                const item = document.createElement('div');
                item.className = 'border rounded p-2';

                const label = document.createElement('div');
                label.textContent = file.name;

                const progressBarContainer = document.createElement('div');
                progressBarContainer.className = 'w-full bg-gray-200 rounded h-2 mt-1';
                const progressBar = document.createElement('div');
                progressBar.className = 'bg-blue-500 h-2 rounded';
                progressBar.style.width = '0%';
                progressBarContainer.appendChild(progressBar);

                const status = document.createElement('div');
                status.className = 'text-xs mt-1 text-gray-600';
                status.textContent = 'Pending';

                item.appendChild(label);
                item.appendChild(progressBarContainer);
                item.appendChild(status);
                list.appendChild(item);

                const formData = new FormData();
                formData.append('files[0]', file);

                const xhr = new XMLHttpRequest();
                xhr.open('POST', '{{ route('upload.store') }}', true);
                xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));

                xhr.upload.addEventListener('progress', function (event) {
                    if (event.lengthComputable) {
                        const percent = Math.round((event.loaded / event.total) * 100);
                        progressBar.style.width = percent + '%';
                    }
                });

                xhr.onload = function () {
                    if (xhr.status >= 200 && xhr.status < 300) {
                        status.textContent = 'Upload successful';
                        status.classList.remove('text-gray-600');
                        status.classList.add('text-green-600');
                    } else {
                        status.textContent = 'Upload failed';
                        status.classList.remove('text-gray-600');
                        status.classList.add('text-red-600');
                    }
                };

                xhr.onerror = function () {
                    status.textContent = 'Upload failed';
                    status.classList.remove('text-gray-600');
                    status.classList.add('text-red-600');
                };

                xhr.send(formData);
            });
        });
    </script>
</x-app-layout>


