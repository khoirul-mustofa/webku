<script setup>
import { Link } from '@inertiajs/vue3';
import ProductIcon from '@/Components/ProductIcon.vue';

defineProps({ product: { type: Object, required: true } });
</script>

<template>
    <article class="group relative flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white transition duration-300 hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-xl hover:shadow-slate-900/5 motion-reduce:transition-none motion-reduce:hover:translate-y-0">
        <div class="relative aspect-[16/10] overflow-hidden border-b border-slate-200 bg-slate-100">
            <img
                v-if="product.coverUrl"
                :src="product.coverUrl"
                alt=""
                loading="lazy"
                class="size-full object-cover object-top transition duration-500 group-hover:scale-[1.03] motion-reduce:transition-none motion-reduce:group-hover:scale-100"
            />
            <!-- Tanpa screenshot: latar bermotif kepingan logo, ikon produk di tengah. -->
            <div v-else class="relative grid size-full place-items-center overflow-hidden bg-brand-900">
                <svg aria-hidden="true" viewBox="0 0 200 125" preserveAspectRatio="xMidYMid slice" class="absolute inset-0 size-full text-white/[0.06]">
                    <path fill="currentColor" d="M-10 60H-70A60 60 0 0 1-10 0Z M210 70h60a60 60 0 0 1-60 60Z" />
                    <path fill="currentColor" d="M150 -20V40A60 60 0 0 1 90 -20Z M40 150V95a55 55 0 0 1 55 55Z" />
                </svg>
                <div aria-hidden="true" class="absolute -right-10 -top-10 size-40 rounded-full bg-brand-500/20 blur-2xl" />
                <div class="relative rounded-[1.4rem] bg-white/10 p-2 shadow-2xl shadow-black/30 ring-1 ring-white/15">
                    <ProductIcon :product="product" class="size-16 rounded-2xl text-3xl" />
                </div>
            </div>
        </div>

        <div class="flex flex-1 flex-col p-5">
            <div class="mb-5 flex items-start gap-3">
                <ProductIcon v-if="product.coverUrl" :product="product" class="size-10 rounded-xl text-base" />
                <div class="min-w-0">
                    <h3 class="font-semibold text-slate-900 group-hover:text-brand-700">
                        <Link :href="product.url" class="after:absolute after:inset-0">{{ product.name }}</Link>
                    </h3>
                    <p v-if="product.tagline" class="mt-1 line-clamp-2 text-sm leading-relaxed text-slate-600">{{ product.tagline }}</p>
                </div>
            </div>
            <div class="mt-auto flex items-center justify-between gap-3 border-t border-slate-100 pt-4">
                <p class="tabular-nums">
                    <span v-if="product.formattedRegularPrice" class="mr-1.5 text-sm text-slate-400 line-through">
                        <span class="sr-only">Harga normal</span>{{ product.formattedRegularPrice }}
                    </span>
                    <span class="font-semibold text-slate-900"><span v-if="product.formattedRegularPrice" class="sr-only">Harga promo</span>{{ product.formattedPrice }}</span>
                </p>
                <span class="text-sm font-medium text-brand-700">
                    Lihat detail <span aria-hidden="true" class="inline-block transition group-hover:translate-x-0.5 motion-reduce:transition-none">&rarr;</span>
                </span>
            </div>
        </div>
    </article>
</template>
