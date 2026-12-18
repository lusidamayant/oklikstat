<script setup>
defineProps({ items: Array });
</script>

<template>
    <div class="cards">
        <a v-for="item in items" :key="item.slug" class="topic" :href="item.href">
            <span class="tile">
                <img v-if="item.image" loading="lazy" :src="item.image" width="64" height="64" :alt="item.alt ?? ''">
                <svg v-else class="size-9" aria-hidden="true"><use href="#icon-chart-bar"/></svg>
            </span>
            <strong>{{ item.title }}</strong>
            <span class="grow">{{ item.body }}</span>
            <time v-if="item.date">{{ item.date }}</time>
            <span class="visit">{{ item.pdf ? 'Buka PDF' : 'Telusuri Website' }} <svg class="size-4" aria-hidden="true"><use href="#icon-arrow-up-right"/></svg></span>
        </a>
    </div>
</template>
