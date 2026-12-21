@extends('layouts.admin')
@section('title', 'Edit Artikel')
@section('page_title', 'Edit Artikel')
@section('content')
<style>
.note-editor { border-radius: 0.75rem !important; overflow: hidden; }
</style>
<div class="max-w-3xl mx-auto">
    <form method="POST" action="{{ route('admin.articles.update', $article) }}" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="space-y-6">
            <x-admin.form-card title="Informasi Artikel" description="Kategori, judul, dan konten artikel.">
                <div class="space-y-5">
                    <x-admin.select name="article_category_id" label="Kategori Artikel" placeholder="Pilih Kategori"
                        :options="$categories->pluck('name', 'id')->toArray()"
                        :selected="$article->article_category_id" />
                    <x-admin.input name="title" label="Judul" required placeholder="Contoh: Tips Persiapan Umroh" :value="$article->title" />
                    <x-admin.textarea name="excerpt" label="Sub Judul" rows="2" placeholder="Sub Judul artikel" :value="$article->excerpt" />
                    <x-admin.summernote name="content" label="Konten" :value="$article->content" required
                        help="Untuk ayat Al Qur'an atau hadits, gunakan tombol Quote. Tulis teks Arab lebih dulu, lalu terjemahan. Tandai sumber dengan tag cite." />
                </div>
            </x-admin.form-card>

            <x-admin.form-card title="Gambar Sampul" description="Gambar yang tampil sebagai thumbnail artikel." tone="amber">
                <div class="max-w-lg">
                    <x-admin.image-upload name="image" label="Gambar Sampul" :existing="$article->image" hint="Format: JPG, PNG, WEBP. Maks 2MB." />
                </div>
            </x-admin.form-card>

            <x-admin.form-card title="Status Publikasi" description="Kontrol tampilnya artikel di website." tone="blue">
                <x-admin.switch name="status" label="Publikasikan" :checked="$article->status" help="Artikel langsung tampil di halaman publik." />
            </x-admin.form-card>

            <x-admin.form-card title="SEO Artikel" description="Optimasi mesin pencari untuk artikel." tone="purple">
                <div class="space-y-5">
                    <x-admin.input name="seo_title" label="SEO Title" placeholder="Judul di Google (50 sampai 60 karakter)" :value="$article->seo_title" />
                    <x-admin.textarea name="seo_description" label="Meta Description" rows="2" placeholder="Deskripsi di Google (150 sampai 160 karakter)" :value="$article->seo_description" />
                    <x-admin.input name="seo_keywords" label="Meta Keywords" placeholder="kata kunci, dipisah, dengan, koma" :value="$article->seo_keywords" />
                </div>
            </x-admin.form-card>

            <x-admin.form-actions cancel-url="{{ route('admin.articles.index') }}" submit-label="Simpan Data" />
        </div>
    </form>
</div>
@endsection
