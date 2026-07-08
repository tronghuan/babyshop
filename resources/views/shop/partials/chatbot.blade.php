{{-- Chatbot AI nổi ở góc phải --}}
<div x-data="chatWidget()" class="fixed bottom-5 right-5 z-50">
    {{-- Nút mở --}}
    <button x-show="!open" @click="open=true; $nextTick(()=>scroll())"
            class="w-14 h-14 rounded-full bg-pink-500 text-white text-2xl shadow-lg hover:bg-pink-600 flex items-center justify-center">
        💬
    </button>

    {{-- Khung chat --}}
    <div x-show="open" x-cloak
         class="w-[92vw] max-w-sm h-[70vh] bg-white rounded-2xl shadow-2xl border border-gray-100 flex flex-col overflow-hidden">
        <div class="bg-gradient-to-r from-pink-500 to-sky-500 text-white px-4 py-3 flex items-center justify-between">
            <div class="font-semibold">🍼 Trợ lý Babyshop</div>
            <button @click="open=false" class="text-white/90 hover:text-white text-xl leading-none">×</button>
        </div>

        <div x-ref="body" class="flex-1 overflow-y-auto p-3 space-y-3 bg-pink-50/40">
            <template x-for="(m, i) in messages" :key="i">
                <div :class="m.role === 'user' ? 'text-right' : 'text-left'">
                    <div class="inline-block max-w-[85%] rounded-2xl px-3 py-2 text-sm whitespace-pre-line"
                         :class="m.role === 'user' ? 'bg-pink-500 text-white' : 'bg-white border border-gray-100 text-gray-700'"
                         x-text="m.text"></div>
                    <template x-if="m.sources && m.sources.length">
                        <div class="mt-1 space-y-0.5">
                            <template x-for="s in m.sources" :key="s.url || s.label">
                                <a :href="s.url" class="block text-xs text-sky-600 hover:underline" x-text="'→ ' + s.label"></a>
                            </template>
                        </div>
                    </template>
                </div>
            </template>
            <div x-show="sending" class="text-left text-xs text-gray-400">Đang trả lời…</div>
        </div>

        <form @submit.prevent="send()" class="p-2 border-t border-gray-100 flex gap-2">
            <input x-model="input" type="text" placeholder="Nhập câu hỏi…"
                   class="flex-1 rounded-full border-gray-200 text-sm px-4 py-2 focus:border-pink-300 focus:ring-pink-200">
            <button type="submit" :disabled="sending"
                    class="bg-pink-500 text-white rounded-full w-10 h-10 flex items-center justify-center hover:bg-pink-600 disabled:opacity-50">➤</button>
        </form>
    </div>
</div>
