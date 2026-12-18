<script setup>
import DirectorySearch from './DirectorySearch.vue';
import PortalCards from './PortalCards.vue';

const { page } = defineProps({
    home: String, page: Object, statistics: Array, services: Array, serviceTitle: String, directory: Object,
});
const brand = 'OklikStat';
const position = page.title.indexOf(brand);
</script>

<template>
    <template v-if="directory">
        <section class="hero" id="tentang">
            <img class="scene" :src="page.image" :alt="page.alt ?? ''" fetchpriority="high">
            <div class="intro">
                <h1 :aria-label="page.title">
                    <template v-if="position >= 0">
                        {{ page.title.slice(0, position) }}<span class="word"><span aria-hidden="true"><span
                            v-for="(letter, index) in brand" :key="index">{{ letter }}</span></span></span>{{ page.title.slice(position + brand.length) }}
                    </template>
                    <template v-else>{{ page.title }}</template>
                </h1>
                <p>
                    <span v-for="(line, index) in page.body?.split('\n')" :key="index">{{ line }}
                        <svg v-if="index === 3" class="inline size-5" aria-hidden="true"><use href="#icon-cursor"/></svg>
                    </span>
                </p>
                <button class="searchbox search-trigger" aria-haspopup="dialog" aria-controls="directory-dialog" type="button">
                    {{ page.search_placeholder ?? 'Cari data statistik...' }}
                    <span><svg class="size-6" aria-hidden="true"><use href="#icon-search"/></svg></span>
                </button>
            </div>
            <a href="#hasil" class="down" aria-label="Telusuri data statistik">
                <svg class="size-6" aria-hidden="true"><use href="#icon-chevron-down"/></svg>
            </a>
        </section>
        <section class="wrap directory" id="hasil" :aria-label="page.section_label ?? 'Data statistik'">
            <DirectorySearch :initial="directory" :home="home" :title="page.search_title" />
            <PortalCards :items="statistics" />
        </section>
        <section id="layanan">
            <div class="wrap">
                <h2>{{ serviceTitle }}</h2>
                <PortalCards :items="services" />
            </div>
        </section>
    </template>
    <section v-else class="wrap detail">
        <a class="link" :href="home">Beranda</a>
        <h1>{{ page.title }}</h1>
        <p class="whitespace-pre-line">{{ page.body }}</p>
        <img v-if="page.image" class="my-6 max-h-80" :alt="page.alt ?? ''" :src="page.image">
        <p v-for="(choice, index) in page.choices" :key="index">{{ choice }}</p>
    </section>
</template>
