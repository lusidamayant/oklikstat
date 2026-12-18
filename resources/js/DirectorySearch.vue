<script setup>
import { nextTick, onMounted, onUnmounted, ref } from 'vue';

const { initial, home, title } = defineProps({ initial: Object, home: String, title: String });
const params = new URLSearchParams(location.search);
const query = ref(params.get('q') ?? '');
const kind = ref(selectedKind(params));
const results = ref(initial);
const loading = ref(false);
const failed = ref(false);
const list = ref(null);
const sharedSearch = ['q', 'jenis', 'page'].some(key => params.has(key));
let timer;
let request;
let requestedPage = initial.page;

function selectedKind(params) {
    const value = params.get('jenis');
    return Object.hasOwn(initial.types, value) ? value : '';
}

function searchUrl(base, page) {
    const url = new URL(base);
    const filters = { q: query.value, jenis: kind.value, page: page > 1 ? page : '' };
    for (const [key, value] of Object.entries(filters)) {
        if (value) url.searchParams.set(key, value);
        else url.searchParams.delete(key);
    }
    return url;
}

function cancel() {
    clearTimeout(timer);
    request?.abort();
}

function scheduleSearch() {
    cancel();
    failed.value = false;
    loading.value = true;
    timer = setTimeout(() => search(), 300);
}

async function search(page = 1, historyMode = 'replaceState') {
    cancel();
    requestedPage = page;
    const controller = new AbortController();
    request = controller;
    loading.value = true;
    failed.value = false;
    try {
        const response = await fetch(searchUrl(initial.endpoint, page), {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        });
        if (!response.ok) throw new Error('Search failed');
        const { data } = await response.json();
        if (controller.signal.aborted) return;
        results.value = data;
        history[historyMode](history.state, '', searchUrl(location.href, data.page));
        await nextTick();
        list.value.scrollTop = 0;
    } catch {
        if (!controller.signal.aborted) failed.value = true;
    } finally {
        if (!controller.signal.aborted) loading.value = false;
    }
}

function clearFilters() {
    query.value = '';
    kind.value = '';
    search();
}

function restoreFilters() {
    const current = new URLSearchParams(location.search);
    query.value = current.get('q') ?? '';
    kind.value = selectedKind(current);
    search(Number(current.get('page')) || 1);
}

onMounted(() => window.addEventListener('popstate', restoreFilters));
onUnmounted(() => {
    cancel();
    window.removeEventListener('popstate', restoreFilters);
});
</script>

<template>
    <dialog id="directory-dialog" aria-labelledby="directory-title" :open="sharedSearch">
        <div class="search-panel">
            <div class="search-heading">
                <h2 id="directory-title">{{ title ?? 'Cari data statistik' }}</h2>
                <button type="button" aria-label="Tutup pencarian" data-close-search>
                    <svg class="size-6" aria-hidden="true"><use href="#icon-x-mark"/></svg>
                </button>
            </div>
            <form method="get" :action="home + '#hasil'" @submit.prevent="query = query.trim(); search()">
                <div class="search-tools">
                    <input v-model="query" class="field" type="search" name="q" aria-label="Kata kunci"
                        placeholder="Ketik kata kunci..." autocomplete="off" @input="scheduleSearch">
                    <button class="btn">Cari</button>
                </div>
                <div class="result-summary">
                    <div class="category">
                        <svg class="size-4" aria-hidden="true"><use href="#icon-funnel"/></svg>
                        <select v-model="kind" name="jenis" aria-label="Jenis konten" @change="search()">
                            <option value="">Semua jenis</option>
                            <option v-for="(label, key) in initial.types" :key="key" :value="key">{{ label }}</option>
                        </select>
                        <svg class="size-4" aria-hidden="true"><use href="#icon-chevron-down"/></svg>
                    </div>
                    <span role="status" aria-live="polite">
                        <template v-if="loading">Memuat&hellip;</template>
                        <template v-else-if="!failed">{{ results.total ? results.total + ' hasil' : 'Tidak ada hasil' }}</template>
                    </span>
                    <a class="link" :href="home + '#hasil'" @click.prevent="clearFilters">Hapus filter</a>
                </div>
            </form>
            <p v-if="failed" role="alert">Pencarian gagal. <button class="link" @click="search(requestedPage)">Coba lagi</button></p>
            <div ref="list" class="result-list" :aria-busy="loading">
                <a v-for="item in results.items" :key="item.slug" class="result-row" :href="item.href">
                    <span><strong>{{ item.title }}</strong><small>{{ initial.types[item.kind] }} &middot; {{ item.summary }}</small></span>
                    <svg class="size-5" aria-hidden="true"><use href="#icon-arrow-up-right"/></svg>
                </a>
                <p v-if="!results.total && !loading && !failed" class="py-5">Coba kata lain,
                    <a class="link" :href="initial.bps">kunjungi BPS</a> atau <a class="link" href="#bantuan">hubungi PST</a>.</p>
                <nav v-if="results.pages > 1" aria-label="Halaman hasil">
                    <a v-for="number in results.pages" :key="number" class="btn" :class="{ 'outline-btn': results.page !== number }"
                        :href="searchUrl(home + '#hasil', number).href" :aria-current="results.page === number ? 'page' : null"
                        @click.prevent="search(number, 'pushState')">{{ number }}</a>
                </nav>
            </div>
        </div>
    </dialog>
</template>
