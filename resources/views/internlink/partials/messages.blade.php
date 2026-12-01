@php
    $showInbox = request()->routeIs('student.messages', 'coordinator.messages', 'supervisor.messages')
        || request()->is('admin');
    $messageRoute = match ($user->role) {
        'student' => route('student.messages'),
        'coordinator' => route('coordinator.messages'),
        'supervisor' => route('supervisor.messages'),
        default => url('/admin'),
    };
@endphp

@if (! $showInbox && $user->role === 'supervisor')
    <section class="card message-dashboard-card" id="messages">
        <div class="card-heading">
            <div>
                <h2>Messages</h2>
                <p>Continue conversations with students and coordinators in your placements.</p>
                @if ($gmailConnection)
                    <p class="gmail-connection-status">Gmail connected as {{ $gmailConnection->email }}</p>
                @else
                    <p class="gmail-connection-status">Connect Gmail to prepare reply syncing.</p>
                @endif
            </div>
            <div class="gmail-connection-actions">
                <a class="button" href="{{ $messageRoute }}">Open messages</a>
                <a class="btn btn-ghost btn-sm" href="{{ route('google.redirect') }}">
                    {{ $gmailConnection ? 'Reconnect Gmail' : 'Connect Gmail' }}
                </a>
            </div>
        </div>
    </section>
