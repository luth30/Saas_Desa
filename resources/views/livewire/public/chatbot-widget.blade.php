{{-- Chatbot Widget - Floating assistant with modern chat panel --}}
{{-- Requirements: 11.1, 11.2, 11.3, 11.4, 11.5, 11.6, 11.7 --}}
<div x-data="chatbotPanel()"
     class="fixed bottom-6 right-6 z-50"
     x-on:click.outside="handleOutsideClick()">

    {{-- Chat Panel --}}
    <div x-show="open"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-4 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 scale-95"
         x-cloak
         class="mb-4 w-80 sm:w-96 rounded-2xl shadow-2xl border border-gray-200/60 overflow-hidden flex flex-col bg-white"
         style="max-height: 520px;">

        {{-- Header --}}
        <div class="px-4 py-3 flex items-center justify-between border-b border-white/10"
             style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color, var(--primary-color)));">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center">
                    <span class="material-symbols-outlined text-white text-[18px]">smart_toy</span>
                </div>
                <div>
                    <span class="text-sm font-semibold text-white block leading-tight">Asisten Desa</span>
                    <span class="text-[10px] text-white/70">Siap membantu Anda</span>
                </div>
            </div>
            <button type="button"
                    x-on:click="closePanel()"
                    class="w-10 h-10 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white/80 hover:text-white transition-all duration-200"
                    aria-label="Tutup chatbot">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        {{-- Messages Area --}}
        <div class="flex-1 overflow-y-auto p-4 space-y-4 bg-gray-50/50"
             style="min-height: 300px; max-height: 380px;"
             x-ref="chatMessages"
             x-on:chatbot-message-sent.window="$nextTick(() => { $refs.chatMessages.scrollTop = $refs.chatMessages.scrollHeight })">

            {{-- Welcome state when no messages --}}
            @if(count($messages) === 0)
                <div class="text-center py-6">
                    <div class="w-16 h-16 mx-auto rounded-full bg-gradient-to-br from-blue-50 to-indigo-50 flex items-center justify-center mb-3">
                        <span class="material-symbols-outlined text-[32px]" style="color: var(--primary-color);">forum</span>
                    </div>
                    <p class="text-sm font-medium text-gray-700">Halo! Ada yang bisa saya bantu?</p>
                    <p class="text-xs text-gray-400 mt-1">Tanyakan tentang layanan dan informasi desa</p>
                </div>
            @endif

            {{-- Message bubbles --}}
            @foreach($messages as $msg)
                @if($msg['type'] === 'user')
                    {{-- User message bubble --}}
                    <div class="flex justify-end">
                        <div class="max-w-[80%] px-4 py-2.5 rounded-2xl rounded-br-md text-sm text-white shadow-sm"
                             style="background-color: var(--primary-color);">
                            {{ $msg['text'] }}
                        </div>
                    </div>
                @else
                    {{-- Bot message bubble --}}
                    <div class="flex justify-start gap-2">
                        <div class="w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center shrink-0 mt-0.5">
                            <span class="material-symbols-outlined text-gray-500 text-[14px]">smart_toy</span>
                        </div>
                        <div class="max-w-[80%]">
                            <div class="px-4 py-2.5 rounded-2xl rounded-bl-md bg-white text-sm text-gray-800 shadow-sm border border-gray-100">
                                {{ $msg['text'] }}
                            </div>
                            @if($msg['confidence'] !== null && $msg['confidence'] > 0)
                                <span class="text-[10px] text-gray-400 ml-3 mt-1 inline-block">
                                    Keyakinan: {{ number_format($msg['confidence'] * 100, 0) }}%
                                </span>
                            @endif
                        </div>
                    </div>
                @endif
            @endforeach

            {{-- Typing indicator --}}
            <div x-show="isTyping" x-cloak class="flex justify-start gap-2">
                <div class="w-6 h-6 rounded-full bg-gray-200 flex items-center justify-center shrink-0 mt-0.5">
                    <span class="material-symbols-outlined text-gray-500 text-[14px]">smart_toy</span>
                </div>
                <div class="px-4 py-3 rounded-2xl rounded-bl-md bg-white shadow-sm border border-gray-100">
                    <div class="flex items-center gap-1">
                        <span class="w-2 h-2 bg-gray-400 rounded-full animate-bounce" style="animation-delay: 0ms;"></span>
                        <span class="w-2 h-2 bg-gray-400 rounded-full animate-bounce" style="animation-delay: 150ms;"></span>
                        <span class="w-2 h-2 bg-gray-400 rounded-full animate-bounce" style="animation-delay: 300ms;"></span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Input Area --}}
        <div class="border-t border-gray-100 p-3 bg-white">
            <form wire:submit="sendMessage"
                  x-on:submit="showTyping()"
                  class="flex items-center gap-2">
                <input type="text"
                       wire:model="message"
                       maxlength="500"
                       placeholder="Ketik pertanyaan Anda..."
                       class="flex-1 px-4 py-2.5 text-sm border border-gray-200 rounded-xl bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:border-transparent transition-all duration-200"
                       style="--tw-ring-color: var(--primary-color);"
                       autocomplete="off">
                <button type="submit"
                        class="w-11 h-11 flex items-center justify-center rounded-xl text-white shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-200 shrink-0"
                        style="background-color: var(--primary-color);"
                        aria-label="Kirim pesan">
                    <span class="material-symbols-outlined text-[20px]">send</span>
                </button>
            </form>
            <p class="text-[10px] text-gray-400 mt-1.5 text-center">
                Didukung oleh FAQ Desa &middot; {{ mb_strlen($message) }}/500
            </p>
        </div>
    </div>

    {{-- Floating Toggle Button --}}
    <button type="button"
            x-on:click="toggle()"
            class="w-14 h-14 rounded-full shadow-lg hover:shadow-xl flex items-center justify-center text-white transition-all duration-300 hover:-translate-y-1 hover:scale-105"
            style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color, var(--primary-color)));"
            aria-label="Buka chatbot">
        <span class="material-symbols-outlined text-[28px] transition-transform duration-300"
              x-bind:class="open ? 'rotate-90 scale-0 absolute' : 'rotate-0 scale-100'"
              x-show="!open">chat</span>
        <span class="material-symbols-outlined text-[28px] transition-transform duration-300"
              x-show="open"
              x-cloak>close</span>
    </button>
</div>
