@include('errors._halaman', [
    'kode' => 403,
    'judul' => 'Akses ditolak',
    'pesan' => ($exception?->getMessage() && $exception->getMessage() !== 'Forbidden' && $exception->getMessage() !== 'This action is unauthorized.')
        ? $exception->getMessage()
        : 'Akun Anda tidak memiliki izin untuk membuka halaman ini.',
])
