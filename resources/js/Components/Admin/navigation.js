/**
 * Sumber tunggal navigasi admin: dipakai sidebar dan command palette.
 * `adminOnly` hanya menyembunyikan menu; otorisasi tetap di server (Policy).
 */
export const navigationGroups = [
    {
        label: 'Utama',
        items: [{ label: 'Dashboard', href: '/admin', icon: 'home', match: (url) => url === '/admin' }],
    },
    {
        label: 'Konten',
        items: [
            { label: 'Artikel', href: '/admin/articles', icon: 'document', keywords: 'tulisan post blog tutorial' },
            { label: 'Kategori', href: '/admin/categories', icon: 'tag', keywords: 'topik' },
        ],
    },
    {
        label: 'Katalog',
        items: [
            { label: 'Produk', href: '/admin/products', icon: 'cube', keywords: 'aplikasi lisensi harga', adminOnly: true },
            { label: 'Pesanan', href: '/admin/orders', icon: 'shoppingBag', keywords: 'order pembayaran xendit transaksi', adminOnly: true },
            { label: 'Lisensi', href: '/admin/licenses', icon: 'key', keywords: 'license kunci aktivasi', adminOnly: true },
        ],
    },
    {
        label: 'Administrasi',
        items: [{ label: 'Audit log', href: '/admin/audit-log', icon: 'clipboardList', keywords: 'aktivitas riwayat log jejak', adminOnly: true }],
    },
];

export const accountItems = [
    { label: 'Keamanan (2FA)', href: '/admin/akun/keamanan', icon: 'shield', keywords: 'dua faktor autentikator' },
    { label: 'Ganti password', href: '/admin/akun/password', icon: 'key', keywords: 'kata sandi' },
    { label: 'Token AI (MCP)', href: '/admin/akun/token-ai', icon: 'codeBracket', keywords: 'claude gemini chatgpt cursor mcp api token' },
];

export const quickActions = [
    { label: 'Tulis artikel baru', href: '/admin/articles/create', icon: 'pencil', keywords: 'buat artikel tambah' },
    { label: 'Buat kategori baru', href: '/admin/categories/create', icon: 'plus', keywords: 'tambah kategori' },
    { label: 'Tambah produk baru', href: '/admin/products/create', icon: 'plus', keywords: 'buat produk', adminOnly: true },
];

/** Hapus item khusus admin bila user bukan admin. */
export function visibleFor(items, isAdmin) {
    return items.filter((item) => !item.adminOnly || isAdmin);
}

export function isActive(item, url) {
    const path = url.split('?')[0];

    return item.match ? item.match(path) : path === item.href || path.startsWith(`${item.href}/`);
}
