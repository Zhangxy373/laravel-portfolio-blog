<div class="flex gap-4" id="comment-{{ $comment->id }}">
    <div class="flex-shrink-0">
        <div class="w-10 h-10 rounded-full bg-primary-100 dark:bg-primary-900 flex items-center justify-center text-primary-600 dark:text-primary-400 font-medium">
            {{ strtoupper(substr($comment->user->name, 0, 1)) }}
        </div>
    </div>
    <div class="flex-grow">
        <div class="flex items-center gap-2 mb-1">
            <span class="font-medium text-gray-900 dark:text-white">{{ $comment->user->name }}</span>
            <time class="text-sm text-gray-500 dark:text-gray-400" datetime="{{ $comment->created_at->toISOString() }}">
                {{ $comment->created_at->diffForHumans() }}
            </time>
        </div>
        <p class="text-gray-700 dark:text-gray-300 mb-2">{{ $comment->body }}</p>
        <div class="flex items-center gap-4">
            @auth
                @if(auth()->user()->hasVerifiedEmail())
                    <button onclick="toggleReplyForm({{ $comment->id }})" class="text-sm text-gray-500 dark:text-gray-400 hover:text-primary-600 dark:hover:text-primary-400">
                        {{ __('Reply') }}
                    </button>
                @endif
                @if(auth()->user()->id === $comment->user_id || auth()->user()->isEditor())
                    <form action="{{ route('comments.destroy', ['locale' => $locale, 'comment' => $comment->id]) }}" method="POST" class="inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" onclick="return confirm('{{ __('Are you sure?') }}')" class="text-sm text-red-500 hover:text-red-600">
                            {{ __('Delete') }}
                        </button>
                    </form>
                @endif
            @endauth
        </div>

        <div id="reply-form-{{ $comment->id }}" class="hidden mt-4">
            <form action="{{ route('comments.store', ['locale' => $locale]) }}" method="POST">
                @csrf
                <input type="hidden" name="content_id" value="{{ $contentId }}">
                <input type="hidden" name="parent_id" value="{{ $comment->id }}">
                <textarea name="body" rows="2" required minlength="2" maxlength="2000"
                          placeholder="{{ __('Write a reply...') }}"
                          class="w-full px-3 py-2 bg-gray-100 dark:bg-gray-800 border-0 rounded-lg focus:ring-2 focus:ring-primary-500 resize-none text-sm"></textarea>
                <div class="mt-2 flex justify-end gap-2">
                    <button type="button" onclick="toggleReplyForm({{ $comment->id }})" class="px-4 py-1.5 text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="px-4 py-1.5 bg-primary-600 text-white text-sm font-medium rounded-lg hover:bg-primary-700">
                        {{ __('Reply') }}
                    </button>
                </div>
            </form>
        </div>

        @if($comment->approvedReplies->isNotEmpty())
            <div class="mt-4 space-y-4 pl-4 border-l-2 border-gray-200 dark:border-gray-700">
                @foreach($comment->approvedReplies as $reply)
                    <div class="flex gap-3">
                        <div class="flex-shrink-0">
                            <div class="w-8 h-8 rounded-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center text-gray-600 dark:text-gray-400 text-sm font-medium">
                                {{ strtoupper(substr($reply->user->name, 0, 1)) }}
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <span class="font-medium text-gray-900 dark:text-white text-sm">{{ $reply->user->name }}</span>
                                <time class="text-xs text-gray-500 dark:text-gray-400">{{ $reply->created_at->diffForHumans() }}</time>
                            </div>
                            <p class="text-gray-700 dark:text-gray-300 text-sm">{{ $reply->body }}</p>
                            @auth
                                @if(auth()->user()->id === $reply->user_id || auth()->user()->isEditor())
                                    <form action="{{ route('comments.destroy', ['locale' => $locale, 'comment' => $reply->id]) }}" method="POST" class="inline mt-1">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" onclick="return confirm('{{ __('Are you sure?') }}')" class="text-xs text-red-500 hover:text-red-600">
                                            {{ __('Delete') }}
                                        </button>
                                    </form>
                                @endif
                            @endauth
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

@once
@push('scripts')
<script>
    function toggleReplyForm(commentId) {
        const form = document.getElementById(`reply-form-${commentId}`);
        form.classList.toggle('hidden');
    }
</script>
@endpush
@endonce
