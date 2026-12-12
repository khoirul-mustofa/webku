<script setup>
/**
 * Ikon produk: gambar unggahan admin, atau huruf awal nama di kotak navy bila belum ada.
 * Dekoratif (nama produk selalu tertulis di dekatnya). Ukuran & radius lewat `class`.
 */
defineProps({ product: { type: Object, required: true } });
</script>

<template>
    <img v-if="product.iconUrl" :src="product.iconUrl" alt="" aria-hidden="true" class="shrink-0 bg-white object-cover ring-1 ring-slate-900/10" />
    <span v-else aria-hidden="true" class="grid shrink-0 place-items-center bg-brand-900 font-bold text-brand-500">
        {{ product.name.charAt(0) }}
    </span>
</template>