@else
    <section class="messages-app" id="messages" data-presence-url="{{ route('messages.presence') }}">
        @if ($hasMessageContacts)
            <div class="messages-layout">
                <aside class="messages-sidebar" aria-label="Chats and contacts">
                    <div class="messages-sidebar-heading">
                        <h1>Chats</h1>
                        <span>{{ $contacts->count() }}</span>
                    </div>

                    <form method="GET" action="{{ $messageRoute }}" class="messages-search">
                        <label class="sr-only" for="contact-search">Search contacts</label>
                        <input
                            id="contact-search"
                            type="search"
                            name="contact_search"
                            maxlength="100"
                            value="{{ $contactSearch }}"
                            placeholder="Search people or roles"
                        >
                        <input type="hidden" name="filter" value="{{ $messageFilter }}">
                        <button class="btn btn-ghost btn-sm" type="submit">Search</button>
                    </form>

                    <nav class="messages-filters" aria-label="Filter chats">
                        <a
                            @class(['is-active' => $messageFilter === 'all'])
                            href="{{ $messageRoute }}?filter=all&amp;contact_search={{ urlencode($contactSearch) }}"
                        >All</a>
                        <a
                            @class(['is-active' => $messageFilter === 'unread'])
                            href="{{ $messageRoute }}?filter=unread&amp;contact_search={{ urlencode($contactSearch) }}"
                        >Unread</a>
                    </nav>

                    <div class="messages-contact-list">
                        @forelse ($contacts as $contact)
                            @php($summary = $messageSummaries[$contact->id])
                            @php($isOnline = $contact->last_seen_at && $contact->last_seen_at->isAfter(now()->subMinutes(5)))
                            <a
                                @class(['messages-contact', 'is-active' => $activeContact?->id === $contact->id])
                                href="{{ $messageRoute }}?contact={{ $contact->id }}&amp;filter={{ $messageFilter }}&amp;contact_search={{ urlencode($contactSearch) }}"
                                @if ($activeContact?->id === $contact->id) aria-current="page" @endif
                            >
                                <span class="messages-avatar" aria-hidden="true">{{ collect(explode(' ', trim($contact->name)))->map(fn ($part) => strtoupper(substr($part, 0, 1)))->take(2)->implode('') }}</span>
                                <span class="messages-contact-copy">
                                    <span class="messages-contact-heading">
                                        <strong>{{ $contact->name }}</strong>
                                        @if ($summary['last_message_at'])
                                            <time datetime="{{ $summary['last_message_at']->toIso8601String() }}">{{ $summary['last_message_at']->format('M j') }}</time>
                                        @endif
                                    </span>
                                    <span class="messages-contact-role">{{ ucfirst($contact->role) }}</span>
                                    <span class="messages-contact-preview">{{ $summary['last_message'] }}</span>
                                </span>
                                <span class="messages-contact-status">
                                    <span @class(['presence-indicator', 'is-online' => $isOnline]) aria-hidden="true"></span>
                                    <span class="sr-only">{{ $isOnline ? 'Online' : 'Offline' }}</span>
                                    @if ($summary['unread_count'] > 0)
                                        <span class="unread-count" aria-label="{{ $summary['unread_count'] }} unread messages">{{ $summary['unread_count'] }}</span>
                                    @endif
                                </span>
                            </a>
                        @empty
                            <p class="messages-list-empty">
                                @if ($messageFilter === 'unread')
                                    No unread conversations.
                                @else
                                    No contacts match your search.
                                    <a href="{{ $messageRoute }}">Clear search</a>
                                @endif
                            </p>
                        @endforelse
                    </div>
                </aside>

                <section class="messages-conversation" aria-label="Conversation">
                    @if ($activeContact)
                        <div class="message-thread" aria-live="polite">
                            @forelse ($messages as $message)
                                <article @class(['message', 'message-own' => $message->sender_id === $user->id])>
                                    <strong class="message-sender">{{ $message->sender_id === $user->id ? 'You' : $message->sender->name }}</strong>
                                    @if ($message->body !== '')
                                        <p>{{ $message->body }}</p>
                                    @endif
                                    @if ($message->attachment_path)
                                        <a class="message-attachment" href="{{ route('messages.attachment', $message) }}">
                                            Download {{ $message->attachment_name }}
                                        </a>
                                    @endif
                                    <div class="message-meta">
                                        <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('M j, Y g:i A') }}</time>
                                        @if ($message->sender_id === $user->id)
                                            <span class="message-read-status">{{ $message->read_at ? 'Read' : 'Sent' }}</span>
                                        @endif
                                    </div>
                                    <form method="POST" action="{{ route('messages.reactions.toggle', $message) }}" class="message-reactions">
                                        @csrf
                                        @foreach (['👍', '❤️', '😂', '😮', '👏'] as $emoji)
                                            @php($reactors = $message->reactions->filter(fn ($reactor) => $reactor->pivot->emoji === $emoji))
                                            <button
                                                type="submit"
                                                name="emoji"
                                                value="{{ $emoji }}"
                                                aria-label="React with {{ $emoji }}"
                                                aria-pressed="{{ $reactors->contains('id', $user->id) ? 'true' : 'false' }}"
                                                title="React with {{ $emoji }}"
                                            >{{ $emoji }}@if ($reactors->isNotEmpty()) <span>{{ $reactors->count() }}</span>@endif</button>
                                        @endforeach
                                    </form>
                                </article>
                            @empty
                                <p class="messages-empty-thread">No messages here yet. Send the first message below.</p>
                            @endforelse
                        </div>

                        <form method="POST" action="{{ route('messages.store') }}" class="message-compose" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="recipient_id" value="{{ $activeContact->id }}">
                            <label class="sr-only" for="message-body">Message {{ $activeContact->name }}</label>
                            <textarea id="message-body" name="body" rows="3" maxlength="5000" placeholder="Write a message..." required>{{ old('body') }}</textarea>
                            <div class="message-compose-footer">
                                <label class="message-attachment-picker">
                                    <span>Attach file</span>
                                    <input
                                        type="file"
                                        name="attachment"
                                        accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.png,.jpg,.jpeg,.jfif,.gif,.webp"
                                    >
                                </label>
                                <small>PDF, Office files, text, or images up to 10 MB.</small>
                                <button class="button" type="submit">Send</button>
                            </div>
                        </form>
                    @else
                        <div class="messages-empty-state">
                            <span class="messages-empty-icon" aria-hidden="true">✉</span>
                            <h2>{{ $messageFilter === 'unread' ? 'You are all caught up' : 'Choose a conversation' }}</h2>
                            <p>{{ $messageFilter === 'unread' ? 'There are no unread conversations.' : 'Select someone from your chats to start messaging.' }}</p>
                        </div>
                    @endif
                </section>
            </div>
        @else
            <div class="messages-empty-state">
                <span class="messages-empty-icon" aria-hidden="true">✉</span>
                <h2>No contacts yet</h2>
                <p>Classmates, coordinators, and deployed placement supervisors appear here when you are connected.</p>
            </div>
        @endif
    </section>

    @if ($showInbox)
        <script>
            const messagesRoot = document.getElementById('messages');
            const messageThread = document.querySelector('.message-thread');

            if (messageThread) {
                messageThread.scrollTop = messageThread.scrollHeight;
            }

            const updateMessagePresence = async () => {
                const response = await fetch(messagesRoot.dataset.presenceUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                });

                if (!response.ok) {
                    console.error('Unable to update messaging presence:', response.status);
                }
            };

            if (document.visibilityState === 'visible') {
                updateMessagePresence();
            }

            window.setInterval(() => {
                if (document.visibilityState === 'visible') {
                    updateMessagePresence();
                }
            }, 60000);

            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    updateMessagePresence();
                }
            });
        </script>
    @endif
@endif
