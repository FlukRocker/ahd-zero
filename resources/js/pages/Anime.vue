<script setup lang="ts">
import AdsBanner, {
    type BannerItem,
} from '@/components/ahd/AdsBanner.vue';
import AhdIcon from '@/components/ahd/AhdIcon.vue';
import Rail from '@/components/ahd/Rail.vue';
import SectionHeader from '@/components/ahd/SectionHeader.vue';
import CommentSection from '@/components/comments/CommentSection.vue';
import { useAutoReveal } from '@/composables/useReveal';
import { useSeo } from '@/composables/useSeo';
import FrontLayout from '@/layouts/FrontLayout.vue';
import { toCardItems, type AnimeRecord } from '@/lib/animeCard';
import { breadcrumbJsonLd, tvSeriesJsonLd } from '@/lib/schema';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

interface EpisodeRef {
    list_id: number;
    list_title: string;
    uuid?: string | null;
}

interface GenreRef {
    id: number;
    name: string;
    name_th?: string | null;
    slug?: string | null;
}

interface AnimeDetail extends AnimeRecord {
    cat_desc?: string | null;
    banner_original?: string | null;
    cat_update_iso?: string | null;
    anime_slug?: string | null;
    genres?: GenreRef[];
    episode_list?: EpisodeRef[];
    series_anime?: AnimeRecord[];
}

const props = defineProps<{
    anime: AnimeDetail;
    adsBanners?: BannerItem[];
}>();

const firstEp = computed(() => props.anime.episode_list?.[0]);
const heroImg = computed(
    () =>
        props.anime.banner_md ||
        props.anime.banner_original ||
        props.anime.cat_image ||
        '',
);

const seriesCards = computed(() => toCardItems(props.anime.series_anime));

useSeo(() => ({
    title: props.anime.cat_title,
    description: (
        props.anime.cat_desc ?? `ดู ${props.anime.cat_title} ออนไลน์`
    ).slice(0, 200),
    image: props.anime.cat_image ?? undefined,
    type: 'video.tv_show',
    schema: [
        tvSeriesJsonLd({
            name: props.anime.cat_title,
            description: props.anime.cat_desc,
            image: props.anime.cat_image,
            url: `/anime/${props.anime.cat_id}`,
            numberOfEpisodes: props.anime.episodes,
            genre: props.anime.genres?.map((g) => g.name),
        }),
        breadcrumbJsonLd([
            { name: 'หน้าแรก', url: '/' },
            {
                name: props.anime.cat_title,
                url: `/anime/${props.anime.cat_id}`,
            },
        ]),
    ],
}));

useAutoReveal();
</script>

<template>
    <Head :title="anime.cat_title" />
    <FrontLayout>
        <section
            v-if="adsBanners && adsBanners.length"
            class="mx-auto mt-6 max-w-[1440px] px-6 lg:px-10"
        >
            <AdsBanner :banners="adsBanners" />
        </section>

        <section class="relative overflow-hidden">
            <div v-if="heroImg" class="absolute inset-0">
                <img
                    :src="heroImg"
                    class="h-full w-full object-cover opacity-60"
                    :alt="anime.cat_title"
                />
                <div class="grad-hero" />
            </div>
            <div
                class="relative mx-auto grid max-w-[1440px] grid-cols-12 gap-8 px-6 pt-28 pb-16 lg:px-10"
            >
                <div class="col-span-12 md:col-span-4 lg:col-span-3">
                    <div
                        class="poster-card"
                        style="box-shadow: 0 40px 80px -30px rgba(0, 0, 0, 0.5)"
                    >
                        <img
                            v-if="anime.cover_md || anime.cat_image"
                            :src="anime.cover_md ?? anime.cat_image ?? ''"
                            :alt="anime.cat_title"
                        />
                    </div>
                </div>
                <div class="col-span-12 md:col-span-8 lg:col-span-9">
                    <div
                        v-if="anime.anime_type"
                        class="mb-3 font-mono text-[11px] tracking-[0.25em] uppercase"
                        style="color: hsl(var(--fg-muted))"
                    >
                        {{ anime.anime_type }}
                    </div>
                    <h1
                        class="font-display mb-4 leading-[0.95] italic"
                        style="
                            font-size: clamp(42px, 6vw, 72px);
                            text-wrap: balance;
                        "
                    >
                        {{ anime.cat_title }}
                    </h1>
                    <div class="mb-6 flex flex-wrap items-center gap-3">
                        <span
                            v-if="anime.anime_status"
                            class="chip chip-accent font-mono"
                            >{{ anime.anime_status }}</span
                        >
                        <span v-if="anime.episodes" class="chip font-mono"
                            >{{ anime.episodes }} EP</span
                        >
                    </div>

                    <div
                        v-if="anime.cat_desc"
                        class="anime-desc mb-6 max-w-3xl text-[15px]"
                        style="color: hsl(var(--fg-muted))"
                        v-html="anime.cat_desc"
                    />

                    <div class="mb-8 flex flex-wrap items-center gap-3">
                        <Link
                            v-if="firstEp"
                            :href="`/anime/${anime.cat_id}/episode/${firstEp.list_id}`"
                            class="btn btn-primary"
                        >
                            <AhdIcon name="play" :size="14" /> ดูตอนนี้
                        </Link>
                        <button class="btn btn-ghost" type="button">
                            <AhdIcon name="plus" :size="14" /> เพิ่มในรายการ
                        </button>
                    </div>

                    <dl
                        v-if="anime.genres && anime.genres.length"
                        class="text-[13px]"
                        style="color: hsl(var(--fg-muted))"
                    >
                        <dt
                            class="font-mono text-[10px] tracking-widest uppercase opacity-70"
                        >
                            หมวดหมู่
                        </dt>
                        <dd class="mt-1 flex flex-wrap gap-2">
                            <span
                                v-for="g in anime.genres"
                                :key="g.id"
                                class="chip font-mono"
                                >{{ g.name }}</span
                            >
                        </dd>
                    </dl>
                </div>
            </div>
        </section>

        <section
            v-if="anime.episode_list && anime.episode_list.length"
            class="reveal mx-auto mt-10 max-w-[1440px] px-6 lg:px-10"
        >
            <SectionHeader
                eyebrow="สตรีม"
                :title="`ตอนทั้งหมด (${anime.episode_list.length})`"
            />
            <div
                class="grid gap-2"
                style="
                    grid-template-columns: repeat(
                        auto-fill,
                        minmax(240px, 1fr)
                    );
                "
            >
                <Link
                    v-for="ep in anime.episode_list"
                    :key="ep.list_id"
                    :href="`/anime/${anime.cat_id}/episode/${ep.list_id}`"
                    class="ep-row flex items-center gap-3 rounded-lg p-3"
                    style="
                        background: hsl(var(--bg-elev));
                        border: 1px solid hsl(var(--border-ahd));
                    "
                >
                    <AhdIcon name="play" :size="14" />
                    <span class="text-[13px]">{{ ep.list_title }}</span>
                </Link>
            </div>
        </section>

        <section
            v-if="seriesCards.length"
            class="reveal mx-auto mt-20 max-w-[1440px] px-6 lg:px-10"
        >
            <SectionHeader eyebrow="ซีรีส์" title="ภาคอื่นในซีรีส์" />
            <Rail :items="seriesCards" layout="poster" />
        </section>

        <section class="mx-auto mt-20 mb-20 max-w-[1440px] px-6 lg:px-10">
            <CommentSection
                commentable-type="anime"
                :commentable-id="anime.cat_id"
            />
        </section>
    </FrontLayout>
</template>
