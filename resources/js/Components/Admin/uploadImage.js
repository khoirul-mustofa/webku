import axios from 'axios';

export const ACCEPTED_IMAGE_TYPES = 'image/jpeg,image/png,image/webp';
const MAX_BYTES = 5 * 1024 * 1024;

/**
 * Unggah satu gambar ke `POST /admin/uploads/images`.
 * Hasil: `{ path, url, width, height }`. Gagal: Error dengan pesan Bahasa Indonesia yang siap ditampilkan.
 * Token CSRF dikirim axios dari cookie XSRF-TOKEN.
 */
export async function uploadImage(file) {
    if (!ACCEPTED_IMAGE_TYPES.split(',').includes(file.type)) {
        throw new Error('Format gambar harus JPG, PNG, atau WebP.');
    }

    if (file.size > MAX_BYTES) {
        throw new Error('Ukuran gambar maksimal 5 MB.');
    }

    const data = new FormData();
    data.append('image', file);

    try {
        const response = await axios.post('/admin/uploads/images', data, { headers: { Accept: 'application/json' } });

        return response.data;
    } catch (error) {
        const status = error.response?.status;
        const message =
            error.response?.data?.errors?.image?.[0] ??
            (status === 429 ? 'Terlalu banyak unggahan. Coba lagi sebentar lagi.' : null) ??
            (status === 419 ? 'Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.' : null) ??
            'Gambar gagal diunggah. Periksa koneksi lalu coba lagi.';

        throw new Error(message);
    }
}
